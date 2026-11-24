@extends('layouts.app')

@section('title', 'Detail Order')

@section('content')
    <h1>Order {{ $order->kode_order }}</h1>
    <p><a href="{{ route('orders.index') }}">&larr; Kembali ke order</a></p>
    <table class="order-info">
        <tr><th>Pelanggan</th><td>{{ $order->customer->nama }} ({{ $order->customer->instansi_komunitas }})</td></tr>
        <tr><th>Petugas</th><td>{{ $order->user->name }}</td></tr>
        <tr><th>Tanggal Order</th><td>{{ $order->tanggal_order->format('d/m/Y') }}</td></tr>
        <tr><th>Deadline Produksi</th><td>{{ $order->deadline_produksi->format('d/m/Y') }}</td></tr>
        <tr><th>Tanggal Selesai</th><td>{{ $order->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td></tr>
        <tr><th>Status</th><td><span class="badge badge-{{ $order->status }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span></td></tr>
        <tr><th>Total Harga</th><td>Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td></tr>
    </table>
    <h2>Rincian Produk</h2>
    <table>
        <thead><tr><th>Produk</th><th>Jumlah</th><th>Harga Deal</th><th>Subtotal</th><th>Catatan Desain</th></tr></thead>
        <tbody>
        @foreach ($order->orderItems as $item)
            <tr>
                <td>{{ $item->product->nama_produk }} — {{ $item->product->varian }}</td>
                <td>{{ $item->jumlah }}</td><td>Rp {{ number_format($item->harga_deal, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($item->jumlah * $item->harga_deal, 0, ',', '.') }}</td>
                <td>{{ $item->catatan_desain ?: '-' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @php
        $nextStatuses = [
            'menunggu_dp' => ['diproses', 'dibatalkan'],
            'diproses' => ['siap_diambil'],
            'siap_diambil' => ['selesai'],
        ][$order->status] ?? [];
    @endphp
    @if ($nextStatuses)
        <h2>Perbarui Status</h2>
        @foreach ($nextStatuses as $status)
            <form class="inline" action="{{ route('orders.status', $order) }}" method="POST">
                @csrf @method('PUT')
                <input type="hidden" name="status" value="{{ $status }}">
                <button class="btn" type="submit" onclick="return confirm('Ubah status menjadi {{ str_replace('_', ' ', $status) }}?')">
                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                </button>
            </form>
        @endforeach
    @endif
@endsection
