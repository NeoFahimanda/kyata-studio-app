@extends('layouts.app')

@section('title', 'Edit Pelanggan')

@section('content')
    <h1>Edit Pelanggan</h1>
    <p><a href="{{ route('customers.index') }}">&larr; Kembali ke pelanggan</a></p>
    <form action="{{ route('customers.update', $customer) }}" method="POST">
        @csrf @method('PUT')
        <label for="nama">Nama</label>
        <input name="nama" id="nama" value="{{ old('nama', $customer->nama) }}" required>
        <label for="instansi_komunitas">Instansi / Komunitas</label>
        <input name="instansi_komunitas" id="instansi_komunitas" value="{{ old('instansi_komunitas', $customer->instansi_komunitas) }}" required>
        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="{{ old('email', $customer->email) }}" required>
        <label for="nomor_telepon">Nomor Telepon</label>
        <input name="nomor_telepon" id="nomor_telepon" value="{{ old('nomor_telepon', $customer->nomor_telepon) }}" required>
        <label for="alamat">Alamat</label>
        <textarea name="alamat" id="alamat" rows="3" required>{{ old('alamat', $customer->alamat) }}</textarea>
        <label for="tier">Tier</label>
        <select name="tier" id="tier" required>
            <option value="reguler" @selected(old('tier', $customer->tier) === 'reguler')>Reguler</option>
            <option value="komunitas" @selected(old('tier', $customer->tier) === 'komunitas')>Komunitas</option>
        </select>
        <label for="status">Status</label>
        <select name="status" id="status" required>
            <option value="aktif" @selected(old('status', $customer->status) === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(old('status', $customer->status) === 'nonaktif')>Nonaktif</option>
        </select>
        <button type="submit" class="btn" style="margin-top: 20px;">Simpan Perubahan</button>
    </form>
@endsection
