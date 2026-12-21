@extends('layouts.app')

@section('title', $material->name)

@section('content')
    <div class="order-header">
        <div>
            <h1>{{ $material->name }}</h1>
            <p>{{ $material->code }} · {{ ucwords(str_replace('_', ' ', $material->category)) }}</p>
        </div>
        <div class="table-actions">
            <a class="btn btn-muted" href="{{ route('materials.index') }}">Kembali</a>
            <a class="btn" href="{{ route('materials.edit', $material) }}">Edit</a>
        </div>
    </div>

    <table class="order-info order-summary">
        <tr><th>Stok</th><td>{{ $material->stock }} {{ $material->unit }}</td></tr>
        <tr><th>Batas Minimum</th><td>{{ $material->min_stock_alert }} {{ $material->unit }}</td></tr>
        <tr><th>Kondisi</th><td>@if ($material->stock <= $material->min_stock_alert)<span class="task-badge task-badge-restock">Menipis</span>@else Aman @endif</td></tr>
        <tr><th>Biaya per Unit</th><td>Rp {{ number_format($material->unit_cost, 0, ',', '.') }}</td></tr>
        <tr><th>Lokasi</th><td>{{ $material->location ?: '-' }}</td></tr>
        <tr><th>Catatan</th><td>{{ $material->notes ?: '-' }}</td></tr>
    </table>

    <section class="payment-form">
        <h2>Catat Mutasi Stok</h2>
        <p>Untuk penyesuaian, jumlah adalah stok akhir berdasarkan hitung fisik. Catatan penyesuaian wajib diisi.</p>
        <form action="{{ route('materials.movements.store', $material) }}" method="POST">
            @csrf
            <div class="form-grid">
                <label>Jenis mutasi
                    <select name="type" required>
                        @foreach (\App\Models\StockMovement::TYPES as $type)
                            <option value="{{ $type }}" @selected(old('type') === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                    @error('type') <span class="error">{{ $message }}</span> @enderror
                </label>
                <label>Jumlah / stok akhir
                    <input type="number" name="quantity" min="0" value="{{ old('quantity') }}" required>
                    @error('quantity') <span class="error">{{ $message }}</span> @enderror
                </label>
                <label>Referensi
                    <input type="text" name="reference" maxlength="255" value="{{ old('reference') }}">
                    @error('reference') <span class="error">{{ $message }}</span> @enderror
                </label>
            </div>
            <label>Catatan
                <textarea name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
                @error('notes') <span class="error">{{ $message }}</span> @enderror
            </label>
            <button class="btn" type="submit">Simpan Mutasi</button>
        </form>
    </section>

    <section class="dashboard-section">
        <h2>Riwayat Mutasi</h2>
        <div class="dashboard-table-wrap">
            <table>
                <thead><tr><th>Waktu</th><th>Jenis</th><th>Perubahan</th><th>Referensi</th><th>Petugas</th><th>Catatan</th></tr></thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td>{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ ucfirst($movement->type) }}</td>
                            <td>{{ $movement->type === 'keluar' ? '-' : '' }}{{ $movement->quantity }} {{ $material->unit }}</td>
                            <td>{{ $movement->reference ?: '-' }}</td>
                            <td>{{ $movement->user?->name ?? '-' }}</td>
                            <td>{{ $movement->notes ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Belum ada riwayat mutasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $movements->links() }}
    </section>
@endsection
