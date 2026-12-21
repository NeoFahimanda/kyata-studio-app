@extends('layouts.app')

@section('title', 'Detail Order')

@section('content')
    <h1>Order {{ $order->kode_order }}</h1>
    <p><a href="{{ route('orders.index') }}">&larr; Kembali ke order</a></p>
    <table class="order-info">
        <tr><th>Pelanggan</th><td>{{ $order->customer->nama }} ({{ $order->customer->instansi_komunitas }})</td></tr>
        <tr><th>Petugas</th><td>{{ $order->user->name }}</td></tr>
        <tr><th>Tanggal Order</th><td>{{ $order->tanggal_order->format('d/m/Y') }}</td></tr>
        <tr><th>Deadline Produksi</th><td>{{ $order->deadline_produksi->format('d/m/Y') }}</td></tr>
        <tr><th>Tanggal Selesai</th><td>{{ $order->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td></tr>
        <tr><th>Status</th><td><span class="badge badge-{{ $order->status }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span></td></tr>
        <tr><th>Total Harga</th><td>Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td></tr>
        <tr><th>No. Invoice</th><td>{{ $order->invoice_number ?? '-' }}</td></tr>
        <tr><th>Status Pembayaran</th><td><span class="badge badge-payment-{{ $order->payment_status }}">{{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</span></td></tr>
        <tr><th>Metode Pembayaran</th><td>{{ $order->payment_method ?: '-' }}</td></tr>
        <tr><th>Ongkos Kirim</th><td>Rp {{ number_format($order->ongkos_kirim, 0, ',', '.') }}</td></tr>
        <tr><th>Total Tagihan</th><td>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td></tr>
        <tr><th>Sudah Dibayar</th><td>Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</td></tr>
        <tr><th>Sisa Tagihan</th><td>Rp {{ number_format($order->balance_due, 0, ',', '.') }}</td></tr>
        <tr><th>Tanggal Jatuh Tempo</th><td>{{ $order->payment_due_date?->format('d/m/Y') ?? '-' }}</td></tr>
        <tr><th>Tanggal Pembayaran</th><td>{{ $order->payment_date?->format('d/m/Y') ?? '-' }}</td></tr>
    </table>
    <div class="order-tools">
        @if ($order->status !== 'dibatalkan')
            <a class="btn btn-muted" href="{{ route('orders.invoice', $order) }}">Cetak / Download Invoice PDF</a>
        @endif
    </div>
    <section class="payment-form">
        <h2>Perbarui Pembayaran &amp; Ongkir</h2>
        <form action="{{ route('orders.payment', $order) }}" method="POST">
            @csrf @method('PUT')
            <div class="form-grid">
                <label>Status Pembayaran
                    <select name="payment_status" required>
                        @foreach (['belum_lunas' => 'Belum lunas', 'dp' => 'DP', 'lunas' => 'Lunas'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('payment_status', $order->payment_status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Metode Pembayaran
                    <select name="payment_method" id="payment_method">
                        <option value="">-- Pilih Metode --</option>
                        @foreach (\App\Models\Order::PAYMENT_METHODS as $method)
                            <option value="{{ $method }}" @selected(old('payment_method', $order->payment_method) === $method)>{{ $method }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Nominal DP (Rp)
                    <input type="number" name="nominal_dp" min="0" value="{{ old('nominal_dp', $order->nominal_dp) }}">
                </label>
                <label>Ongkos Kirim (Rp)
                    <input type="number" name="ongkos_kirim" min="0" value="{{ old('ongkos_kirim', $order->ongkos_kirim) }}">
                </label>
                <label>Tanggal Pembayaran
                    <input type="date" name="payment_date" value="{{ old('payment_date', $order->payment_date?->format('Y-m-d')) }}">
                </label>
                <label>Tanggal Jatuh Tempo
                    <input type="date" name="payment_due_date" value="{{ old('payment_due_date', $order->payment_due_date?->format('Y-m-d')) }}">
                </label>
            </div>
            @error('payment_status') <div class="error">{{ $message }}</div> @enderror
            @error('payment_method') <div class="error">{{ $message }}</div> @enderror
            @error('nominal_dp') <div class="error">{{ $message }}</div> @enderror
            @error('ongkos_kirim') <div class="error">{{ $message }}</div> @enderror
            @error('payment_date') <div class="error">{{ $message }}</div> @enderror
            @error('payment_due_date') <div class="error">{{ $message }}</div> @enderror
            <button class="btn" type="submit">Simpan Pembayaran</button>
        </form>
    </section>
    <h2>Rincian Produk</h2>
    <table>
        <thead><tr><th>Produk</th><th>Jumlah</th><th>Harga Deal</th><th>Subtotal</th><th>Catatan Desain</th></tr></thead>
        <tbody>
        @foreach ($order->orderItems as $item)
            <tr>
                <td>{{ $item->product->nama_produk }} — {{ $item->product->varian }}</td>
                <td>{{ $item->jumlah }}</td><td>Rp {{ number_format($item->harga_deal, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($item->jumlah * $item->harga_deal, 0, ',', '.') }}</td>
                <td>{{ $item->catatan_desain ?: '-' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @php
        $nextStatuses = [
            'menunggu_dp' => ['diproses', 'dibatalkan'],
            'diproses' => ['siap_diambil'],
            'siap_diambil' => ['selesai'],
        ][$order->status] ?? [];
    @endphp
    @if ($nextStatuses)
        <h2>Perbarui Status</h2>
        @foreach ($nextStatuses as $status)
            <form class="inline" action="{{ route('orders.status', $order) }}" method="POST">
                @csrf @method('PUT')
                <input type="hidden" name="status" value="{{ $status }}">
                <button class="btn" type="submit" onclick="return confirm('Ubah status menjadi {{ str_replace('_', ' ', $status) }}?')">
                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                </button>
            </form>
        @endforeach
    @endif
@endsection
