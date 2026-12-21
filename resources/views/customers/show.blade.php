@extends('layouts.app')

@section('title', 'Detail Pelanggan')

@section('content')
    <h1>{{ $customer->nama }}</h1>
    <p><a class="btn btn-muted" href="{{ route('customers.index') }}">&larr; Kembali ke pelanggan</a></p>
    <table class="order-info">
        <tr><th>Instansi / Komunitas</th><td>{{ $customer->instansi_komunitas }}</td></tr>
        <tr><th>Email</th><td>{{ $customer->email }}</td></tr>
        <tr><th>Nomor Telepon</th><td>{{ $customer->nomor_telepon }}</td></tr>
        <tr><th>Alamat</th><td>{{ $customer->alamat }}</td></tr>
        <tr><th>Tier</th><td>{{ ucfirst($customer->tier) }}</td></tr>
    </table>
    <h2>Riwayat Order</h2>
    <ul>@forelse ($customer->orders as $order)
        <li><a href="{{ route('orders.show', $order) }}">{{ $order->kode_order }}</a> — {{ ucfirst($order->status) }} — Rp {{ number_format($order->total_harga, 0, ',', '.') }}</li>
    @empty
        <li>Belum ada order.</li>
    @endforelse</ul>
@endsection
