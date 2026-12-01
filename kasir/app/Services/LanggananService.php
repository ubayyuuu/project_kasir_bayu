<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Tagihan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Pengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Status langganan tenant (masa percobaan / berbayar / tenggang / habis) dan alur tagihan QRIS manual. */
class LanggananService
{
    /** Daftar paket dengan harga aktif (dari pengaturan, bawaan dari config/kasir.php). */
    public function paket(): array
    {
        $bulanan = Pengaturan::int('harga_bulanan', (int) config('kasir.harga_bulanan', 50000));
        $tahunan = Pengaturan::int('harga_tahunan', (int) config('kasir.harga_tahunan', 500000));

        return [
            'bulanan' => ['nama' => 'Bulanan', 'bulan' => 1, 'nominal' => $bulanan, 'normal' => $bulanan, 'hemat' => 0],
            'tahunan' => ['nama' => 'Tahunan', 'bulan' => 12, 'nominal' => $tahunan, 'normal' => $bulanan * 12, 'hemat' => max(0, $bulanan * 12 - $tahunan)],
        ];
    }

    public function masaTenggang(): int
    {
        return max(0, Pengaturan::int('masa_tenggang_hari', (int) config('kasir.masa_tenggang_hari', 5)));
    }

    /** Batas akhir masa aktif (akhir hari) = yang terjauh antara masa percobaan dan langganan berbayar. */
    public function akhir(object $tenant): ?Carbon
    {
        $trial = ! empty($tenant->trial_ends_at) ? Carbon::parse($tenant->trial_ends_at) : null;
        $lang = ! empty($tenant->langganan_sampai) ? Carbon::parse($tenant->langganan_sampai) : null;

        $akhir = match (true) {
            $trial && $lang => $lang->gt($trial) ? $lang : $trial,
            default => $trial ?? $lang,
        };

        return $akhir?->copy()->endOfDay();
    }

    /**
     * @return array{mode:string,label:string,sampai:?Carbon,sisa:?int,tenggang_sisa:?int,baca_saja:bool}
     *  mode: bebas | trial | aktif | tenggang | habis
     */
    public function status(object $tenant): array
    {
        $akhir = $this->akhir($tenant);

        // Tenant lama (dibuat sebelum fitur ini) tanpa batas waktu agar data demo tidak terkunci.
        if (! $akhir) {
            return ['mode' => 'bebas', 'label' => 'Tanpa batas waktu', 'sampai' => null, 'sisa' => null, 'tenggang_sisa' => null, 'baca_saja' => false];
        }

        $now = now();
        $sisa = (int) $now->copy()->startOfDay()->diffInDays($akhir->copy()->startOfDay(), false);

        if ($now->lte($akhir)) {
            $berbayar = ! empty($tenant->langganan_sampai)
                && (empty($tenant->trial_ends_at) || Carbon::parse($tenant->langganan_sampai)->gte(Carbon::parse($tenant->trial_ends_at)));

            return ['mode' => $berbayar ? 'aktif' : 'trial', 'label' => $berbayar ? 'Langganan aktif' : 'Masa percobaan gratis',
                'sampai' => $akhir, 'sisa' => $sisa, 'tenggang_sisa' => null, 'baca_saja' => false];
        }

        $lewat = -$sisa; // hari sejak berakhir
        $tenggang = $this->masaTenggang();
        if ($lewat <= $tenggang) {
            return ['mode' => 'tenggang', 'label' => 'Masa tenggang', 'sampai' => $akhir, 'sisa' => $sisa,
                'tenggang_sisa' => $tenggang - $lewat, 'baca_saja' => false];
        }

        return ['mode' => 'habis', 'label' => 'Langganan berakhir', 'sampai' => $akhir, 'sisa' => $sisa, 'tenggang_sisa' => 0, 'baca_saja' => true];
    }

