@extends('layouts.app')

@section('title', 'Order')

@section('content')
    <h1>Order Produksi</h1>
    <p><a href="{{ route('orders.create') }}" class="btn">+ Buat Order</a></p>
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
            <tr><td colspan="7">Belum ada order.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $orders->links() }}
@endsection
