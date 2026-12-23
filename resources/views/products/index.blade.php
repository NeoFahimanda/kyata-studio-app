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
    <div class="desktop-table-wrap">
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
    </div>
    <div class="mobile-record-list">
        @forelse ($products as $product)
            <details class="mobile-record">
                <summary class="mobile-record-summary">
                    <span class="mobile-record-heading">
                        <strong class="mobile-record-title">{{ $product->nama_produk }}</strong>
                        <small class="mobile-record-subtitle">SKU: {{ $product->kode_sku }} · {{ $product->category->nama_kategori }}</small>
                    </span>
                    <span class="mobile-record-toggle" aria-hidden="true"></span>
                </summary>
                <div class="mobile-record-details">
                    <div class="mobile-record-info">
                        <div><span class="mobile-record-label">Varian</span><span class="mobile-record-value">{{ $product->varian }}</span></div>
                        <div><span class="mobile-record-label">Kategori</span><span class="mobile-record-value">{{ $product->category->nama_kategori }}</span></div>
                        <div><span class="mobile-record-label">Harga</span><span class="mobile-record-value">Rp {{ number_format($product->harga_satuan, 0, ',', '.') }}</span></div>
                        <div><span class="mobile-record-label">Stok</span><span class="mobile-record-value">{{ $product->stok_bahan }}</span></div>
                    </div>
                    <div class="mobile-record-actions">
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
                </div>
            </details>
        @empty
            <p class="mobile-record-empty">Belum ada produk.</p>
        @endforelse
    </div>
    {{ $products->links() }}
@endsection