    /** Buat tagihan baru untuk tenant (nominal dikunci saat dibuat). */
    public function buat(Tenant $tenant, string $paket): Tagihan
    {
        $daftar = $this->paket();
        $p = $daftar[$paket];

        do {
            $kode = 'INV-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
        } while (DB::table('tagihan')->where('kode', $kode)->exists());

        $tagihan = new Tagihan;
        $tagihan->forceFill([
            'tenant_id' => $tenant->id,
            'kode' => $kode,
            'paket' => $paket,
            'jumlah_bulan' => $p['bulan'],
            'nominal' => $p['nominal'],
            'status' => Tagihan::MENUNGGU,
            'metode' => 'qris',
        ])->save();

        $this->qrBaru($tagihan);

        return $tagihan;
    }

    /** Terbitkan QR dinamis baru: ID pembayaran baru + batas waktu bayar (bawaan 15 menit). */
    public function qrBaru(Tagihan $tagihan): void
    {
        $tagihan->forceFill([
            'payment_id' => (string) Str::uuid(),
            'kedaluwarsa_pada' => now()->addMinutes(max(1, (int) config('kasir.qris_menit', 15))),
            'status' => Tagihan::MENUNGGU,
        ])->save();
    }

    /** Tandai kedaluwarsa bila batas waktu bayar sudah lewat. Mengembalikan true jika berubah. */
    public function periksaKedaluwarsa(Tagihan $tagihan): bool
    {
        if ($tagihan->status === Tagihan::MENUNGGU && $tagihan->kedaluwarsa_pada && $tagihan->kedaluwarsa_pada->isPast()) {
            $tagihan->forceFill(['status' => Tagihan::KEDALUWARSA])->save();

            return true;
        }

        return false;
    }

    public function tandaiDibayar(Tagihan $tagihan, ?string $catatan): void
    {
        $tagihan->forceFill([
            'status' => Tagihan::DIPERIKSA,
            'catatan_owner' => $catatan ?: null,
            'dibayar_pada' => now(),
        ])->save();
    }

    /** Super Admin mengonfirmasi: masa aktif disambung dari tanggal habis (jika masih aktif) atau dari hari ini. */
    public function konfirmasi(Tagihan $tagihan, ?User $admin = null, string $aksi = 'tagihan.konfirmasi'): Tagihan
    {
        return DB::transaction(function () use ($tagihan, $admin, $aksi) {
            $t = Tagihan::query()->whereKey($tagihan->id)->lockForUpdate()->firstOrFail();
            if (! $t->terbuka()) {
                return $t;
            }

            $tenant = DB::table('tenants')->where('id', $t->tenant_id)->lockForUpdate()->first();
            $akhir = $this->akhir($tenant);
            $mulai = ($akhir && $akhir->isFuture()) ? $akhir->copy() : now();
            $selesai = $mulai->copy()->addMonthsNoOverflow((int) $t->jumlah_bulan)->endOfDay();

            DB::table('tenants')->where('id', $t->tenant_id)->update([
                'langganan_sampai' => $selesai->toDateTimeString(),
                'updated_at' => now(),
            ]);

            $t->forceFill([
                'status' => Tagihan::LUNAS,
                'dibayar_pada' => $t->dibayar_pada ?? now(),
                'dikonfirmasi_oleh' => $admin?->id,
                'dikonfirmasi_pada' => now(),
                'periode_mulai' => $mulai->toDateString(),
                'periode_selesai' => $selesai->toDateString(),
            ])->save();

            AuditLog::catat($aksi, 'tagihan', $t->id,
                ['kode' => $t->kode, 'nominal' => $t->nominal, 'sampai' => $selesai->toDateString()], $admin, $t->tenant_id);

            return $t;
        });
    }

    public function tolak(Tagihan $tagihan, User $admin, string $alasan): void
    {
        if (! $tagihan->terbuka()) {
            return;
        }
        $tagihan->forceFill([
            'status' => Tagihan::DITOLAK,
            'catatan_admin' => $alasan,
            'dikonfirmasi_oleh' => $admin->id,
            'dikonfirmasi_pada' => now(),
        ])->save();

        AuditLog::catat('tagihan.tolak', 'tagihan', $tagihan->id, ['kode' => $tagihan->kode, 'alasan' => $alasan], $admin, $tagihan->tenant_id);
    }
}
