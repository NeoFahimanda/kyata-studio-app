<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 18px; }
        body { margin: 0; padding: 10px; border: 1px solid #c8c8c8; color: #242424; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        .header { margin-bottom: 20px; }
        .header td { width: 50%; vertical-align: top; }
        .brand-logo { display: block; max-width: 170px; height: auto; margin-bottom: 6px; }
        .brand-fallback { color: #5875bc; font-size: 25px; font-weight: bold; }
        .brand-contact { margin-top: 6px; color: #777; font-size: 9px; }
        .meta { width: 100%; }
        .meta td { padding: 2px 0 2px 8px; }
        .meta td:first-child { color: #777; font-weight: bold; text-align: right; }
        .meta td:last-child { width: 125px; color: #222; text-align: right; white-space: nowrap; }
        .parties { margin: 16px 0 24px; }
        .parties td { width: 50%; padding: 0 8px 0 4px; vertical-align: top; }
        .party-label { display: block; margin-bottom: 5px; color: #5875bc; font-size: 11px; font-weight: bold; }
        .party-name { display: block; margin-bottom: 3px; font-size: 14px; font-weight: bold; }
        .party-details { color: #737373; font-size: 10px; }
        .items { border: 1px solid #d5d5d5; }
        .items th { padding: 7px 6px; background: #4b5f98; color: #fff; font-size: 10px; text-align: left; }
        .items td { height: 24px; padding: 4px 6px; border-bottom: 1px solid #dedede; vertical-align: middle; }
        .items .center { text-align: center; }
        .items .right { text-align: right; white-space: nowrap; }
        .totals-area { margin-top: 0; }
        .totals-area td { padding: 5px 8px; text-align: right; white-space: nowrap; }
        .totals-area .label { width: 18%; }
        .totals-area .amount { width: 18%; }
        .totals-area .blank { width: 54%; }
        .totals-area .discount-note { display: block; color: #777; font-size: 8px; white-space: normal; }
        .totals-area .grand td { background: #dfe3f7; color: #23365c; font-size: 13px; font-weight: bold; }
        .payment-method { color: #5875bc; font-size: 11px; font-weight: bold; text-align: left !important; }
        .payment-method span { padding-left: 35px; color: #23365c; }
        .note { margin-top: 42px; color: #777; font-size: 9px; font-style: italic; }
        .footer { margin-top: 15px; }
        .footer td { width: 50%; color: #777; vertical-align: bottom; }
        .thanks { font-size: 11px; font-style: italic; }
        .signature { text-align: right; white-space: nowrap; }
        .signature strong { display: inline-block; min-width: 115px; margin-left: 30px; color: #222; text-align: center; }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('images/kyata-logo.png');
        $logoMimeType = 'image/png';
        if (! file_exists($logoPath) || ! extension_loaded('gd')) {
            $logoPath = public_path('images/kyata-logo.jpg');
            $logoMimeType = 'image/jpeg';
        }
        $logoData = file_exists($logoPath)
            ? 'data:'.$logoMimeType.';base64,'.base64_encode(file_get_contents($logoPath))
            : null;
        $paymentLabel = ['lunas' => 'Paid', 'dp' => 'DP', 'belum_lunas' => 'Unpaid'][$order->payment_status] ?? 'Unpaid';
    @endphp
    <table class="header">
        <tr>
            <td>
                @if ($logoData)
                    <img class="brand-logo" src="{{ $logoData }}" alt="Kyata Art Studio">
                @else
                    <div class="brand-fallback">Kyata art studio</div>
                @endif
                <div class="brand-contact">Surabaya, Indonesia<br>@kyata.art &bull; 0851-7338-1147</div>
            </td>
            <td>
                <table class="meta">
                    <tr><td>Invoice Date:</td><td>{{ $order->invoice_generated_at?->format('d/m/Y') ?? now()->format('d/m/Y') }}</td></tr>
                    <tr><td>Invoice No:</td><td>{{ $order->invoice_number }}</td></tr>
                    <tr><td>Payment Due:</td><td>{{ $order->payment_due_date?->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr><td>Status:</td><td>{{ $paymentLabel }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="parties">
        <tr>
            <td>
                <span class="party-label">Bill To:</span>
                <span class="party-name">{{ $order->customer?->nama ?? '-' }}</span>
                <span class="party-details">
                    {{ $order->customer?->instansi_komunitas ?: '-' }}
                    @if ($order->customer?->nomor_telepon)
                        - {{ $order->customer->nomor_telepon }}
                    @endif
                </span>
            </td>
            <td>
                <span class="party-label">From:</span>
                <span class="party-name">Kyata Art Studio</span>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 40%;">Description</th>
                <th style="width: 23%;">Notes</th>
                <th class="center" style="width: 8%;">Qty</th>
                <th class="right" style="width: 14%;">Unit Price</th>
                <th class="right" style="width: 15%;">Total</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($order->orderItems as $item)
            <tr>
                <td>{{ $item->product?->nama_produk ?? '-' }}{{ $item->product?->varian ? ' - '.$item->product->varian : '' }}</td>
                <td>{{ $item->catatan_desain ?: '-' }}</td>
                <td class="center">{{ $item->jumlah }}</td>
                <td class="right">Rp {{ number_format($item->harga_deal, 0, ',', '.') }}</td>
                <td class="right">Rp {{ number_format($item->jumlah * $item->harga_deal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        @for ($blankRow = $order->orderItems->count(); $blankRow < 6; $blankRow++)
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>
        @endfor
        </tbody>
    </table>

    <table class="totals-area">
        <tr><td class="blank" colspan="3"></td><td class="label">Subtotal:</td><td class="amount">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td></tr>
        @if ($order->discount_amount > 0)
            <tr>
                <td class="blank" colspan="3"></td>
                <td class="label">Discount:
                    @if ($order->discount_note)<small class="discount-note">{{ $order->discount_note }}</small>@endif
                </td>
                <td class="amount">- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if ($order->ongkos_kirim > 0)
            <tr><td class="blank" colspan="3"></td><td class="label">Shipping:</td><td class="amount">Rp {{ number_format($order->ongkos_kirim, 0, ',', '.') }}</td></tr>
        @endif
        <tr><td class="blank" colspan="3"></td><td class="label">Paid:</td><td class="amount">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</td></tr>
        <tr><td class="blank" colspan="3"></td><td class="label">Balance Due:</td><td class="amount">Rp {{ number_format($order->balance_due, 0, ',', '.') }}</td></tr>
        <tr class="grand">
            <td class="payment-method" colspan="2">Payment Method: <span>{{ $order->payment_method ?: '-' }}</span></td>
            <td></td>
            <td class="label">Grand Total:</td>
            <td class="amount">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
        </tr>
    </table>

    <p class="note">Struk/dokumen ini berfungsi sebagai bukti pemesanan resmi dari Kyata Art Studio.</p>
    <table class="footer">
        <tr>
            <td class="thanks">Thank you for your order!</td>
            <td class="signature">Authorized Signature: <strong>Kyata.art</strong></td>
        </tr>
    </table>
</body>
</html>
