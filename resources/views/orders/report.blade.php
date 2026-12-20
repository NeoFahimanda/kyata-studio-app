@extends('layouts.app')

@section('title', 'Laporan Produksi dan Omzet')

@section('content')
    <h1>Laporan Produksi &amp; Omzet</h1>
    <table>
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Petugas</th><th>Produk</th><th>Order</th><th>Deadline</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            <tr>
                <td>{{ $order->kode_order }}</td><td>{{ $order->customer?->nama ?? '-' }}</td><td>{{ $order->user?->name ?? '-' }}</td>
                <td>@forelse ($order->orderItems as $item){{ $item->product?->nama_produk ?? '-' }} × {{ $item->jumlah }}@if (!$loop->last), @endif @empty - @endforelse</td>
                <td>{{ $order->tanggal_order->format('d/m/Y') }}</td><td>{{ $order->deadline_produksi->format('d/m/Y') }}</td>
                <td>Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td>
                <td><span class="badge badge-{{ $order->status }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="8">Belum ada order.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($orders->lastPage() > 1)
        <nav class="pagination" aria-label="Navigasi halaman laporan">
            @if ($orders->currentPage() > 1)
                <a href="{{ route('orders.report', ['page' => $orders->currentPage() - 1]) }}">&laquo; Sebelumnya</a>
            @else
                <span class="pagination-disabled">&laquo; Sebelumnya</span>
            @endif
            <span>Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}</span>
            @if ($orders->currentPage() < $orders->lastPage())
                <a href="{{ route('orders.report', ['page' => $orders->currentPage() + 1]) }}">Berikutnya &raquo;</a>
            @else
                <span class="pagination-disabled">Berikutnya &raquo;</span>
            @endif
        </nav>
    @endif
@endsection
