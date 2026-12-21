<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 18px; }
        body { margin: 0; padding: 10px; border: 1px solid #c8c8c8; color: #23365c; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        .header { margin-bottom: 20px; }
        .header td { width: 50%; vertical-align: top; }
        .brand-logo { display: block; max-width: 150px; height: auto; margin-bottom: 4px; }
        .brand-fallback { margin-bottom: 4px; color: #5875bc; font-size: 20px; font-weight: bold; }
        .brand-contact { color: #62718d; font-size: 8px; line-height: 1.5; }
        .report-heading { margin: 0 0 8px; font-size: 17px; text-align: right; }
        .report-meta { width: auto; margin-left: auto; }
        .report-meta td { padding: 2px 0 2px 10px; }
        .report-meta td:first-child { color: #62718d; text-align: right; }
        .report-meta td:last-child { min-width: 125px; color: #23365c; font-weight: bold; text-align: right; }
        .summary { margin: 8px 0 18px; }
        .summary td { width: 25%; padding: 9px 10px; border: 1px solid #d5deef; background: #e8effc; }
        .summary-label { display: block; color: #62718d; font-size: 8px; }
        .summary-value { display: block; margin-top: 4px; color: #23365c; font-size: 12px; font-weight: bold; }
        .orders { table-layout: fixed; }
        .orders th { padding: 7px 5px; background: #23365c; color: #fff; font-size: 8px; text-align: left; }
        .orders td { padding: 6px 5px; border: 1px solid #dfe5ef; vertical-align: top; overflow-wrap: break-word; }
        .orders .zebra { background: #f4f6fb; }
        .orders .number, .orders .date { white-space: nowrap; }
        .badge { display: inline-block; padding: 3px 6px; border-radius: 9px; font-size: 7px; font-weight: bold; white-space: nowrap; }
        .payment-lunas, .status-selesai { background: #d1fae5; color: #065f46; }
        .payment-dp, .status-menunggu_dp { background: #fef3c7; color: #92400e; }
        .payment-belum_lunas, .status-dibatalkan { background: #fee2e2; color: #991b1b; }
        .status-diproses { background: #dbeafe; color: #1e40af; }
        .status-siap_diambil { background: #ede9fe; color: #5b21b6; }
        .status-dikirim { background: #dbeafe; color: #1e40af; }
        .footer { margin-top: 18px; }
        .footer td { width: 50%; color: #62718d; vertical-align: bottom; }
        .footer .signature { text-align: right; white-space: nowrap; }
        .signature strong { display: inline-block; min-width: 100px; margin-left: 20px; color: #23365c; text-align: center; }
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
        $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $period = $month && $year ? $months[$month].' '.$year : '30 Hari Terakhir';
        $paymentLabels = ['belum_lunas' => 'Belum lunas', 'dp' => 'DP', 'lunas' => 'Lunas'];
        $statusLabels = [
            'menunggu_dp' => 'Menunggu DP',
            'diproses' => 'Diproses',
            'siap_diambil' => 'Siap diambil',
            'dikirim' => 'Dikirim',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];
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
                <h1 class="report-heading">LAPORAN PRODUKSI &amp; OMZET</h1>
                <table class="report-meta">
                    <tr><td>Periode:</td><td>{{ $period }}</td></tr>
                    <tr><td>Tanggal Cetak:</td><td>{{ now()->format('d/m/Y H:i') }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <td><span class="summary-label">Jumlah Order</span><span class="summary-value">{{ $summary['total_orders'] }}</span></td>
            <td><span class="summary-label">Total Omzet (Non-Batal)</span><span class="summary-value">Rp {{ number_format($summary['total_omzet'], 0, ',', '.') }}</span></td>
            <td><span class="summary-label">Total Lunas</span><span class="summary-value">Rp {{ number_format($summary['total_lunas'], 0, ',', '.') }}</span></td>
            <td><span class="summary-label">Total Piutang</span><span class="summary-value">Rp {{ number_format($summary['total_piutang'], 0, ',', '.') }}</span></td>
        </tr>
    </table>

    <table class="orders">
        <thead>
            <tr>
                <th style="width: 11%;">Kode</th>
                <th style="width: 13%;">Pelanggan</th>
                <th style="width: 9%;">Petugas</th>
                <th style="width: 23%;">Produk</th>
                <th style="width: 8%;">Order</th>
                <th style="width: 8%;">Deadline</th>
                <th style="width: 12%;">Total Tagihan</th>
                <th style="width: 8%;">Pembayaran</th>
                <th style="width: 8%;">Status Order</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($orders as $order)
            <tr class="{{ $loop->even ? 'zebra' : '' }}">
                <td>{{ $order->kode_order }}</td>
                <td>{{ $order->customer?->nama ?? '-' }}</td>
                <td>{{ $order->user?->name ?? '-' }}</td>
                <td>@forelse ($order->orderItems as $item){{ $item->product?->nama_produk ?? '-' }}{{ $item->product?->varian ? ' - '.$item->product->varian : '' }} × {{ $item->jumlah }}@if (!$loop->last), @endif @empty - @endforelse</td>
                <td class="date">{{ $order->tanggal_order->format('d/m/Y') }}</td>
                <td class="date">{{ $order->deadline_produksi->format('d/m/Y') }}</td>
                <td class="number">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                <td><span class="badge payment-{{ $order->payment_status }}">{{ $paymentLabels[$order->payment_status] ?? $order->payment_status }}</span></td>
                <td><span class="badge status-{{ $order->status }}">{{ $statusLabels[$order->status] ?? $order->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="9">Belum ada order pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>

    <table class="footer">
        <tr>
            <td>Dokumen laporan internal resmi Kyata Art Studio.</td>
            <td class="signature">Authorized Signature: <strong>Kyata.art</strong></td>
        </tr>
    </table>
</body>
</html>
