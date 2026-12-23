@extends('layouts.app')

@section('title', 'Detail Order')

@section('content')
    <div class="order-header">
        <h1>Order {{ $order->kode_order }}</h1>
        <a class="btn btn-muted" href="{{ route('orders.index') }}">&larr; Kembali ke order</a>
    </div>
    @php
        $nextStatuses = [
            'menunggu_dp' => ['diproses', 'dibatalkan'],
            'diproses' => ['siap_diambil'],
            'siap_diambil' => ['dikirim', 'selesai'],
            'dikirim' => ['selesai'],
        ][$order->status] ?? [];
        $statusLabels = [
            'diproses' => 'Mulai Diproses',
            'siap_diambil' => 'Siap Diambil',
            'dikirim' => 'Dikirim',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Batalkan Order',
        ];
    @endphp
    @if ($nextStatuses)
        <section class="order-status-panel">
            <div class="order-status-heading">
                <h2>Perbarui Status</h2>
                <span class="badge badge-{{ $order->status }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span>
            </div>
            <div class="order-status-actions">
                @foreach ($nextStatuses as $status)
                    <form class="inline" action="{{ route('orders.status', $order) }}" method="POST"
                        data-confirm-title="Konfirmasi perubahan status"
                        data-confirm-message="Ubah status menjadi {{ str_replace('_', ' ', $status) }}?"
                        data-confirm-action="Ya, ubah status"
                        data-confirm-variant="{{ $status === 'dibatalkan' ? 'danger' : 'primary' }}"
                        @if ($status === 'selesai' && $order->payment_status !== 'lunas')
                            data-confirm-block-title="Pembayaran belum lunas"
                            data-confirm-block-message="Pelunasan diperlukan sebelum order dapat diselesaikan. Sisa tagihan Rp {{ number_format($order->balance_due, 0, ',', '.') }}."
                        @endif>
                        @csrf @method('PUT')
                        <input type="hidden" name="status" value="{{ $status }}">
                        <button class="btn btn-status btn-status-{{ $status }}" type="submit">
                            {{ $statusLabels[$status] }}
                        </button>
                    </form>
                @endforeach
            </div>
        </section>
    @endif
    <table class="order-info order-summary">
        <tr><th>Pelanggan</th><td>{{ $order->customer->nama }} ({{ $order->customer->instansi_komunitas }})</td></tr>
        <tr><th>Petugas</th><td>{{ $order->user->name }}</td></tr>
        <tr><th>Deadline Produksi</th><td>{{ $order->deadline_produksi->format('d/m/Y') }}</td></tr>
        <tr><th>Subtotal</th><td>Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td></tr>
        <tr>
            <th>Diskon</th>
            <td>- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}
                @if ($order->discount_amount > 0 && $order->discount_note) <small>({{ $order->discount_note }})</small> @endif
            </td>
        </tr>
        <tr><th>Ongkos Kirim</th><td>Rp {{ number_format($order->ongkos_kirim, 0, ',', '.') }}</td></tr>
        <tr><th>Total Tagihan</th><td>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td></tr>
        <tr><th>Sisa Tagihan</th><td>Rp {{ number_format($order->balance_due, 0, ',', '.') }}</td></tr>
    </table>
    <details class="order-more-info">
        <summary>More info order</summary>
        <table class="order-info">
            <tr><th>Tanggal Order</th><td>{{ $order->tanggal_order->format('d/m/Y') }}</td></tr>
            <tr><th>Tanggal Selesai</th><td>{{ $order->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td></tr>
            <tr><th>Status Order</th><td><span class="badge badge-{{ $order->status }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span></td></tr>
            <tr><th>Subtotal</th><td>Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td></tr>
            <tr><th>No. Invoice</th><td>{{ $order->invoice_number ?? '-' }}</td></tr>
            <tr><th>Status Pembayaran</th><td><span class="badge badge-payment-{{ $order->payment_status }}">{{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</span></td></tr>
            <tr><th>Metode Pembayaran</th><td>{{ $order->payment_method ?: '-' }}</td></tr>
            <tr><th>Metode Pengiriman</th><td>{{ $order->fulfillment_method ?: '-' }}</td></tr>
            <tr><th>Kurir</th><td>{{ $order->courier_name ?: '-' }}</td></tr>
            <tr><th>No. Resi</th><td>{{ $order->tracking_number ?: '-' }}</td></tr>
            <tr><th>Ongkos Kirim</th><td>Rp {{ number_format($order->ongkos_kirim, 0, ',', '.') }}</td></tr>
            <tr><th>Sudah Dibayar</th><td>Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</td></tr>
            <tr><th>Tanggal Jatuh Tempo</th><td>{{ $order->payment_due_date?->format('d/m/Y') ?? '-' }}</td></tr>
            <tr><th>Tanggal Pembayaran</th><td>{{ $order->payment_date?->format('d/m/Y') ?? '-' }}</td></tr>
        </table>
    </details>
    <div class="order-tools">
        @if ($order->status !== 'dibatalkan')
            <a class="btn btn-muted" href="{{ route('orders.invoice', $order) }}">Cetak / Download Invoice PDF</a>
        @endif
    </div>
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
    <section class="payment-form">
        <h2>Arsip File Desain</h2>
        @if ($order->design_file_path)
            <p class="design-file-name">{{ $order->design_file_name }}</p>
            <div class="order-tools">
                <a class="btn btn-muted" href="{{ asset('storage/'.$order->design_file_path) }}" target="_blank" rel="noopener">Lihat Desain</a>
                <a class="btn btn-muted" href="{{ route('orders.design.download', $order) }}">Unduh Desain</a>
            </div>
        @else
            <div class="design-empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v6h6M9 14h6M9 18h6"/>
                </svg>
                <span><strong>Belum ada file desain</strong><small>Unggah file referensi agar mudah ditemukan saat pengerjaan.</small></span>
            </div>
        @endif
        <form class="design-upload-form" action="{{ route('orders.design.update', $order) }}" method="POST" enctype="multipart/form-data">
            @csrf @method('PUT')
            <label class="design-upload-label" for="design_file">Pilih file desain</label>
            <div class="design-upload-picker">
                <input class="design-upload-input" type="file" name="design_file" id="design_file" accept=".jpg,.jpeg,.png,.webp,.pdf,.zip,.psd,.ai,.svg" required>
                <label class="btn btn-muted" for="design_file">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 16V4m0 0L8 8m4-4 4 4"/><path d="M5 14v5a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-5"/>
                    </svg>
                    Pilih File
                </label>
                <span class="design-upload-file-name" id="design-file-name" aria-live="polite">Belum ada file dipilih</span>
            </div>
            @error('design_file') <div class="error">{{ $message }}</div> @enderror
            <div class="design-upload-footer">
                <small class="design-upload-hint">JPG, PNG, WEBP, PDF, ZIP, PSD, AI, SVG · Maks. 20 MB. File baru menggantikan file sebelumnya.</small>
                <button class="btn design-upload-submit" type="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 16V4m0 0L8 8m4-4 4 4"/><path d="M5 14v5a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5"/>
                    </svg>
                    Simpan File Desain
                </button>
            </div>
        </form>
    </section>
    <section class="payment-form">
        <h2>Perbarui PIC</h2>
        <form action="{{ route('orders.pic', $order) }}" method="POST">
            @csrf @method('PUT')
            <label>PIC / Petugas
                <select name="user_id" required>
                    @foreach ($staffUsers as $staffUser)
                        <option value="{{ $staffUser->id }}" @selected(old('user_id', $order->user_id) == $staffUser->id)>{{ $staffUser->name }}</option>
                    @endforeach
                </select>
            </label>
            @error('user_id') <div class="error">{{ $message }}</div> @enderror
            <button class="btn" type="submit">Simpan PIC</button>
        </form>
    </section>
    <section class="payment-form">
        <h2>Pengiriman &amp; Distribusi</h2>
        <form action="{{ route('orders.shipping', $order) }}" method="POST">
            @csrf @method('PUT')
            <div class="form-grid">
                <label>Metode
                    <select name="fulfillment_method" id="fulfillment_method">
                        <option value="">-- Pilih Metode --</option>
                        @foreach (\App\Models\Order::FULFILLMENT_METHODS as $method)
                            <option value="{{ $method }}" @selected(old('fulfillment_method', $order->fulfillment_method) === $method)>{{ $method }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="shipping-field" data-shipping-field="courier" @if ($order->fulfillment_method === 'Pickup') hidden @endif>Kurir
                    <input type="text" name="courier_name" maxlength="100" value="{{ old('courier_name', $order->courier_name) }}">
                </label>
                <label class="shipping-field" data-shipping-field="tracking" @if (in_array($order->fulfillment_method, ['Pickup', 'COD'], true)) hidden @endif>No. Resi
                    <input type="text" name="tracking_number" maxlength="100" value="{{ old('tracking_number', $order->tracking_number) }}">
                </label>
            </div>
            @error('fulfillment_method') <div class="error">{{ $message }}</div> @enderror
            @error('courier_name') <div class="error">{{ $message }}</div> @enderror
            @error('tracking_number') <div class="error">{{ $message }}</div> @enderror
            <button class="btn" type="submit">Simpan Pengiriman</button>
        </form>
    </section>
    <section class="payment-form">
        <h2>Perbarui Pembayaran, Diskon &amp; Ongkir</h2>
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
                @if (auth()->user()->role === 'admin')
                    <label>Diskon (Rp)
                        <input type="number" name="discount_amount" min="0" value="{{ old('discount_amount', $order->discount_amount) }}">
                    </label>
                    <label>Catatan Diskon
                        <input type="text" name="discount_note" maxlength="255" value="{{ old('discount_note', $order->discount_note) }}">
                    </label>
                @endif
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
            @error('discount_amount') <div class="error">{{ $message }}</div> @enderror
            @error('discount_note') <div class="error">{{ $message }}</div> @enderror
            <button class="btn" type="submit">Simpan Pembayaran</button>
        </form>
    </section>
    <script>
        const fulfillmentMethod = document.getElementById('fulfillment_method');
        const courierField = document.querySelector('[data-shipping-field="courier"]');
        const trackingField = document.querySelector('[data-shipping-field="tracking"]');
        const updateShippingFields = () => {
            courierField.hidden = fulfillmentMethod.value === 'Pickup';
            trackingField.hidden = ['Pickup', 'COD'].includes(fulfillmentMethod.value);
        };
        fulfillmentMethod.addEventListener('change', updateShippingFields);
        updateShippingFields();
    </script>
    <script>
        const designFileInput = document.getElementById('design_file');
        const designFileName = document.getElementById('design-file-name');
        designFileInput.addEventListener('change', () => {
            designFileName.textContent = designFileInput.files.length
                ? designFileInput.files[0].name
                : 'Belum ada file dipilih';
        });
    </script>
@endsection
