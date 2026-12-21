@extends('layouts.app')

@section('title', 'Edit Bahan Baku')

@section('content')
    <div class="order-header">
        <h1>Edit Bahan Baku</h1>
        <a class="btn btn-muted" href="{{ route('materials.show', $material) }}">Kembali</a>
    </div>
    <section class="payment-form">
        <form action="{{ route('materials.update', $material) }}" method="POST">
            @csrf @method('PUT')
            @include('materials._form')
            <button class="btn" type="submit">Simpan Perubahan</button>
        </form>
    </section>
@endsection
