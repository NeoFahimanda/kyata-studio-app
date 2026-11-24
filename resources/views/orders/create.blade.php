@extends('layouts.app')

@section('title', 'Buat Order')

@section('content')
    <h1>Buat Order Merchandise</h1>
    <p><a href="{{ route('orders.index') }}">&larr; Kembali ke order</a></p>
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
        <p><em>Petugas: {{ auth()->user()->name }} (otomatis dari akun yang login).</em></p>
        <label for="tanggal_order">Tanggal Order</label>
        <input type="date" name="tanggal_order" id="tanggal_order" value="{{ old('tanggal_order', today()->toDateString()) }}" required>
        <label for="deadline_produksi">Deadline Produksi</label>
        <input type="date" name="deadline_produksi" id="deadline_produksi" value="{{ old('deadline_produksi') }}" required>
        @error('deadline_produksi') <div class="error">{{ $message }}</div> @enderror
        <h2>Pilih Produk dan Jumlah</h2>
        <div class="checkbox-list">
            @forelse ($products as $product)
                <div class="product-order-row" style="border-bottom: 1px solid #e5e7eb; padding: 10px 0;">
                    <label style="display:flex;gap:8px;align-items:center">
                        <input type="checkbox" class="select-product" data-product="{{ $product->id }}">
                        <span>{{ $product->nama_produk }} — {{ $product->varian }} ({{ $product->category->nama_kategori }})</span>
                    </label>
                    <small>Rp {{ number_format($product->harga_satuan, 0, ',', '.') }} · stok {{ $product->stok_bahan }}</small>
                    <label>Jumlah
                        <input type="number" class="item-quantity" min="1" value="1" disabled>
                    </label>
                    <label>Catatan desain
                        <input type="text" class="item-note" placeholder="File desain A / B" disabled>
                    </label>
                </div>
            @empty
                <p>Belum ada produk untuk dipesan.</p>
            @endforelse
        </div>
        <div id="order-items"></div>
        @error('items') <div class="error">{{ $message }}</div> @enderror
        <button type="submit" class="btn" style="margin-top: 20px;">Simpan Order</button>
    </form>
    <script>
        document.querySelectorAll('.product-order-row').forEach((row) => {
            const checkbox = row.querySelector('.select-product');
            const inputs = row.querySelectorAll('.item-quantity, .item-note');
            checkbox.addEventListener('change', () => inputs.forEach((input) => input.disabled = !checkbox.checked));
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
