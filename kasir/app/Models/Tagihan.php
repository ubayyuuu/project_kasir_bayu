<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tagihan extends Model
{
    use BelongsToTenant;

    protected $table = 'tagihan';
    protected $guarded = [];

    public const MENUNGGU = 'menunggu';   // dibuat, belum dibayar
    public const DIPERIKSA = 'diperiksa'; // owner menekan "sudah bayar", menunggu konfirmasi Super Admin
    public const LUNAS = 'lunas';
    public const DITOLAK = 'ditolak';
    public const BATAL = 'batal';
    public const KEDALUWARSA = 'kedaluwarsa'; // QR melewati batas waktu bayar

    protected function casts(): array
    {
        return [
            'dibayar_pada' => 'datetime',
            'dikonfirmasi_pada' => 'datetime',
            'kedaluwarsa_pada' => 'datetime',
            'periode_mulai' => 'date',
            'periode_selesai' => 'date',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function terbuka(): bool
    {
        return in_array($this->status, [self::MENUNGGU, self::DIPERIKSA], true);
    }

    public function namaPaket(): string
    {
        return $this->paket === 'tahunan' ? 'Tahunan (12 bulan)' : 'Bulanan (1 bulan)';
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            self::MENUNGGU => 'Menunggu pembayaran',
            self::DIPERIKSA => 'Menunggu konfirmasi',
            self::LUNAS => 'Lunas',
            self::DITOLAK => 'Ditolak',
            self::KEDALUWARSA => 'Kedaluwarsa',
            default => 'Dibatalkan',
        };
    }

    public function kelasStatus(): string
    {
        return match ($this->status) {
            self::MENUNGGU => 'b-amber',
            self::DIPERIKSA => 'b-blue',
            self::LUNAS => 'b-green',
            self::DITOLAK => 'b-red',
            default => 'b-gray',
        };
    }
}
