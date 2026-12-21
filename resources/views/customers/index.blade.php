@extends('layouts.app')

@section('title', 'Pelanggan')

@section('content')
    <h1>Pelanggan</h1>
    <p><a href="{{ route('customers.create') }}" class="btn">+ Tambah Pelanggan</a></p>
    <form class="customer-search" method="GET" action="{{ route('customers.index') }}">
        <label for="search">Cari nama atau komunitas</label>
        <input name="search" id="search" value="{{ request('search') }}">
        <div class="customer-search-actions">
            <button class="btn" type="submit">Cari</button>
        </div>
    </form>
    <table>
        <thead><tr><th>Nama</th><th>Instansi / Komunitas</th><th>Email</th><th>Telepon</th><th>Tier</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($customers as $customer)
            <tr>
                <td>{{ $customer->nama }}</td><td>{{ $customer->instansi_komunitas }}</td><td>{{ $customer->email }}</td>
                <td>{{ $customer->nomor_telepon }}</td><td>{{ ucfirst($customer->tier) }}</td><td>{{ ucfirst($customer->status) }}</td>
                <td>
                    <div class="table-actions">
                        <a class="btn btn-sm btn-muted" href="{{ route('customers.show', $customer) }}">Detail</a>
                        <a class="btn btn-sm" href="{{ route('customers.edit', $customer) }}">Edit</a>
                        <form class="inline" action="{{ route('customers.destroy', $customer) }}" method="POST"
                            data-confirm-title="Hapus pelanggan?"
                            data-confirm-message="Pelanggan ini akan dihapus. Tindakan ini tidak dapat dibatalkan."
                            data-confirm-action="Ya, hapus"
                            data-confirm-variant="danger">
                            @csrf @method('DELETE') <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7">Belum ada pelanggan.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $customers->withQueryString()->links() }}
@endsection
