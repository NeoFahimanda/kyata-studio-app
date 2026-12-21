@extends('layouts.app')

@section('title', 'Detail Produk')

@section('content')
    <h1>{{ $product->nama_produk }}</h1>
    <p><a class="btn btn-muted" href="{{ route('products.index') }}">&larr; Kembali ke produk</a></p>
    <table class="order-info">
        <tr><th>SKU</th><td>{{ $product->kode_sku }}</td></tr>
        <tr><th>Varian</th><td>{{ $product->varian }}</td></tr>
        <tr><th>Kategori</th><td>{{ $product->category->nama_kategori }}</td></tr>
        <tr><th>Harga Satuan</th><td>Rp {{ number_format($product->harga_satuan, 0, ',', '.') }}</td></tr>
        <tr><th>Stok Bahan</th><td>{{ $product->stok_bahan }}</td></tr>
    </table>
@endsection
