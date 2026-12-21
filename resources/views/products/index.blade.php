@extends('layouts.app')

@section('title', 'Produk')

@section('content')
    <h1>Produk Merchandise</h1>
    @if (auth()->user()->role === 'admin')
        <p>
            <a href="{{ route('products.create') }}" class="btn">+ Tambah Produk</a>
            <a href="{{ route('categories.index') }}" class="btn btn-muted">Kelola Kategori</a>
        </p>
    @endif
    <table>
        <thead><tr><th>SKU</th><th>Produk</th><th>Varian</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($products as $product)
            <tr>
                <td>{{ $product->kode_sku }}</td><td>{{ $product->nama_produk }}</td><td>{{ $product->varian }}</td>
                <td>{{ $product->category->nama_kategori }}</td><td>Rp {{ number_format($product->harga_satuan, 0, ',', '.') }}</td><td>{{ $product->stok_bahan }}</td>
                <td>
                    <div class="table-actions">
                        <a class="btn btn-sm btn-muted" href="{{ route('products.show', $product) }}">Detail</a>
                        @if (auth()->user()->role === 'admin')
                            <a class="btn btn-sm" href="{{ route('products.edit', $product) }}">Edit</a>
                            <form class="inline" action="{{ route('products.destroy', $product) }}" method="POST"
                                data-confirm-title="Hapus produk?"
                                data-confirm-message="Produk ini akan dihapus. Tindakan ini tidak dapat dibatalkan."
                                data-confirm-action="Ya, hapus"
                                data-confirm-variant="danger">
                                @csrf @method('DELETE') <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7">Belum ada produk.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $products->links() }}
@endsection
