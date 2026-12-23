@extends('layouts.app')

@section('title', 'Tambah Produk')

@section('content')
    <h1>Tambah Produk</h1>
    <p><a class="btn btn-muted" href="{{ route('products.index') }}">&larr; Kembali ke produk</a></p>
    <form action="{{ route('products.store') }}" method="POST">
        @csrf
        <label for="kode_sku">Kode SKU</label>
        <input name="kode_sku" id="kode_sku" value="{{ old('kode_sku') }}" required>
        @error('kode_sku') <div class="error">{{ $message }}</div> @enderror
        <label for="nama_produk">Nama Produk</label>
        <input name="nama_produk" id="nama_produk" value="{{ old('nama_produk') }}" required>
        @error('nama_produk') <div class="error">{{ $message }}</div> @enderror
        <label for="varian">Varian</label>
        <input name="varian" id="varian" value="{{ old('varian') }}" placeholder="58mm Glossy, Matte, Hologram" required>
        @error('varian') <div class="error">{{ $message }}</div> @enderror
        <label for="harga_satuan">Harga Satuan (Rp)</label>
        <input type="number" min="0" name="harga_satuan" id="harga_satuan" value="{{ old('harga_satuan', 0) }}" required>
        @error('harga_satuan') <div class="error">{{ $message }}</div> @enderror
        @include('products._price-tiers')
        <label for="stok_bahan">Stok Bahan / Produk Jadi</label>
        <input type="number" min="0" name="stok_bahan" id="stok_bahan" value="{{ old('stok_bahan', 0) }}" required>
        @error('stok_bahan') <div class="error">{{ $message }}</div> @enderror
        <label for="category_id">Kategori</label>
        <select name="category_id" id="category_id" required>
            <option value="">-- Pilih Kategori --</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->nama_kategori }}</option>
            @endforeach
        </select>
        @error('category_id') <div class="error">{{ $message }}</div> @enderror
        <label for="foto_produk">Foto Produk (URL opsional)</label>
        <input name="foto_produk" id="foto_produk" value="{{ old('foto_produk') }}">
        <button type="submit" class="btn">Simpan Produk</button>
    </form>
@endsection
