@extends('layouts.app')

@section('title', 'Buat Order')

@section('content')
    <h1>Buat Order Merchandise</h1>
    <p><a class="btn btn-muted" href="{{ route('orders.index') }}">&larr; Kembali ke order</a></p>
    <form action="{{ route('orders.store') }}" method="POST" id="order-form"
        data-can-override-price="{{ auth()->user()->role === 'admin' ? 'true' : 'false' }}">
        @csrf
        <label for="customer_id">Pelanggan</label>
        <select name="customer_id" id="customer_id" required>
            <option value="">-- Pilih Pelanggan --</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                    {{ $customer->nama }} — {{ $customer->instansi_komunitas }} ({{ $customer->tier }})
                </option>
            @endforeach
        </select>
        @error('customer_id') <div class="error">{{ $message }}</div> @enderror
        <label for="user_id">PIC / Petugas</label>
        <select name="user_id" id="user_id">
            @foreach ($staffUsers as $staffUser)
                <option value="{{ $staffUser->id }}" @selected(old('user_id', auth()->id()) == $staffUser->id)>{{ $staffUser->name }}</option>
            @endforeach
        </select>
        @error('user_id') <div class="error">{{ $message }}</div> @enderror
        <label for="tanggal_order">Tanggal Order</label>
        <input type="date" name="tanggal_order" id="tanggal_order" value="{{ old('tanggal_order', today()->toDateString()) }}" required>
        <label for="deadline_produksi">Deadline Produksi</label>
        <input type="date" name="deadline_produksi" id="deadline_produksi" value="{{ old('deadline_produksi') }}" required>
        @error('deadline_produksi') <div class="error">{{ $message }}</div> @enderror
        <h2>Pilih Produk dan Jumlah</h2>
        <div class="checkbox-list">
            @forelse ($products as $product)
                @php($priceTiersJson = $product->priceTiers->map(fn ($tier) => ['min_qty' => $tier->min_qty, 'unit_price' => $tier->unit_price])->values()->toJson())
                <div class="product-order-row" data-base-price="{{ $product->harga_satuan }}" data-price-tiers="{{ $priceTiersJson }}">
                    <div class="product-order-heading">
                        <label class="product-order-select">
                            <input type="checkbox" class="select-product" data-product="{{ $product->id }}">
                            <span>
                                <strong>{{ $product->nama_produk }}</strong>
                                <span class="product-variant">{{ $product->varian }} · {{ $product->category->nama_kategori }}</span>
                            </span>
                        </label>
                        <span class="product-stock">Harga dasar Rp {{ number_format($product->harga_satuan, 0, ',', '.') }} <span aria-hidden="true">·</span> Stok {{ $product->stok_bahan }}</span>
                    </div>
                    <div class="product-order-fields">
                        <label class="product-field">Jumlah
                            <input type="number" class="item-quantity" min="1" value="1" disabled>
                        </label>
                        <label class="product-field">Harga Satuan (Rp)
                            <input type="number" class="item-price" min="0" value="{{ $product->harga_satuan }}" required disabled
                                @if (auth()->user()->role !== 'admin') readonly @endif>
                        </label>
                        <label class="product-field">Catatan desain
                            <input type="text" class="item-note" placeholder="File desain A / B" disabled>
                        </label>
                    </div>
                    <small class="unit-price-hint" aria-live="polite"></small>
                </div>
            @empty
                <p>Belum ada produk untuk dipesan.</p>
            @endforelse
        </div>
        <div id="order-items"></div>
        @error('items') <div class="error">{{ $message }}</div> @enderror
        @if (auth()->user()->role === 'admin')
            <section class="payment-form">
                <h2>Diskon Order</h2>
                <div class="form-grid">
                    <label>Diskon (Rp)
                        <input type="number" name="discount_amount" id="discount_amount" min="0" value="{{ old('discount_amount', 0) }}">
                    </label>
                    <label>Catatan Diskon
                        <input type="text" name="discount_note" maxlength="255" value="{{ old('discount_note') }}">
                    </label>
                </div>
                @error('discount_amount') <div class="error">{{ $message }}</div> @enderror
                @error('discount_note') <div class="error">{{ $message }}</div> @enderror
            </section>
        @endif
        <section class="order-total-preview" aria-live="polite">
            <div><span>Subtotal</span><strong id="subtotal-preview">Rp 0</strong></div>
            <div><span>Diskon</span><strong id="discount-preview">- Rp 0</strong></div>
            <div><span>Estimasi Total</span><strong id="total-preview">Rp 0</strong></div>
        </section>
        <button type="submit" class="btn">Simpan Order</button>
    </form>
    <script>
        const orderForm = document.getElementById('order-form');
        const canOverridePrice = orderForm.dataset.canOverridePrice === 'true';
        const currency = new Intl.NumberFormat('id-ID');
        const formatRupiah = (amount) => `Rp ${currency.format(amount)}`;
        const updateOrderPreview = () => {
            let subtotal = 0;
            document.querySelectorAll('.product-order-row').forEach((row) => {
                if (!row.querySelector('.select-product').checked) return;
                subtotal += Number(row.querySelector('.item-quantity').value || 0)
                    * Number(row.querySelector('.item-price').value || 0);
            });
            const discount = Number(document.getElementById('discount_amount')?.value || 0);
            document.getElementById('subtotal-preview').textContent = formatRupiah(subtotal);
            document.getElementById('discount-preview').textContent = `- ${formatRupiah(discount)}`;
            document.getElementById('total-preview').textContent = formatRupiah(Math.max(0, subtotal - discount));
        };
        const updateUnitPrice = (row) => {
            const priceInput = row.querySelector('.item-price');
            const hint = row.querySelector('.unit-price-hint');
            if (priceInput.dataset.manual === 'true') {
                hint.textContent = 'Harga override manual';
                return;
            }
            const quantity = Number(row.querySelector('.item-quantity').value || 0);
            const tiers = JSON.parse(row.dataset.priceTiers);
            const tier = tiers
                .filter((entry) => quantity >= entry.min_qty)
                .sort((a, b) => b.min_qty - a.min_qty)[0];
            priceInput.value = tier ? tier.unit_price : row.dataset.basePrice;
            hint.textContent = tier ? `Harga grosir ≥ ${tier.min_qty} pcs diterapkan` : '';
        };
        document.querySelectorAll('.product-order-row').forEach((row) => {
            const checkbox = row.querySelector('.select-product');
            const quantity = row.querySelector('.item-quantity');
            const price = row.querySelector('.item-price');
            const inputs = row.querySelectorAll('.item-quantity, .item-note, .item-price');
            checkbox.addEventListener('change', () => {
                row.classList.toggle('is-selected', checkbox.checked);
                inputs.forEach((input) => input.disabled = !checkbox.checked);
                updateUnitPrice(row);
                updateOrderPreview();
            });
            quantity.addEventListener('input', () => {
                updateUnitPrice(row);
                updateOrderPreview();
            });
            price.addEventListener('input', () => {
                if (canOverridePrice) {
                    price.dataset.manual = 'true';
                    row.querySelector('.unit-price-hint').textContent = 'Harga override manual';
                }
                updateOrderPreview();
            });
        });
        document.getElementById('discount_amount')?.addEventListener('input', updateOrderPreview);
        document.getElementById('order-form').addEventListener('submit', () => {
            const payload = document.getElementById('order-items');
            payload.replaceChildren();
            let index = 0;
            document.querySelectorAll('.product-order-row').forEach((row) => {
                const checkbox = row.querySelector('.select-product');
                if (!checkbox.checked) return;
                const values = {
                    product_id: checkbox.dataset.product,
                    jumlah: row.querySelector('.item-quantity').value,
                    harga_deal: row.querySelector('.item-price').value,
                    harga_manual: canOverridePrice && row.querySelector('.item-price').dataset.manual === 'true' ? '1' : '0',
                    catatan_desain: row.querySelector('.item-note').value,
                };
                Object.entries(values).forEach(([key, value]) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `items[${index}][${key}]`;
                    input.value = value;
                    payload.appendChild(input);
                });
                index++;
            });
        });
        updateOrderPreview();
    </script>
@endsection
