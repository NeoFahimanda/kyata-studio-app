@extends('layouts.app')

@section('title', 'Produk')

@section('content')
    <h1>Produk Merchandise</h1>
    <p><a href="{{ route('products.create') }}" class="btn">+ Tambah Produk</a></p>
    <table>
        <thead><tr><th>SKU</th><th>Produk</th><th>Varian</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($products as $product)
            <tr>
                <td>{{ $product->kode_sku }}</td><td>{{ $product->nama_produk }}</td><td>{{ $product->varian }}</td>
                <td>{{ $product->category->nama_kategori }}</td><td>Rp {{ number_format($product->harga_satuan, 0, ',', '.') }}</td><td>{{ $product->stok_bahan }}</td>
                <td><a href="{{ route('products.show', $product) }}">Detail</a> | <a href="{{ route('products.edit', $product) }}">Edit</a>
                    <form class="inline" action="{{ route('products.destroy', $product) }}" method="POST" onsubmit="return confirm('Hapus produk ini?')">
                        @csrf @method('DELETE') <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7">Belum ada produk.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $products->links() }}
@endsection
