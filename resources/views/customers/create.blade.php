@extends('layouts.app')

@section('title', 'Tambah Pelanggan')

@section('content')
    <h1>Tambah Pelanggan</h1>
    <p><a href="{{ route('customers.index') }}">&larr; Kembali ke pelanggan</a></p>
    <form action="{{ route('customers.store') }}" method="POST">
        @csrf
        <label for="nama">Nama</label>
        <input name="nama" id="nama" value="{{ old('nama') }}" required>
        @error('nama') <div class="error">{{ $message }}</div> @enderror
        <label for="instansi_komunitas">Instansi / Komunitas</label>
        <input name="instansi_komunitas" id="instansi_komunitas" value="{{ old('instansi_komunitas', 'Umum') }}" required>
        @error('instansi_komunitas') <div class="error">{{ $message }}</div> @enderror
        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="{{ old('email') }}" required>
        @error('email') <div class="error">{{ $message }}</div> @enderror
        <label for="nomor_telepon">Nomor Telepon</label>
        <input name="nomor_telepon" id="nomor_telepon" value="{{ old('nomor_telepon') }}" required>
        @error('nomor_telepon') <div class="error">{{ $message }}</div> @enderror
        <label for="alamat">Alamat</label>
        <textarea name="alamat" id="alamat" rows="3" required>{{ old('alamat') }}</textarea>
        @error('alamat') <div class="error">{{ $message }}</div> @enderror
        <label for="tier">Tier</label>
        <select name="tier" id="tier" required>
            <option value="reguler" @selected(old('tier', 'reguler') === 'reguler')>Reguler</option>
            <option value="komunitas" @selected(old('tier') === 'komunitas')>Komunitas</option>
        </select>
        <label for="status">Status</label>
        <select name="status" id="status" required>
            <option value="aktif" @selected(old('status', 'aktif') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(old('status') === 'nonaktif')>Nonaktif</option>
        </select>
        <button type="submit" class="btn" style="margin-top: 20px;">Simpan Pelanggan</button>
    </form>
@endsection
