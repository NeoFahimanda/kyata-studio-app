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
    <div class="desktop-table-wrap">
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
    </div>
    <div class="mobile-record-list">
        @forelse ($customers as $customer)
            <details class="mobile-record">
                <summary class="mobile-record-summary">
                    <span class="mobile-record-heading">
                        <strong class="mobile-record-title">{{ $customer->nama }}</strong>
                        <small class="mobile-record-subtitle">{{ $customer->instansi_komunitas }} · {{ ucfirst($customer->tier) }}</small>
                    </span>
                    <span class="mobile-record-summary-end">
                        <span class="badge {{ $customer->status === 'aktif' ? 'badge-selesai' : 'badge-dibatalkan' }}">{{ ucfirst($customer->status) }}</span>
                        <span class="mobile-record-toggle" aria-hidden="true"></span>
                    </span>
                </summary>
                <div class="mobile-record-details">
                    <div class="mobile-record-info">
                        <div class="mobile-record-full"><span class="mobile-record-label">Email</span><span class="mobile-record-value">{{ $customer->email }}</span></div>
                        <div><span class="mobile-record-label">Telepon</span><span class="mobile-record-value">{{ $customer->nomor_telepon }}</span></div>
                        <div><span class="mobile-record-label">Tier</span><span class="mobile-record-value">{{ ucfirst($customer->tier) }}</span></div>
                        <div><span class="mobile-record-label">Instansi / Komunitas</span><span class="mobile-record-value">{{ $customer->instansi_komunitas }}</span></div>
                        <div><span class="mobile-record-label">Status</span><span class="mobile-record-value">{{ ucfirst($customer->status) }}</span></div>
                    </div>
                    <div class="mobile-record-actions">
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
                </div>
            </details>
        @empty
            <p class="mobile-record-empty">Belum ada pelanggan.</p>
        @endforelse
    </div>
    {{ $customers->withQueryString()->links() }}
@endsection
