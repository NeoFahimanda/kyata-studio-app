@extends('layouts.app')

@section('title', 'Order')

@section('content')
    <h1>Order Produksi</h1>
    <p><a href="{{ route('orders.create') }}" class="btn">+ Buat Order</a></p>
    <nav class="order-tabs" aria-label="Filter order">
        <a href="{{ route('orders.index', ['tab' => 'aktif']) }}" class="{{ $tab === 'aktif' ? 'active' : '' }}" @if ($tab === 'aktif') aria-current="page" @endif>
            Aktif <span class="tab-count">{{ $activeCount }}</span>
        </a>
        <a href="{{ route('orders.index', ['tab' => 'selesai']) }}" class="{{ $tab === 'selesai' ? 'active' : '' }}" @if ($tab === 'selesai') aria-current="page" @endif>
            Selesai <span class="tab-count">{{ $completedCount }}</span>
        </a>
    </nav>
    <div class="desktop-table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Tanggal</th><th>Deadline</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>{{ $order->kode_order }}</td><td>{{ $order->customer->nama }}</td>
                    <td>{{ $order->tanggal_order->format('d/m/Y') }}</td><td>{{ $order->deadline_produksi->format('d/m/Y') }}</td>
                    <td>Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td>
                    <td><span class="badge badge-{{ $order->status }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span></td>
                    <td><div class="table-actions"><a class="btn btn-sm btn-muted" href="{{ route('orders.show', $order) }}">Detail</a></div></td>
                </tr>
            @empty
                <tr><td colspan="7">{{ $tab === 'aktif' ? 'Belum ada order aktif.' : 'Belum ada order selesai atau dibatalkan.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mobile-record-list">
        @forelse ($orders as $order)
            <details class="mobile-record">
                <summary class="mobile-record-summary">
                    <span class="mobile-record-heading">
                        <strong class="mobile-record-title">{{ $order->kode_order }}</strong>
                        <small class="mobile-record-subtitle">{{ $order->customer->nama }} · Deadline {{ $order->deadline_produksi->format('d/m/Y') }}</small>
                    </span>
                    <span class="mobile-record-summary-end">
                        <span class="badge badge-{{ $order->status }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span>
                        <span class="mobile-record-toggle" aria-hidden="true"></span>
                    </span>
                </summary>
                <div class="mobile-record-details">
                    <div class="mobile-record-info">
                        <div><span class="mobile-record-label">Tanggal Order</span><span class="mobile-record-value">{{ $order->tanggal_order->format('d/m/Y') }}</span></div>
                        <div><span class="mobile-record-label">Deadline</span><span class="mobile-record-value">{{ $order->deadline_produksi->format('d/m/Y') }}</span></div>
                        <div><span class="mobile-record-label">Total</span><span class="mobile-record-value">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</span></div>
                        <div><span class="mobile-record-label">Status</span><span class="mobile-record-value">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span></div>
                    </div>
                    <div class="mobile-record-actions">
                        <a class="btn btn-sm btn-muted" href="{{ route('orders.show', $order) }}">Detail Order</a>
                    </div>
                </div>
            </details>
        @empty
            <p class="mobile-record-empty">{{ $tab === 'aktif' ? 'Belum ada order aktif.' : 'Belum ada order selesai atau dibatalkan.' }}</p>
        @endforelse
    </div>
    {{ $orders->links() }}
@endsection
