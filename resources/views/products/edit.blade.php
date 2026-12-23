@extends('layouts.app')

@section('title', 'Edit Produk')

@section('content')
    <h1>Edit Produk</h1>
    <p><a class="btn btn-muted" href="{{ route('products.index') }}">&larr; Kembali ke produk</a></p>
    <form action="{{ route('products.update', $product) }}" method="POST">
        @csrf
        @method('PUT')
        <label for="kode_sku">Kode SKU</label>
        <input name="kode_sku" id="kode_sku" value="{{ old('kode_sku', $product->kode_sku) }}" required>
        @error('kode_sku') <div class="error">{{ $message }}</div> @enderror
        <label for="nama_produk">Nama Produk</label>
        <input name="nama_produk" id="nama_produk" value="{{ old('nama_produk', $product->nama_produk) }}" required>
        @error('nama_produk') <div class="error">{{ $message }}</div> @enderror
        <label for="varian">Varian</label>
        <input name="varian" id="varian" value="{{ old('varian', $product->varian) }}" required>
        @error('varian') <div class="error">{{ $message }}</div> @enderror
        <label for="harga_satuan">Harga Satuan (Rp)</label>
        <input type="number" min="0" name="harga_satuan" id="harga_satuan" value="{{ old('harga_satuan', $product->harga_satuan) }}" required>
        @error('harga_satuan') <div class="error">{{ $message }}</div> @enderror
        @include('products._price-tiers')
        <label for="stok_bahan">Stok Bahan / Produk Jadi</label>
        <input type="number" min="0" name="stok_bahan" id="stok_bahan" value="{{ old('stok_bahan', $product->stok_bahan) }}" required>
        @error('stok_bahan') <div class="error">{{ $message }}</div> @enderror
        <label for="category_id">Kategori</label>
        <select name="category_id" id="category_id" required>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->nama_kategori }}</option>
            @endforeach
        </select>
        <label for="foto_produk">Foto Produk (URL opsional)</label>
        <input name="foto_produk" id="foto_produk" value="{{ old('foto_produk', $product->foto_produk) }}">
        <button type="submit" class="btn">Simpan Perubahan</button>
    </form>
@endsection
