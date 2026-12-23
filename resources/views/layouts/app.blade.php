<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#23365c">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="vapid-public-key" content="{{ config('webpush.vapid.public_key') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/images/icons/apple-touch-icon.png">
    <title>@yield('title', 'Kyata Art Studio')</title>
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; background: #f3f5fa; color: #24334e; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; line-height: 1.5; }
        .app-shell { display: flex; min-height: 100vh; }
        .sidebar { position: sticky; top: 0; display: flex; flex: 0 0 248px; flex-direction: column; width: 248px; height: 100vh; padding: 28px 18px 20px; background: #23365c; color: #fff; }
        .sidebar-brand { display: block; margin: 0 8px 38px; }
        .sidebar-brand img { display: block; width: 190px; height: auto; }
        .sidebar-heading { margin: 0 12px 12px; color: #b2c0dc; font-size: 10px; font-weight: 700; letter-spacing: .16em; }
        .sidebar-nav { display: grid; gap: 5px; }
        .sidebar-nav a, .sidebar-nav summary, .sidebar-profile { display: flex; align-items: center; gap: 12px; min-height: 44px; padding: 0 12px; border-radius: 11px; color: #cbd4e4; font-size: 14px; text-decoration: none; transition: background .2s, color .2s; }
        .sidebar-nav a:hover, .sidebar-nav summary:hover, .sidebar-profile:hover { background: rgba(255,255,255,.08); color: #fff; }
        .sidebar-nav a.active, .sidebar-profile.active { background: #354c78; color: #fff; font-weight: 600; }
        .sidebar-stock { min-width: 0; }
        .sidebar-stock summary { cursor: pointer; list-style: none; }
        .sidebar-stock summary::-webkit-details-marker { display: none; }
        .sidebar-stock[open] > summary { background: #354c78; color: #fff; font-weight: 600; }
        .sidebar-chevron { display: grid; width: 18px; height: 18px; margin-left: auto; place-items: center; transition: transform .2s; }
        .sidebar-chevron svg { display: block; width: 16px; height: 16px; }
        .sidebar-stock[open] .sidebar-chevron { transform: rotate(180deg); }
        .sidebar-subnav { display: grid; gap: 4px; padding: 5px 0 2px 18px; }
        .sidebar-nav .sidebar-subnav a { min-height: 38px; padding-left: 14px; font-size: 13px; }
        .sidebar-placeholder { display: grid; gap: 2px; padding: 7px 12px 7px 14px; border-radius: 9px; color: #cbd4e4; font-size: 13px; }
        .sidebar-placeholder small { color: #b2c0dc; font-size: 10px; line-height: 1.4; }
        .nav-icon { display: block; flex: 0 0 20px; width: 20px; height: 20px; }
        .sidebar-account { display: grid; gap: 8px; margin-top: auto; padding-top: 20px; border-top: 1px solid rgba(255,255,255,.13); }
        .account-name { padding: 0 12px 8px; color: #e4e9f4; font-size: 13px; }
        .account-role { display: block; color: #b2c0dc; font-size: 11px; }
        .sidebar-logout { width: 100%; min-height: 42px; padding: 0 12px; border: 1px solid rgba(255,255,255,.2); border-radius: 10px; background: #23365c; color: #fff; cursor: pointer; text-align: left; }
        .sidebar-logout:hover { background: #354c78; color: #fff; }
        .mobile-bottom-nav { display: none; }
        .desktop-table-wrap { min-width: 0; }
        .mobile-record-list { display: none; }
        .app-content { display: flex; flex: 1; min-width: 0; flex-direction: column; }
        main { width: min(1120px, 100%); flex: 1; margin: 0 auto; padding: 42px 48px; }
        h1 { margin: 0 0 8px; color: #24334e; font-size: clamp(26px, 3vw, 34px); line-height: 1.2; letter-spacing: -.035em; }
        h2, h3 { color: #24334e; }
        p { color: #74829a; }
        table { width: 100%; margin-top: 18px; overflow: hidden; border: 1px solid #e0e6f0; border-radius: 12px; border-spacing: 0; background: #fff; }
        th, td { padding: 12px 14px; border-bottom: 1px solid #e7ebf3; text-align: left; }
        th { background: #f7f8fb; color: #596986; font-size: 12px; font-weight: 700; }
        tr:last-child td { border-bottom: 0; }
        .order-info th { width: 160px; background: #f7f8fb; }
        .badge-payment-lunas { background: #d1fae5; color: #065f46; }
        .badge-payment-dp { background: #fef3c7; color: #92400e; }
        .badge-payment-belum_lunas { background: #fee2e2; color: #991b1b; }
        .alert-success { margin-bottom: 18px; padding: 12px 16px; border: 1px solid #c9e6d5; border-radius: 12px; background: #eaf7ef; color: #286547; }
        .alert-warning { margin-bottom: 18px; padding: 12px 16px; border: 1px solid #f1dfb6; border-radius: 12px; background: #fff8e8; color: #805d1d; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; margin-top: 26px; }
        .stat-card { min-width: 0; padding: 22px; border: 1px solid #e0e6f0; border-radius: 16px; background: #fff; box-shadow: 0 5px 16px rgba(30, 48, 82, .045); }
        .stat-card .value { color: #5875bc; font-size: clamp(24px, 3vw, 32px); font-weight: 750; letter-spacing: -.04em; }
        .stat-card .label { margin-top: 5px; color: #74829a; font-size: 13px; }
        .dashboard-section { margin-top: 32px; }
        .dashboard-section h2 { margin: 0 0 14px; font-size: 20px; }
        .dashboard-panel { min-width: 0; padding: 18px; border: 1px solid #e0e6f0; border-radius: 16px; background: #fff; }
        .push-settings { margin-top: 24px; }
        .push-settings h2 { margin: 0 0 6px; font-size: 18px; }
        .push-settings p { margin: 0 0 14px; font-size: 13px; }
        .push-controls { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; }
        .push-status { color: #596986; font-size: 13px; }
        .dashboard-panel h3 { margin: 0 0 12px; font-size: 15px; }
        .task-list { padding: 4px 18px; }
        .task-list-row { display: grid; grid-template-columns: 24px minmax(0, 1fr) auto; align-items: center; gap: 12px; padding: 14px 0; border-bottom: 1px solid #e7ebf3; }
        .task-list-row:last-child { border-bottom: 0; }
        .task-marker { display: grid; width: 20px; height: 20px; place-items: center; border: 2px solid #d6a632; border-radius: 50%; color: #966b0c; font-size: 12px; font-weight: 700; }
        .task-content { min-width: 0; }
        .task-heading { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
        .task-heading strong { color: #24334e; font-size: 13px; overflow-wrap: anywhere; }
        .task-badge { flex: 0 0 auto; padding: 3px 9px; border-radius: 9999px; background: #fef3c7; color: #92400e; font-size: 11px; font-weight: 700; }
        .task-badge-invoice { background: #e8effc; color: #35517f; }
        .task-badge-payment { background: #fee2e2; color: #991b1b; }
        .task-badge-overdue { background: #fee2e2; color: #991b1b; }
        .task-badge-ready { background: #d1fae5; color: #065f46; }
        .task-badge-restock { background: #fee2e2; color: #991b1b; }
        .task-meta { display: block; margin-top: 3px; color: #74829a; font-size: 12px; }
        .task-empty { margin: 0; padding: 14px 0; color: #465876; font-size: 13px; }
        .dashboard-panel > p { margin: 0; font-size: 13px; }
        .dashboard-table-wrap { overflow-x: auto; padding: 0 14px 14px; }
        .dashboard-table-wrap table { min-width: 620px; }
        .dashboard-table-wrap td { white-space: nowrap; }
        .material-filter { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 10px; margin: 22px 0 14px; }
        .material-filter label { margin: 0; }
        .material-filter-select { position: relative; min-width: 0; }
        .material-filter-select select { min-height: 44px; margin: 0; padding: 10px 46px 10px 14px; appearance: none; }
        .material-filter-select svg { position: absolute; top: 50%; right: 14px; width: 16px; height: 16px; color: #5875bc; pointer-events: none; transform: translateY(-50%); }
        .material-table-wrap { overflow-x: auto; border: 1px solid #e0e6f0; border-radius: 14px; background: #fff; }
        .material-table { min-width: 760px; margin: 0; border: 0; border-radius: 0; }
        .material-table th, .material-table td { padding: 13px 14px; vertical-align: middle; }
        .material-table tbody tr:nth-child(even) { background: #fafbfe; }
        .material-table tbody tr:hover { background: #f3f6fc; }
        .material-table td:first-child { min-width: 190px; white-space: normal; }
        .material-subtitle { display: block; margin-top: 2px; color: #74829a; font-size: 11px; }
        .material-actions { display: flex; align-items: center; gap: 6px; white-space: nowrap; }
        .material-actions form { display: inline-flex; margin: 0; }
        .material-actions .btn { padding-right: 9px; padding-left: 9px; }
        .chart-panel { height: 320px; }
        .order-tabs { display: flex; gap: 8px; margin: 22px 0 12px; }
        .order-tabs a { display: inline-flex; align-items: center; gap: 8px; padding: 8px 13px; border: 1px solid #dce5f4; border-radius: 10px; background: #fff; color: #465876; font-size: 13px; text-decoration: none; }
        .order-tabs a.active { border-color: #5875bc; background: #edf1f8; color: #23365c; font-weight: 700; }
        .tab-count { min-width: 22px; padding: 1px 6px; border-radius: 9999px; background: #e6ebf5; text-align: center; }
        .checkbox-list { display: grid; gap: 12px; margin-top: 14px; }
        .product-order-row { padding: 18px; border: 1px solid #e0e6f0; border-radius: 14px; background: #fff; transition: border-color .2s, background .2s, box-shadow .2s; }
        .product-order-row.is-selected { border-color: #5875bc; background: #f7f9ff; box-shadow: 0 0 0 3px rgba(88,117,188,.1); }
        .product-order-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
        .product-order-select { display: flex; align-items: flex-start; gap: 12px; margin: 0; color: #24334e; cursor: pointer; }
        .product-order-select input { flex: 0 0 18px; width: 18px; height: 18px; margin: 2px 0 0; padding: 0; border: 0; accent-color: #5875bc; cursor: pointer; }
        .product-order-select strong { display: block; font-size: 14px; }
        .product-variant { display: block; margin-top: 3px; color: #74829a; font-size: 12px; font-weight: 400; }
        .product-stock { color: #596986; font-size: 12px; white-space: nowrap; }
        .product-order-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 14px; margin-top: 14px; padding-left: 30px; }
        .product-field { margin: 0; color: #465876; font-size: 12px; }
        .product-field input:disabled { background: #f3f5fa; color: #8792a6; cursor: not-allowed; }
        .unit-price-hint { display: block; min-height: 18px; margin: 8px 0 0 30px; color: #5875bc; font-size: 12px; }
        .order-total-preview { display: grid; gap: 8px; max-width: 440px; margin: 20px 0; padding: 16px; border: 1px solid #dce5f4; border-radius: 12px; background: #fff; }
        .order-total-preview div { display: flex; justify-content: space-between; gap: 16px; color: #596986; }
        .order-total-preview div:last-child { padding-top: 8px; border-top: 1px solid #e7ebf3; color: #23365c; }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 9999px; font-size: 13px; font-weight: bold; }
        .badge-selesai { background: #d1fae5; color: #065f46; }
        .badge-menunggu_dp { background: #fef3c7; color: #92400e; }
        .badge-diproses { background: #dbeafe; color: #1e40af; }
        .badge-siap_diambil { background: #ede9fe; color: #5b21b6; }
        .badge-dikirim { background: #dbeafe; color: #1e40af; }
        .badge-dibatalkan { background: #fee2e2; color: #991b1b; }
        nav.pagination { margin-top: 16px; padding: 0; display: flex; gap: 12px; align-items: center; justify-content: flex-start; flex-wrap: wrap; }
        .pagination a { color: #2563eb; text-decoration: none; }
        .pagination a:hover { text-decoration: underline; }
        .pagination .pagination-current { font-weight: bold; color: #1e3a8a; }
        .pagination .pagination-disabled { color: #9ca3af; }
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 10px 16px; border: 1px solid transparent; border-radius: 10px; background: #5875bc; color: #fff; font: inherit; font-size: 13px; font-weight: 650; line-height: 1.4; text-decoration: none; cursor: pointer; transition: background .2s, border-color .2s, color .2s, transform .2s; }
        .btn:hover { background: #4764a7; color: #fff; transform: translateY(-1px); }
        .btn-sm { min-height: 32px; padding: 6px 10px; border-radius: 8px; font-size: 12px; }
        .btn-muted { border-color: #dce5f4; background: #edf2fb; color: #35517f; }
        .btn-muted:hover { border-color: #c8d6ed; background: #e1eaf8; color: #29436d; }
        .btn-danger { border-color: #f1d1d4; background: #fff1f1; color: #a33b43; }
        .btn-danger:hover { border-color: #e8b8bd; background: #ffe4e5; color: #8e2933; }
        .btn-status-diproses { border-color: #bfdbfe; background: #dbeafe; color: #1e40af; }
        .btn-status-siap_diambil { border-color: #ddd6fe; background: #ede9fe; color: #5b21b6; }
        .btn-status-dikirim { border-color: #bfdbfe; background: #dbeafe; color: #1e40af; }
        .btn-status-selesai { border-color: #a7f3d0; background: #d1fae5; color: #065f46; }
        .btn-status-dibatalkan { border-color: #fecaca; background: #fee2e2; color: #991b1b; }
        .btn-status-diproses:hover, .btn-status-dikirim:hover { border-color: #93c5fd; background: #bfdbfe; color: #1e3a8a; }
        .btn-status-siap_diambil:hover { border-color: #c4b5fd; background: #ddd6fe; color: #4c1d95; }
        .btn-status-selesai:hover { border-color: #6ee7b7; background: #a7f3d0; color: #064e3b; }
        .btn-status-dibatalkan:hover { border-color: #fca5a5; background: #fecaca; color: #7f1d1d; }
        .table-actions { display: flex; align-items: center; gap: 8px; white-space: nowrap; }
        .order-tools { display: flex; flex-wrap: wrap; gap: 10px; margin: 16px 0 26px; }
        .order-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 14px; }
        .order-header h1 { margin: 0; }
        .order-status-panel { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin: 18px 0; padding: 16px 18px; border: 1px solid #dce5f4; border-radius: 14px; background: #fff; }
        .order-status-heading { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; }
        .order-status-heading h2 { margin: 0; font-size: 17px; }
        .order-status-actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .order-status-actions form.inline { display: inline-flex; }
        .order-summary { margin-top: 0; }
        .order-more-info { margin-top: 10px; overflow: hidden; border: 1px solid #e0e6f0; border-radius: 12px; background: #fff; }
        .order-more-info summary { padding: 11px 14px; color: #35517f; font-size: 13px; font-weight: 700; cursor: pointer; }
        .order-more-info[open] summary { border-bottom: 1px solid #e7ebf3; }
        .order-more-info table { margin: 0; border: 0; border-radius: 0; }
        .payment-form { margin: 20px 0; padding: 20px; border: 1px solid #e0e6f0; border-radius: 16px; background: #fff; }
        .payment-form h2 { margin: 0 0 12px; font-size: 20px; }
        .payment-form > form > .btn { margin-top: 10px; }
        .design-empty-state { display: flex; align-items: center; gap: 12px; margin: 14px 0; padding: 14px 16px; border: 1px solid #e0e6f0; border-radius: 12px; background: #f8faff; }
        .design-empty-state > svg { flex: 0 0 24px; width: 24px; height: 24px; color: #5875bc; }
        .design-empty-state strong, .design-empty-state small { display: block; }
        .design-empty-state strong { color: #23365c; font-size: 13px; }
        .design-empty-state small { margin-top: 2px; color: #74829a; font-size: 12px; }
        .design-upload-form { margin-top: 16px; padding: 16px; border: 1px solid #e0e6f0; border-radius: 12px; background: #fbfcff; }
        .design-upload-label { margin: 0 0 8px; }
        .design-upload-picker { position: relative; display: flex; align-items: center; gap: 12px; min-height: 58px; padding: 8px 10px; border: 1px dashed #cbd6e8; border-radius: 11px; background: #fff; }
        .design-upload-input { position: absolute; width: 1px; height: 1px; margin: -1px; padding: 0; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        .design-upload-input:focus-visible + label { outline: 3px solid rgba(88,117,188,.25); outline-offset: 2px; }
        .design-upload-picker label.btn { flex: 0 0 auto; gap: 8px; margin: 0; cursor: pointer; }
        .design-upload-picker label svg, .design-upload-submit svg { width: 16px; height: 16px; }
        .design-upload-file-name { min-width: 0; color: #74829a; font-size: 13px; overflow-wrap: anywhere; }
        .design-upload-footer { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-top: 12px; }
        .design-upload-hint { color: #74829a; font-size: 12px; line-height: 1.5; }
        .design-upload-submit { flex: 0 0 auto; gap: 8px; margin: 0 !important; }
        form:not(.inline) > button.btn[type="submit"] { margin-top: 14px; }
        .shipping-field[hidden] { display: none !important; }
        .customer-search { margin-bottom: 20px; }
        .customer-search-actions { margin-top: 8px; }
        .confirm-dialog { width: min(440px, calc(100% - 32px)); max-width: calc(100% - 32px); margin: auto; padding: 0; overflow: visible; border: 1px solid #e0e6f0; border-radius: 20px; background: #fff; color: #24334e; box-shadow: 0 24px 70px rgba(20, 34, 59, .25); }
        .confirm-dialog::backdrop { background: rgba(18, 30, 52, .58); backdrop-filter: blur(3px); }
        .confirm-dialog[open] { animation: confirm-dialog-in .18s ease-out; }
        @keyframes confirm-dialog-in { from { opacity: 0; transform: translateY(8px) scale(.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
        .confirm-dialog-content { padding: 28px; text-align: center; }
        .confirm-dialog-icon { display: grid; width: 52px; height: 52px; margin: 0 auto 14px; place-items: center; border: 1px solid #dce5f4; border-radius: 16px; background: #edf2fb; color: #35517f; font-size: 24px; font-weight: 800; }
        .confirm-dialog.is-danger .confirm-dialog-icon { border-color: #f1d1d4; background: #fff1f1; color: #a33b43; }
        .confirm-dialog.is-warning .confirm-dialog-icon { border-color: #f1dfb6; background: #fff8e8; color: #805d1d; }
        .confirm-dialog-eyebrow { margin: 0 0 5px; color: #5875bc; font-size: 10px; font-weight: 800; letter-spacing: .14em; }
        .confirm-dialog h2 { margin: 0; color: #23365c; font-size: 21px; }
        .confirm-dialog-message { margin: 9px 0 0; color: #66758e; font-size: 14px; }
        .confirm-dialog-actions { display: flex; justify-content: center; gap: 10px; margin-top: 24px; }
        .confirm-dialog-actions .btn { min-width: 120px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 8px 14px; margin-bottom: 16px; }
        .report-filters { display: flex; align-items: end; flex-wrap: wrap; gap: 10px; margin: 20px 0; }
        .report-filters label { flex: 1 1 150px; margin: 0; }
        .report-filters .btn { min-height: 42px; }
        .report-summary { display: flex; flex-wrap: wrap; gap: 14px; margin: 16px 0; }
        .report-summary > div { display: grid; gap: 3px; min-width: 180px; padding: 14px 18px; border: 1px solid #e0e6f0; border-radius: 12px; background: #fff; }
        .report-summary strong { color: #74829a; font-size: 12px; }
        .report-summary span { color: #23365c; font-size: 18px; font-weight: 700; }
        form.inline { display: inline; }
        footer { padding: 18px 48px; border-top: 1px solid #e0e6f0; color: #8792a6; font-size: 12px; text-align: center; }
        label { display: block; margin-top: 14px; color: #465876; font-size: 13px; font-weight: 600; }
        input, select, textarea { width: 100%; margin-top: 6px; padding: 10px 12px; border: 1px solid #dce3f0; border-radius: 9px; background: #fff; color: #24334e; font: inherit; }
        input:focus, select:focus, textarea:focus { outline: 3px solid rgba(88,117,188,.18); border-color: #5875bc; }
        .error { margin-top: 5px; color: #b42318; font-size: 13px; }
        @media (max-width: 768px) {
            .app-shell { display: block; }
            .sidebar { position: relative; display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 12px; width: 100%; height: auto; padding: 12px 16px; }
            .sidebar-brand { margin: 0; }
            .sidebar-brand img { width: 140px; }
            .sidebar-heading, .sidebar-nav, .account-name { display: none; }
            .sidebar-account { display: flex; align-items: center; gap: 8px; margin: 0; padding: 0; border: 0; }
            .sidebar-profile { min-height: 38px; padding: 0 10px; }
            .sidebar-account form { margin: 0; }
            .sidebar-logout { width: auto; min-height: 38px; }
            .mobile-bottom-nav { position: fixed; z-index: 1000; right: 0; bottom: 0; left: 0; display: flex; align-items: stretch; gap: 4px; padding: 7px 8px calc(7px + env(safe-area-inset-bottom, 0px)); border-top: 1px solid #dce3f0; background: rgba(255,255,255,.97); box-shadow: 0 -6px 24px rgba(30,48,82,.09); backdrop-filter: blur(12px); }
            .mobile-bottom-nav > .mobile-nav-link, .mobile-stock-trigger { display: flex; flex: 1 1 0; min-width: 0; min-height: 54px; flex-direction: column; align-items: center; justify-content: center; gap: 3px; padding: 4px 2px; border: 0; border-radius: 10px; background: transparent; color: #66758e; font: inherit; font-size: 10px; font-weight: 650; line-height: 1.15; text-decoration: none; cursor: pointer; }
            .mobile-bottom-nav > .mobile-nav-link.active, .mobile-stock-trigger.active { background: #edf1f8; color: #23365c; }
            .mobile-bottom-nav > .mobile-nav-link:focus-visible, .mobile-stock-trigger:focus-visible { outline: 3px solid rgba(88,117,188,.35); outline-offset: 1px; }
            .mobile-bottom-nav .nav-icon { flex: 0 0 20px; width: 20px; height: 20px; }
            .mobile-stock-item { position: relative; display: flex; flex: 1 1 0; min-width: 0; }
            .mobile-stock-menu { position: absolute; z-index: 1001; bottom: calc(100% + 10px); left: 50%; display: grid; width: min(320px, calc(100vw - 24px)); gap: 5px; padding: 10px; border: 1px solid #dce5f4; border-radius: 16px; background: #fff; box-shadow: 0 16px 38px rgba(24,42,72,.2); opacity: 0; pointer-events: none; transform: translate(-50%, 10px); transition: opacity .18s ease, transform .18s ease, visibility .18s; visibility: hidden; }
            .mobile-stock-menu.is-open { opacity: 1; pointer-events: auto; transform: translate(-50%, 0); visibility: visible; }
            .mobile-stock-menu-title { margin: 3px 8px 5px; color: #74829a; font-size: 11px; font-weight: 750; letter-spacing: .08em; text-transform: uppercase; }
            .mobile-stock-option { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 56px; padding: 9px 12px; border-radius: 11px; color: #23365c; font-size: 14px; font-weight: 700; text-decoration: none; }
            .mobile-stock-option:hover, .mobile-stock-option.active { background: #edf1f8; }
            .mobile-stock-option > span:last-child { color: #5875bc; font-size: 18px; }
            .mobile-stock-option small { display: block; margin-top: 2px; color: #74829a; font-size: 11px; font-weight: 400; }
            main { padding: 30px 22px calc(96px + env(safe-area-inset-bottom, 0px)); }
            footer { padding: 16px 22px; }
            .table-actions .btn, .material-actions .btn { min-height: 40px; }
            .desktop-table-wrap { display: none !important; }
            .mobile-record-list { display: grid; gap: 10px; }
            .mobile-record { overflow: hidden; border: 1px solid #dfe6f1; border-radius: 14px; background: #fff; box-shadow: 0 3px 10px rgba(30,48,82,.035); }
            .mobile-record-summary { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 72px; padding: 13px 14px; list-style: none; cursor: pointer; }
            .mobile-record-summary::-webkit-details-marker { display: none; }
            .mobile-record-summary::marker { content: ''; }
            .mobile-record-summary:focus-visible { outline: 3px solid rgba(88,117,188,.3); outline-offset: -3px; }
            .mobile-record-heading { min-width: 0; }
            .mobile-record-title { display: block; color: #23365c; font-size: 14px; font-weight: 750; line-height: 1.35; overflow-wrap: anywhere; }
            .mobile-record-subtitle { display: block; margin-top: 4px; color: #71809a; font-size: 11px; line-height: 1.4; overflow-wrap: anywhere; }
            .mobile-record-summary-end { display: flex; flex: 0 0 auto; align-items: center; gap: 7px; }
            .mobile-record-summary-end .badge { font-size: 10px; }
            .mobile-record-toggle { display: grid; width: 28px; height: 28px; place-items: center; border: 1px solid #dce5f4; border-radius: 9px; background: #f5f7fc; color: #35517f; font-size: 19px; font-weight: 500; line-height: 1; }
            .mobile-record-toggle::before { content: '+'; }
            .mobile-record[open] .mobile-record-toggle::before { content: '−'; }
            .mobile-record-details { padding: 0 14px 14px; border-top: 1px solid #e8edf5; }
            .mobile-record-info { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 10px; padding: 13px 0; }
            .mobile-record-info > div { min-width: 0; }
            .mobile-record-info .mobile-record-full { grid-column: 1 / -1; }
            .mobile-record-label { display: block; color: #7b879b; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
            .mobile-record-value { display: block; margin-top: 3px; color: #34445f; font-size: 12px; font-weight: 600; line-height: 1.4; overflow-wrap: anywhere; }
            .mobile-record-actions { display: flex; flex-wrap: wrap; gap: 8px; padding-top: 12px; border-top: 1px solid #e8edf5; }
            .mobile-record-actions .btn { min-height: 42px; }
            .mobile-record-actions form { margin: 0; }
            .mobile-record-empty { margin: 0; padding: 16px; border: 1px solid #dfe6f1; border-radius: 14px; background: #fff; color: #74829a; font-size: 13px; }
            .product-order-heading { flex-direction: column; gap: 8px; }
            .product-order-fields { grid-template-columns: 1fr; gap: 10px; padding-left: 30px; }
            .chart-panel { height: 260px; }
            .design-upload-footer { align-items: stretch; flex-direction: column; }
            .design-upload-submit { width: 100%; }
            .task-list-row { grid-template-columns: 24px minmax(0, 1fr); }
            .task-list-row .btn { grid-column: 2; justify-self: start; }
            .confirm-dialog-content { padding: 24px 20px; }
            .confirm-dialog-actions { justify-content: stretch; }
            .confirm-dialog-actions .btn { min-width: 0; flex: 1; }
        }
    </style>
</head>
<body>
    <div class="app-shell">
        @include('partials.navbar')
        <div class="app-content">
            <main>
                @include('partials.alert')
                @yield('content')
            </main>
            <footer>
                &copy; {{ date('Y') }} Kyata Art Studio &mdash; Custom Merch
            </footer>
        </div>
    </div>
    <dialog class="confirm-dialog" id="confirm-dialog" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-message">
        <div class="confirm-dialog-content">
            <div class="confirm-dialog-icon" aria-hidden="true">!</div>
            <p class="confirm-dialog-eyebrow">KYATA ART STUDIO</p>
            <h2 id="confirm-dialog-title">Konfirmasi</h2>
            <p class="confirm-dialog-message" id="confirm-dialog-message"></p>
            <div class="confirm-dialog-actions">
                <button class="btn btn-muted" id="confirm-dialog-cancel" type="button">Batal</button>
                <button class="btn" id="confirm-dialog-accept" type="button">Ya, lanjutkan</button>
            </div>
        </div>
    </dialog>
    <script>
        (() => {
            const dialog = document.getElementById('confirm-dialog');
            const title = document.getElementById('confirm-dialog-title');
            const message = document.getElementById('confirm-dialog-message');
            const cancelButton = document.getElementById('confirm-dialog-cancel');
            const acceptButton = document.getElementById('confirm-dialog-accept');
            let pendingForm = null;

            document.addEventListener('submit', (event) => {
                const form = event.target.closest('form[data-confirm-message]');
                if (!form) return;

                if (form.dataset.confirmBlockMessage) {
                    event.preventDefault();
                    pendingForm = null;
                    title.textContent = form.dataset.confirmBlockTitle || 'Tidak dapat dilanjutkan';
                    message.textContent = form.dataset.confirmBlockMessage;
                    acceptButton.textContent = 'Mengerti';
                    acceptButton.classList.remove('btn-danger');
                    cancelButton.hidden = true;
                    dialog.classList.remove('is-danger');
                    dialog.classList.add('is-warning');
                    dialog.showModal();
                    return;
                }

                if (form.dataset.confirmed === 'true') {
                    delete form.dataset.confirmed;
                    return;
                }

                event.preventDefault();
                pendingForm = form;
                title.textContent = form.dataset.confirmTitle || 'Konfirmasi';
                message.textContent = form.dataset.confirmMessage;
                acceptButton.textContent = form.dataset.confirmAction || 'Ya, lanjutkan';
                const isDanger = form.dataset.confirmVariant === 'danger';
                cancelButton.hidden = false;
                dialog.classList.toggle('is-danger', isDanger);
                dialog.classList.remove('is-warning');
                acceptButton.classList.toggle('btn-danger', isDanger);
                dialog.showModal();
            });

            cancelButton.addEventListener('click', () => dialog.close());
            acceptButton.addEventListener('click', () => {
                const form = pendingForm;
                if (!form) {
                    dialog.close();
                    return;
                }
                pendingForm = null;
                dialog.close();
                form.dataset.confirmed = 'true';
                form.requestSubmit();
                delete form.dataset.confirmed;
            });
            dialog.addEventListener('close', () => {
                pendingForm = null;
            });
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
        })();
    </script>
    <script>
        (() => {
            const trigger = document.getElementById('mobile-stock-trigger');
            const menu = document.getElementById('mobile-stock-menu');
            if (!trigger || !menu) return;

            const setMenuOpen = (isOpen) => {
                trigger.setAttribute('aria-expanded', String(isOpen));
                menu.setAttribute('aria-hidden', String(!isOpen));
                menu.classList.toggle('is-open', isOpen);
            };

            trigger.addEventListener('click', () => {
                setMenuOpen(trigger.getAttribute('aria-expanded') !== 'true');
            });
            document.addEventListener('click', (event) => {
                if (!menu.contains(event.target) && !trigger.contains(event.target)) setMenuOpen(false);
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true') {
                    setMenuOpen(false);
                    trigger.focus();
                }
            });
        })();
    </script>
    <script>
        if ('serviceWorker' in navigator && (window.isSecureContext || ['localhost', '127.0.0.1'].includes(window.location.hostname))) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .catch((error) => console.error('Kyata service worker registration failed:', error));
            });
        }
    </script>
</body>
</html>