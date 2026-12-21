@extends('layouts.app')

@section('title', 'Laporan Produksi dan Omzet')

@section('content')
    <h1>Laporan Produksi &amp; Omzet</h1>
    <form class="report-filters" action="{{ route('orders.report') }}" method="GET">
        <label>Bulan
            <select name="month">
                <option value="">Pilih bulan</option>
                @foreach (['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $index => $monthName)
                    <option value="{{ $index + 1 }}" @selected((int) $month === $index + 1)>{{ $monthName }}</option>
                @endforeach
            </select>
        </label>
        <label>Tahun
            <input type="number" name="year" min="1000" max="9999" step="1" value="{{ $year ?? '' }}" placeholder="2026">
        </label>
        <button class="btn btn-sm" type="submit">Terapkan</button>
        <a class="btn btn-sm btn-muted" href="{{ route('orders.report') }}">Reset (30 Hari Terakhir)</a>
        <a class="btn btn-sm btn-muted" href="{{ route('orders.report.pdf', array_filter(['month' => $month, 'year' => $year])) }}">Export PDF</a>
    </form>
    <div class="report-summary">
        <div><strong>Jumlah Order</strong><span>{{ $summary['total_orders'] }}</span></div>
        <div><strong>Total Omzet non-batal</strong><span>Rp {{ number_format($summary['total_omzet'], 0, ',', '.') }}</span></div>
    </div>
    @php($reportFilters = array_filter(['month' => $month, 'year' => $year]))
    <table>
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Petugas</th><th>Produk</th><th>Order</th><th>Deadline</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            <tr>
                <td>{{ $order->kode_order }}</td><td>{{ $order->customer?->nama ?? '-' }}</td><td>{{ $order->user?->name ?? '-' }}</td>
                <td>@forelse ($order->orderItems as $item){{ $item->product?->nama_produk ?? '-' }} × {{ $item->jumlah }}@if (!$loop->last), @endif @empty - @endforelse</td>
                <td>{{ $order->tanggal_order->format('d/m/Y') }}</td><td>{{ $order->deadline_produksi->format('d/m/Y') }}</td>
                <td>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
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
                <a href="{{ route('orders.report', $reportFilters + ['page' => $orders->currentPage() - 1]) }}">&laquo; Sebelumnya</a>
            @else
                <span class="pagination-disabled">&laquo; Sebelumnya</span>
            @endif
            <span>Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}</span>
            @if ($orders->currentPage() < $orders->lastPage())
                <a href="{{ route('orders.report', $reportFilters + ['page' => $orders->currentPage() + 1]) }}">Berikutnya &raquo;</a>
            @else
                <span class="pagination-disabled">Berikutnya &raquo;</span>
            @endif
        </nav>
    @endif
@endsection
