@php($priceTiers = old('price_tiers', $priceTiers))
<section class="payment-form">
    <h2>Harga Grosir Bertahap (Opsional)</h2>
    <div id="price-tiers">
        @foreach ($priceTiers as $index => $tier)
            <div class="form-grid price-tier-row">
                <label>Minimal Qty
                    <input type="number" min="2" data-tier-field="min_qty" value="{{ $tier['min_qty'] ?? '' }}" required>
                </label>
                <label>Harga Satuan (Rp)
                    <input type="number" min="0" data-tier-field="unit_price" value="{{ $tier['unit_price'] ?? '' }}" required>
                </label>
                <button class="btn btn-muted" type="button" data-remove-tier>Hapus Level</button>
                @error("price_tiers.$index.min_qty") <div class="error">{{ $message }}</div> @enderror
                @error("price_tiers.$index.unit_price") <div class="error">{{ $message }}</div> @enderror
            </div>
        @endforeach
    </div>
    @error('price_tiers') <div class="error">{{ $message }}</div> @enderror
    <button class="btn btn-muted" id="add-price-tier" type="button">+ Tambah Level</button>
</section>
<template id="price-tier-template">
    <div class="form-grid price-tier-row">
        <label>Minimal Qty
            <input type="number" min="2" data-tier-field="min_qty" required>
        </label>
        <label>Harga Satuan (Rp)
            <input type="number" min="0" data-tier-field="unit_price" required>
        </label>
        <button class="btn btn-muted" type="button" data-remove-tier>Hapus Level</button>
    </div>
</template>
<script>
    const priceTierContainer = document.getElementById('price-tiers');
    const priceTierTemplate = document.getElementById('price-tier-template');
    const reindexPriceTiers = () => {
        priceTierContainer.querySelectorAll('.price-tier-row').forEach((row, index) => {
            row.querySelectorAll('[data-tier-field]').forEach((input) => {
                input.name = `price_tiers[${index}][${input.dataset.tierField}]`;
            });
        });
    };
    document.getElementById('add-price-tier').addEventListener('click', () => {
        priceTierContainer.appendChild(priceTierTemplate.content.cloneNode(true));
        reindexPriceTiers();
    });
    priceTierContainer.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-tier]');
        if (!removeButton) return;
        removeButton.closest('.price-tier-row').remove();
        reindexPriceTiers();
    });
    reindexPriceTiers();
</script>
