<div class="form-grid">
    <label>Kode bahan
        <input type="text" name="code" maxlength="100" value="{{ old('code', $material->code ?? '') }}" required>
        @error('code') <span class="error">{{ $message }}</span> @enderror
    </label>
    <label>Nama bahan
        <input type="text" name="name" maxlength="255" value="{{ old('name', $material->name ?? '') }}" required>
        @error('name') <span class="error">{{ $message }}</span> @enderror
    </label>
    <label>Kategori
        <select name="category" required>
            @foreach (\App\Models\Material::CATEGORIES as $category)
                <option value="{{ $category }}" @selected(old('category', $material->category ?? '') === $category)>{{ ucwords(str_replace('_', ' ', $category)) }}</option>
            @endforeach
        </select>
        @error('category') <span class="error">{{ $message }}</span> @enderror
    </label>
    <label>Satuan
        <input type="text" name="unit" maxlength="50" placeholder="pcs, lembar, pack" value="{{ old('unit', $material->unit ?? '') }}" required>
        @error('unit') <span class="error">{{ $message }}</span> @enderror
    </label>
    <label>Batas minimum stok
        <input type="number" name="min_stock_alert" min="0" value="{{ old('min_stock_alert', $material->min_stock_alert ?? 0) }}" required>
        @error('min_stock_alert') <span class="error">{{ $message }}</span> @enderror
    </label>
    <label>Biaya per unit (Rp)
        <input type="number" name="unit_cost" min="0" value="{{ old('unit_cost', $material->unit_cost ?? 0) }}" required>
        @error('unit_cost') <span class="error">{{ $message }}</span> @enderror
    </label>
    <label>Lokasi penyimpanan
        <input type="text" name="location" maxlength="255" value="{{ old('location', $material->location ?? '') }}">
        @error('location') <span class="error">{{ $message }}</span> @enderror
    </label>
</div>
<label>Catatan
    <textarea name="notes" rows="3" maxlength="2000">{{ old('notes', $material->notes ?? '') }}</textarea>
    @error('notes') <span class="error">{{ $message }}</span> @enderror
</label>
