@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1>Dashboard</h1>
    <p>Ringkasan operasional Kyata Art Studio.</p>

    <div class="stats-grid">
        <div class="stat-card"><div class="value">{{ $stats['total_produk'] }}</div><div class="label">Total Produk</div></div>
        <div class="stat-card"><div class="value">{{ $stats['total_pelanggan'] }}</div><div class="label">Total Pelanggan</div></div>
        <div class="stat-card"><div class="value">{{ $stats['order_aktif'] }}</div><div class="label">Order Aktif</div></div>
        <div class="stat-card"><div class="value">Rp {{ number_format($stats['omzet_bulan_ini'], 0, ',', '.') }}</div><div class="label">Omzet Bulan Ini</div></div>
    </div>

    <section class="dashboard-section">
        <h2>Task Pengerjaan</h2>
        <div class="dashboard-panel task-list">
            @forelse ($tasks as $task)
                <div class="task-list-row">
                    <span class="task-marker" aria-hidden="true">!</span>
                    <div class="task-content">
                        <div class="task-heading">
                            <span class="task-badge task-badge-{{ $task['class'] }}">{{ $task['type'] }}</span>
                            <strong>{{ $task['title'] }}</strong>
                        </div>
                        <small class="task-meta">{{ $task['meta'] }}@isset($task['pic']) · PIC: {{ $task['pic'] }} @endisset</small>
                    </div>
                    <a class="btn btn-sm btn-muted" href="{{ $task['url'] }}">{{ $task['action'] }}</a>
                </div>
            @empty
                <p class="task-empty">Semua task beres! Tidak ada pengerjaan yang menunggu.</p>
            @endforelse
        </div>
    </section>

    @if ($adminFollowUps->isNotEmpty())
        <section class="dashboard-section">
            <h2>Perlu Administrasi (Order Selesai)</h2>
            <div class="dashboard-panel task-list">
                @foreach ($adminFollowUps as $task)
                    <div class="task-list-row">
                        <span class="task-marker" aria-hidden="true">!</span>
                        <div class="task-content">
                            <div class="task-heading">
                                <span class="task-badge task-badge-{{ $task['class'] }}">{{ $task['type'] }}</span>
                                <strong>{{ $task['title'] }}</strong>
                            </div>
                            <small class="task-meta">{{ $task['meta'] }}@isset($task['pic']) · PIC: {{ $task['pic'] }} @endisset</small>
                        </div>
                        <a class="btn btn-sm btn-muted" href="{{ $task['url'] }}">{{ $task['action'] }}</a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="dashboard-section">
        <h2>Pesanan Aktif</h2>
        <div class="dashboard-panel">
            <div class="dashboard-table-wrap desktop-table-wrap">
                <table>
                    <thead><tr><th>Kode Order</th><th>Pelanggan</th><th>Deadline</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($activeOrders as $order)
                        <tr>
                            <td>{{ $order->kode_order }}</td>
                            <td>{{ $order->customer?->nama ?? '-' }}</td>
                            <td>{{ $order->deadline_produksi->format('d/m/Y') }}</td>
                            <td><span class="badge badge-{{ $order->status }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span></td>
                            <td><a class="btn btn-sm btn-muted" href="{{ route('orders.show', $order) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Tidak ada pesanan aktif.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mobile-record-list">
                @forelse ($activeOrders as $order)
                    <details class="mobile-record">
                        <summary class="mobile-record-summary">
                            <span class="mobile-record-heading">
                                <strong class="mobile-record-title">{{ $order->kode_order }}</strong>
                                <small class="mobile-record-subtitle">{{ $order->customer?->nama ?? '-' }} · Deadline {{ $order->deadline_produksi->format('d/m/Y') }}</small>
                            </span>
                            <span class="mobile-record-summary-end">
                                <span class="badge badge-{{ $order->status }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span>
                                <span class="mobile-record-toggle" aria-hidden="true"></span>
                            </span>
                        </summary>
                        <div class="mobile-record-details">
                            <div class="mobile-record-info">
                                <div><span class="mobile-record-label">Pelanggan</span><span class="mobile-record-value">{{ $order->customer?->nama ?? '-' }}</span></div>
                                <div><span class="mobile-record-label">Deadline</span><span class="mobile-record-value">{{ $order->deadline_produksi->format('d/m/Y') }}</span></div>
                                <div><span class="mobile-record-label">Status</span><span class="mobile-record-value">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span></div>
                            </div>
                            <div class="mobile-record-actions">
                                <a class="btn btn-sm btn-muted" href="{{ route('orders.show', $order) }}">Detail Order</a>
                            </div>
                        </div>
                    </details>
                @empty
                    <p class="mobile-record-empty">Tidak ada pesanan aktif.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="dashboard-section">
        <h2>Grafik Omzet Bulanan</h2>
        <div class="dashboard-panel chart-panel">
            <canvas id="monthly-revenue-chart" aria-label="Grafik omzet bulanan" role="img"></canvas>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const formatRupiah = value => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value);

        new Chart(document.getElementById('monthly-revenue-chart'), {
            type: 'bar',
            data: {
                labels: @json($revenueLabels),
                datasets: [{
                    label: 'Omzet',
                    data: @json($revenueTotals),
                    backgroundColor: '#5875bc',
                    borderRadius: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: value => formatRupiah(value) },
                    },
                },
                plugins: {
                    tooltip: { callbacks: { label: context => formatRupiah(context.raw) } },
                },
            },
        });
    </script>
@endsection
