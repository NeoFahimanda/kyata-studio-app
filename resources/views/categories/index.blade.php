@extends('layouts.app')

@section('title', 'Daftar Kategori')

@section('content')
    <h1>Daftar Kategori</h1>

    <p><a href="{{ route('categories.create') }}" class="btn">+ Tambah Kategori</a></p>

    <div class="desktop-table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $category['id'] }}</td>
                        <td>{{ $category['nama_kategori'] }}</td>
                        <td>{{ $category['deskripsi'] ?? '-' }}</td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-sm" href="{{ route('categories.edit', $category['id']) }}">Edit</a>
                                <form class="inline" action="{{ route('categories.destroy', $category['id']) }}" method="POST"
                                    data-confirm-title="Hapus kategori?"
                                    data-confirm-message="Kategori ini akan dihapus. Tindakan ini tidak dapat dibatalkan."
                                    data-confirm-action="Ya, hapus"
                                    data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Belum ada data kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mobile-record-list">
        @forelse ($categories as $category)
            <details class="mobile-record">
                <summary class="mobile-record-summary">
                    <span class="mobile-record-heading">
                        <strong class="mobile-record-title">{{ $category['nama_kategori'] }}</strong>
                        <small class="mobile-record-subtitle">Kategori #{{ $category['id'] }}</small>
                    </span>
                    <span class="mobile-record-toggle" aria-hidden="true"></span>
                </summary>
                <div class="mobile-record-details">
                    <div class="mobile-record-info">
                        <div class="mobile-record-full"><span class="mobile-record-label">Deskripsi</span><span class="mobile-record-value">{{ $category['deskripsi'] ?? '-' }}</span></div>
                    </div>
                    <div class="mobile-record-actions">
                        <a class="btn btn-sm" href="{{ route('categories.edit', $category['id']) }}">Edit</a>
                        <form class="inline" action="{{ route('categories.destroy', $category['id']) }}" method="POST"
                            data-confirm-title="Hapus kategori?"
                            data-confirm-message="Kategori ini akan dihapus. Tindakan ini tidak dapat dibatalkan."
                            data-confirm-action="Ya, hapus"
                            data-confirm-variant="danger">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                        </form>
                    </div>
                </div>
            </details>
        @empty
            <p class="mobile-record-empty">Belum ada data kategori.</p>
        @endforelse
    </div>

    {{ $categories->links() }}
@endsection