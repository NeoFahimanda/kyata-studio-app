<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Kyata Art Studio')</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: sans-serif; margin: 0; color: #1f2937; }
        body > nav { background: #1e3a8a; padding: 14px 40px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; }
        body > nav .brand { color: #fff; font-weight: bold; font-size: 18px; }
        body > nav ul { list-style: none; display: flex; gap: 20px; margin: 0; padding: 0; }
        body > nav ul li a { color: #cbd5e1; text-decoration: none; padding: 6px 4px; }
        body > nav ul li a.active { color: #fff; font-weight: bold; border-bottom: 2px solid #fff; }
        body > nav .navbar-user { display: flex; align-items: center; gap: 12px; color: #cbd5e1; font-size: 14px; }
        body > nav .navbar-user a { color: #cbd5e1; text-decoration: none; }
        body > nav .navbar-user a.active { color: #fff; font-weight: bold; }
        body > nav .btn-logout { background: none; border: 1px solid #cbd5e1; color: #cbd5e1; padding: 4px 10px; border-radius: 4px; cursor: pointer; font-size: 14px; }
        body > nav .btn-logout:hover { background: #1e40af; color: #fff; }
        main { max-width: 900px; margin: 0 auto; padding: 30px 40px; }
        table { border-collapse: collapse; width: 100%; margin-top: 16px; }
        th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: left; }
        .order-info th { width: 160px; background: #f3f4f6; }
        .alert-success { background: #d1fae5; color: #065f46; padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; }
        .alert-warning { background: #fef3c7; color: #92400e; padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; }
        .stats-grid { display: flex; gap: 20px; flex-wrap: wrap; margin-top: 20px; }
        .stat-card { flex: 1; min-width: 160px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; text-align: center; }
        .stat-card .value { font-size: 32px; font-weight: bold; color: #1e3a8a; }
        .stat-card .label { margin-top: 6px; color: #6b7280; font-size: 14px; }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 9999px; font-size: 13px; font-weight: bold; }
        .badge-selesai { background: #d1fae5; color: #065f46; }
        .badge-menunggu_dp { background: #fef3c7; color: #92400e; }
        .badge-diproses { background: #dbeafe; color: #1e40af; }
        .badge-siap_diambil { background: #ede9fe; color: #5b21b6; }
        .badge-dibatalkan { background: #fee2e2; color: #991b1b; }
        nav.pagination { margin-top: 16px; padding: 0; display: flex; gap: 12px; align-items: center; justify-content: flex-start; flex-wrap: wrap; background: none; }
        .pagination a { color: #2563eb; text-decoration: none; }
        .pagination a:hover { text-decoration: underline; }
        .pagination .pagination-current { font-weight: bold; color: #1e3a8a; }
        .pagination .pagination-disabled { color: #9ca3af; }
        .btn { display: inline-block; padding: 6px 14px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 4px; border: none; cursor: pointer; }
        form.inline { display: inline; }
        footer { text-align: center; padding: 20px; color: #6b7280; font-size: 14px; border-top: 1px solid #e5e7eb; margin-top: 40px; }
        label { display: block; margin-top: 12px; font-weight: bold; }
        input, select, textarea { width: 100%; padding: 6px; margin-top: 4px; box-sizing: border-box; }
        .error { color: #b91c1c; font-size: 14px; margin-top: 4px; }
    </style>
</head>
<body>
    @include('partials.navbar')

    <main>
        @include('partials.alert')

        @yield('content')
    </main>

    <footer>
        &copy; {{ date('Y') }} Kyata Art Studio &mdash; Custom Merch
    </footer>
</body>
</html>