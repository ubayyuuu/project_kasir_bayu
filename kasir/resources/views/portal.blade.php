@extends('layouts.auth')
@section('title', 'Aplikasi Kasir untuk Toko Anda')
@php $trial = (int) config('kasir.trial_days', 30); @endphp

@section('strip')
    <div class="strip">Gratis {{ $trial }} hari untuk pendaftar baru — <a href="{{ route('register') }}">Daftar sekarang</a></div>
@endsection

@section('content')
<section class="hero">
    <div>
        <span class="badge">COBA GRATIS {{ $trial }} HARI</span>
        <h1>Kasir toko <em>lebih mudah</em>, dari HP maupun laptop</h1>
        <p class="lead">Catat penjualan, kelola stok produk, dan lihat laporan harian toko Anda dalam satu aplikasi.</p>
        <div class="btns">
            <a class="btn accent" href="{{ route('register') }}">Coba Gratis {{ $trial }} Hari</a>
            <a class="btn ghost" href="{{ route('tenant.login') }}">Masuk</a>
        </div>
    </div>
    <div class="who">
        <h3>Masuk sebagai</h3>
        <a href="{{ route('tenant.login') }}"><b>Owner</b><span>Kelola produk, stok, pegawai, dan laporan</span></a>
        <a href="{{ route('kasir.login') }}"><b>Kasir</b><span>Catat transaksi penjualan</span></a>
    </div>
</section>

<section class="sec alt" id="solusi"><div class="sec-in">
    <div class="sec-h">
        <span class="eyebrow">Solusi Bisnis</span>
        <h2>Cocok untuk berbagai jenis usaha</h2>
        <p>Satu aplikasi kasir yang bisa menyesuaikan dengan cara Anda berjualan.</p>
    </div>
    <div class="cards">
        <div class="cc"><div class="ico">T</div><h3>Toko &amp; Warung</h3><p>Penjualan cepat untuk sembako, kelontong, dan toko harian dengan stok yang selalu terpantau.</p></div>
        <div class="cc"><div class="ico">F</div><h3>Kafe &amp; Makanan</h3><p>Catat pesanan dan menu dengan cepat, termasuk saat jam ramai.</p></div>
        <div class="cc"><div class="ico">B</div><h3>Fashion &amp; Butik</h3><p>Kelola ragam produk dan stok barang yang cepat berganti.</p></div>
        <div class="cc"><div class="ico">U</div><h3>Usaha Lainnya</h3><p>Apotek, bengkel, laundry, atau usaha lain — tambahkan jenis usaha Anda sendiri.</p></div>
    </div>
</div></section>

<section class="sec" id="fitur">
    <div class="sec-h">
        <span class="eyebrow">Produk &amp; Fitur</span>
        <h2>Semua yang dibutuhkan untuk kelola toko</h2>
        <p>Dari kasir sampai laporan, tersedia untuk Owner dan Kasir.</p>
    </div>
    <div class="cards c3">
        <div class="cc"><div class="ico">K</div><h3>Kasir Cepat</h3><p>Antarmuka sederhana yang nyaman dipakai di HP, tablet, maupun laptop.</p></div>
        <div class="cc"><div class="ico">S</div><h3>Stok Otomatis</h3><p>Stok berkurang otomatis setiap transaksi, sehingga tidak ada barang yang terlewat.</p></div>
        <div class="cc"><div class="ico">L</div><h3>Laporan Harian</h3><p>Pantau omzet dan penjualan, lalu ekspor ke Excel kapan saja.</p></div>
        <div class="cc"><div class="ico">P</div><h3>Kelola Produk</h3><p>Tambah, ubah, dan atur produk beserta harga dan stoknya.</p></div>
        <div class="cc"><div class="ico">A</div><h3>Akun Pegawai</h3><p>Buat akun Kasir untuk tiap pegawai dengan hak akses yang terbatas.</p></div>
        <div class="cc"><div class="ico">M</div><h3>Aman</h3><p>Data tiap toko terpisah dan hanya bisa diakses oleh pemiliknya.</p></div>
    </div>
</section>

<section class="sec alt" id="mulai"><div class="sec-in">
    <div class="sec-h">
        <span class="eyebrow">Cara Mulai</span>
        <h2>Mulai berjualan dalam 3 langkah</h2>
    </div>
    <div class="steps">
        <div class="step"><h3>Daftar gratis</h3><p>Isi data toko dan email. Masa percobaan {{ $trial }} hari langsung aktif, tanpa kartu kredit.</p></div>
        <div class="step"><h3>Tambah produk &amp; kasir</h3><p>Masukkan produk, harga, stok, dan buat akun untuk pegawai Anda.</p></div>
        <div class="step"><h3>Mulai berjualan</h3><p>Catat transaksi pertama dan pantau laporan toko setiap hari.</p></div>
    </div>
</div></section>

<section class="cta-band"><div class="cta-in">
    <h2>Siap mencoba KasirKu?</h2>
    <p>Gratis {{ $trial }} hari untuk pendaftaran pertama. Tanpa kartu kredit.</p>
    <a class="btn accent" href="{{ route('register') }}">Daftar &amp; Mulai Gratis</a>
</div></section>
@endsection
