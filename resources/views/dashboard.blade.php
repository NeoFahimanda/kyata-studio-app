@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1>Dashboard</h1>
    <p>Ringkasan dari <code>GET /api/stats</code>. Omzet bulan ini menjumlah order non-batal berdasarkan tanggal order.</p>

    @unless ($apiAvailable)
        <div class="alert-warning">API statistik tidak tersedia. Nilai sementara ditampilkan sebagai 0.</div>
    @endunless

    <div class="stats-grid">
        <div class="stat-card"><div class="value">{{ $stats['total_produk'] }}</div><div class="label">Total Produk</div></div>
        <div class="stat-card"><div class="value">{{ $stats['total_pelanggan'] }}</div><div class="label">Total Pelanggan</div></div>
        <div class="stat-card"><div class="value">{{ $stats['order_aktif'] }}</div><div class="label">Order Aktif</div></div>
        <div class="stat-card"><div class="value">Rp {{ number_format($stats['omzet_bulan_ini'], 0, ',', '.') }}</div><div class="label">Omzet Bulan Ini</div></div>
    </div>

    <p style="margin-top: 24px;">
        <a href="{{ route('orders.report') }}" class="btn">Lihat Laporan Produksi &amp; Omzet</a>
    </p>
@endsection
