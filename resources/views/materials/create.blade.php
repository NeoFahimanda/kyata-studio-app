@extends('layouts.app')

@section('title', 'Tambah Bahan Baku')

@section('content')
    <div class="order-header">
        <h1>Tambah Bahan Baku</h1>
        <a class="btn btn-muted" href="{{ route('materials.index') }}">Kembali</a>
    </div>
    <p>Stok awal dimulai dari nol. Catat stok fisik melalui mutasi agar riwayat stok tetap lengkap.</p>
    <section class="payment-form">
        <form action="{{ route('materials.store') }}" method="POST">
            @csrf
            @include('materials._form')
            <button class="btn" type="submit">Simpan Bahan</button>
        </form>
    </section>
@endsection
