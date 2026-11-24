@extends('layouts.app')

@section('title', 'Laporan Produksi dan Omzet')

@section('content')
    <h1>Laporan Produksi &amp; Omzet</h1>
    <p>Data laporan disuplai oleh <code>GET /api/orders</code>.</p>
    @unless ($apiAvailable)
        <div class="alert-warning">API laporan tidak tersedia. Coba jalankan server internal pada port 8011.</div>
    @endunless
    <table>
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Petugas</th><th>Produk</th><th>Order</th><th>Deadline</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            <tr>
                <td>{{ $order['kode_order'] }}</td><td>{{ $order['customer']['nama'] ?? '-' }}</td><td>{{ $order['petugas']['name'] ?? '-' }}</td>
                <td>@foreach ($order['items'] as $item){{ $item['nama_produk'] }} × {{ $item['jumlah'] }}@if (!$loop->last), @endif @endforeach</td>
                <td>{{ $order['tanggal_order'] }}</td><td>{{ $order['deadline_produksi'] }}</td>
                <td>Rp {{ number_format($order['total_harga'], 0, ',', '.') }}</td>
                <td><span class="badge badge-{{ $order['status'] }}">{{ str_replace('_', ' ', ucfirst($order['status'])) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="8">Belum ada order.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($meta && $meta['last_page'] > 1)
        <nav class="pagination" aria-label="Navigasi halaman laporan">
            @if ($meta['current_page'] > 1)
                <a href="{{ route('orders.report', ['page' => $meta['current_page'] - 1]) }}">&laquo; Sebelumnya</a>
            @else
                <span class="pagination-disabled">&laquo; Sebelumnya</span>
            @endif
            <span>Halaman {{ $meta['current_page'] }} dari {{ $meta['last_page'] }}</span>
            @if ($meta['current_page'] < $meta['last_page'])
                <a href="{{ route('orders.report', ['page' => $meta['current_page'] + 1]) }}">Berikutnya &raquo;</a>
            @else
                <span class="pagination-disabled">Berikutnya &raquo;</span>
            @endif
        </nav>
    @endif
@endsection
