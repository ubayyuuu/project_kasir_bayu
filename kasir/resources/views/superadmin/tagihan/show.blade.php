@extends('layouts.panel')
@use('App\Support\Format')
@section('title', 'Tagihan ' . $tagihan->kode)
@section('actions')<a class="btn ghost" href="{{ route('superadmin.tagihan') }}">← Kembali</a>@endsection
@section('content')
<div class="cols2">
    <div class="card">
        <h2 class="h2">Rincian</h2>
        <dl class="kv">
            <dt>Kode</dt><dd>{{ $tagihan->kode }}</dd>
            <dt>Tenant</dt><dd>{{ $tagihan->tenant->nama_tenants }}<br><span class="hint">{{ $tagihan->tenant->penanggung_jawab }}</span></dd>
            <dt>Paket</dt><dd>{{ $tagihan->namaPaket() }}</dd>
            <dt>Metode</dt><dd>QRIS dinamis{{ $tagihan->payment_id ? ' · ' . $tagihan->payment_id : '' }}</dd>
            <dt>Nominal</dt><dd><b>{{ Format::rupiah($tagihan->nominal) }}</b></dd>
            <dt>Status</dt><dd><span class="badge {{ $tagihan->kelasStatus() }}">{{ $tagihan->labelStatus() }}</span></dd>
            <dt>Dibuat</dt><dd>{{ Format::tanggal($tagihan->created_at) }}</dd>
            @if ($tagihan->dibayar_pada)<dt>Ditandai dibayar</dt><dd>{{ $tagihan->dibayar_pada->format('d/m/Y H:i') }}</dd>@endif
            @if ($tagihan->catatan_owner)<dt>Catatan owner</dt><dd>{{ $tagihan->catatan_owner }}</dd>@endif
            @if ($tagihan->status === 'lunas')<dt>Masa aktif</dt><dd>{{ Format::tanggal($tagihan->periode_mulai) }} s/d {{ Format::tanggal($tagihan->periode_selesai) }}</dd>@endif
            @if ($tagihan->catatan_admin)<dt>Alasan ditolak</dt><dd>{{ $tagihan->catatan_admin }}</dd>@endif
        </dl>
        <p class="hint m0">Langganan tenant saat ini: <b>{{ $status['label'] }}</b>{{ $status['sampai'] ? ', berakhir ' . Format::tanggal($status['sampai']) : '' }}.</p>
    </div>

    @if ($tagihan->terbuka())
    <div>
        <div class="card section">
            <h2 class="h2">Konfirmasi Manual</h2>
            <p class="hint">Pembayaran QRIS dikonfirmasi otomatis. Gunakan ini hanya sebagai cadangan (mis. pembayaran di luar aplikasi). Masa aktif akan ditambah {{ $tagihan->jumlah_bulan }} bulan.</p>
            <form method="POST" action="{{ route('superadmin.tagihan.konfirmasi', $tagihan) }}" data-confirm="Konfirmasi pembayaran {{ $tagihan->kode }} sebesar {{ Format::rupiah($tagihan->nominal) }}?" data-once>
                @csrf <button class="btn orange" type="submit">Konfirmasi Lunas</button></form>
        </div>
        <form class="card" method="POST" action="{{ route('superadmin.tagihan.tolak', $tagihan) }}" data-confirm="Tolak tagihan ini?" data-once>
            @csrf
            <h2 class="h2">Tolak</h2>
            <div class="field"><label for="alasan">Alasan</label>
                <input class="input @error('alasan') invalid @enderror" id="alasan" name="alasan" maxlength="200" required placeholder="mis. pembayaran tidak ditemukan">
                @error('alasan')<div class="err">{{ $message }}</div>@enderror</div>
            <button class="btn ghost" type="submit">Tolak Tagihan</button>
        </form>
    </div>
    @endif
</div>
@endsection
