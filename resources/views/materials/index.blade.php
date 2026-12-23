@extends('layouts.app')

@section('title', 'Bahan Baku')

@section('content')
    <div class="order-header">
        <div>
            <h1>Bahan Baku</h1>
            <p>Kelola stok bahan dan riwayat mutasinya.</p>
        </div>
        <a class="btn" href="{{ route('materials.create') }}">Tambah Bahan</a>
    </div>

    <form class="material-filter" method="GET" action="{{ route('materials.index') }}">
        <label for="category">Kategori</label>
        <div class="material-filter-select">
            <select id="category" name="category">
                <option value="">Semua kategori</option>
                @foreach (\App\Models\Material::CATEGORIES as $category)
                    <option value="{{ $category }}" @selected(request('category') === $category)>{{ ucwords(str_replace('_', ' ', $category)) }}</option>
                @endforeach
            </select>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 4v15m0 0 6-6m-6 6-6-6"/>
            </svg>
        </div>
        <button class="btn btn-muted" type="submit">Filter</button>
    </form>

    <div class="material-table-wrap desktop-table-wrap">
        <table class="material-table">
            <thead>
                <tr><th>Bahan</th><th>Stok</th><th>Biaya/Unit</th><th>Lokasi</th><th>Kondisi</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($materials as $material)
                    <tr>
                        <td>
                            <strong>{{ $material->name }}</strong>
                            <small class="material-subtitle">{{ $material->code }} · {{ ucwords(str_replace('_', ' ', $material->category)) }}</small>
                        </td>
                        <td>{{ $material->stock }} {{ $material->unit }}<small class="material-subtitle">Min. {{ $material->min_stock_alert }} {{ $material->unit }}</small></td>
                        <td>Rp {{ number_format($material->unit_cost, 0, ',', '.') }}</td>
                        <td>{{ $material->location ?: '-' }}</td>
                        <td>
                            @if ($material->stock <= $material->min_stock_alert)
                                <span class="task-badge task-badge-restock">Menipis</span>
                            @else
                                <span class="badge badge-selesai">Aman</span>
                            @endif
                        </td>
                        <td>
                            <div class="material-actions">
                                <a class="btn btn-sm btn-muted" href="{{ route('materials.show', $material) }}">Detail</a>
                                <a class="btn btn-sm btn-muted" href="{{ route('materials.edit', $material) }}">Edit</a>
                                <form class="inline" action="{{ route('materials.destroy', $material) }}" method="POST" data-confirm-title="Hapus bahan baku" data-confirm-message="Hapus {{ $material->name }} dan riwayat mutasinya?" data-confirm-action="Ya, hapus" data-confirm-variant="danger">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada data bahan baku.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mobile-record-list">
        @forelse ($materials as $material)
            <details class="mobile-record">
                <summary class="mobile-record-summary">
                    <span class="mobile-record-heading">
                        <strong class="mobile-record-title">{{ $material->name }}</strong>
                        <small class="mobile-record-subtitle">{{ $material->code }} · {{ ucwords(str_replace('_', ' ', $material->category)) }}</small>
                    </span>
                    <span class="mobile-record-summary-end">
                        @if ($material->stock <= $material->min_stock_alert)
                            <span class="task-badge task-badge-restock">Menipis</span>
                        @else
                            <span class="badge badge-selesai">Aman</span>
                        @endif
                        <span class="mobile-record-toggle" aria-hidden="true"></span>
                    </span>
                </summary>
                <div class="mobile-record-details">
                    <div class="mobile-record-info">
                        <div><span class="mobile-record-label">Stok</span><span class="mobile-record-value">{{ $material->stock }} {{ $material->unit }}</span></div>
                        <div><span class="mobile-record-label">Batas Minimum</span><span class="mobile-record-value">{{ $material->min_stock_alert }} {{ $material->unit }}</span></div>
                        <div><span class="mobile-record-label">Biaya/Unit</span><span class="mobile-record-value">Rp {{ number_format($material->unit_cost, 0, ',', '.') }}</span></div>
                        <div><span class="mobile-record-label">Lokasi</span><span class="mobile-record-value">{{ $material->location ?: '-' }}</span></div>
                    </div>
                    <div class="mobile-record-actions">
                        <a class="btn btn-sm btn-muted" href="{{ route('materials.show', $material) }}">Detail</a>
                        <a class="btn btn-sm btn-muted" href="{{ route('materials.edit', $material) }}">Edit</a>
                        <form class="inline" action="{{ route('materials.destroy', $material) }}" method="POST" data-confirm-title="Hapus bahan baku" data-confirm-message="Hapus {{ $material->name }} dan riwayat mutasinya?" data-confirm-action="Ya, hapus" data-confirm-variant="danger">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                        </form>
                    </div>
                </div>
            </details>
        @empty
            <p class="mobile-record-empty">Belum ada data bahan baku.</p>
        @endforelse
    </div>
    {{ $materials->links() }}
@endsection
