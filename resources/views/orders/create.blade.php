@extends('layouts.app')

@section('title', 'Buat Order')

@section('content')
    <h1>Buat Order Merchandise</h1>
    <p><a class="btn btn-muted" href="{{ route('orders.index') }}">&larr; Kembali ke order</a></p>
    <form action="{{ route('orders.store') }}" method="POST" id="order-form">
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
                <div class="product-order-row">
                    <div class="product-order-heading">
                        <label class="product-order-select">
                            <input type="checkbox" class="select-product" data-product="{{ $product->id }}">
                            <span>
                                <strong>{{ $product->nama_produk }}</strong>
                                <span class="product-variant">{{ $product->varian }} · {{ $product->category->nama_kategori }}</span>
                            </span>
                        </label>
                        <span class="product-stock">Rp {{ number_format($product->harga_satuan, 0, ',', '.') }} <span aria-hidden="true">·</span> Stok {{ $product->stok_bahan }}</span>
                    </div>
                    <div class="product-order-fields">
                        <label class="product-field">Jumlah
                            <input type="number" class="item-quantity" min="1" value="1" disabled>
                        </label>
                        <label class="product-field">Catatan desain
                            <input type="text" class="item-note" placeholder="File desain A / B" disabled>
                        </label>
                    </div>
                </div>
            @empty
                <p>Belum ada produk untuk dipesan.</p>
            @endforelse
        </div>
        <div id="order-items"></div>
        @error('items') <div class="error">{{ $message }}</div> @enderror
        <button type="submit" class="btn">Simpan Order</button>
    </form>
    <script>
        document.querySelectorAll('.product-order-row').forEach((row) => {
            const checkbox = row.querySelector('.select-product');
            const inputs = row.querySelectorAll('.item-quantity, .item-note');
            checkbox.addEventListener('change', () => {
                row.classList.toggle('is-selected', checkbox.checked);
                inputs.forEach((input) => input.disabled = !checkbox.checked);
            });
        });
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
    </script>
@endsection
