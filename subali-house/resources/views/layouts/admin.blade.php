<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin - Subali House')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root{--nav:#0d3b66;--soft:#f6f9fc;--line:#dbe7f3;--dark:#1f2937;--muted:#6b7280}
        *{font-family:'Poppins',sans-serif}
        body{background:#f8fbff;color:var(--dark);font-size:13px;overflow-x:hidden}
        .admin-wrapper{display:flex;min-height:100vh}
        .admin-sidebar{width:220px;background:var(--nav);color:#fff;position:fixed;inset:0 auto 0 0;padding:15px 11px;overflow-y:auto;z-index:1000}
        .admin-brand{display:flex;align-items:center;gap:9px;color:#fff;text-decoration:none;font-size:17px;font-weight:800;margin-bottom:18px}
        .admin-brand-icon{width:34px;height:34px;border-radius:11px;background:rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center}
        .admin-menu-title{color:rgba(255,255,255,.55);font-size:9px;text-transform:uppercase;font-weight:800;letter-spacing:1px;margin:13px 9px 7px}
        .admin-link{display:flex;align-items:center;gap:9px;color:rgba(255,255,255,.84);text-decoration:none;padding:8px 11px;border-radius:11px;font-weight:600;font-size:12px;margin-bottom:4px;transition:.2s}
        .admin-link i{font-size:14px}
        .admin-link:hover,.admin-link.active{background:rgba(255,255,255,.12);color:#fff}
        .admin-content{margin-left:220px;width:calc(100% - 220px);min-height:100vh}
        .admin-topbar{background:#fff;border-bottom:1px solid var(--line);padding:11px 18px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 8px 22px rgba(13,59,102,.04)}
        .admin-page{padding:18px}
        .top-title{font-size:16px;font-weight:800;color:var(--nav);margin:0}
        .admin-user{display:flex;align-items:center;gap:9px;font-weight:700;font-size:12px}
        .admin-avatar{width:32px;height:32px;border-radius:50%;background:var(--soft);color:var(--nav);display:flex;align-items:center;justify-content:center}
        .btn-logout{border:0;background:#fee2e2;color:#dc2626;border-radius:999px;padding:6px 12px;font-weight:800;font-size:12px}
        .btn-logout:hover{background:#dc2626;color:#fff}

        .admin-page h1,.admin-page h2{font-size:20px!important;font-weight:800!important;color:var(--dark)!important;margin-bottom:12px!important}
        .admin-page h3{font-size:18px!important;font-weight:800!important}
        .admin-page h4{font-size:16px!important;font-weight:800!important}
        .admin-page h5{font-size:14px!important;font-weight:800!important}
        .admin-page p,.admin-page small,.admin-page label{font-size:12px}
        .card{border:1px solid var(--line)!important;border-radius:15px!important;box-shadow:0 8px 22px rgba(13,59,102,.05)!important;overflow:hidden}
        .card-header{background:#fff!important;border-bottom:1px solid var(--line)!important;font-weight:800;color:var(--nav);padding:10px 14px!important}
        .card-body{padding:14px!important}

        .table{font-size:12px;margin-bottom:0}
        .table>:not(caption)>*>*{padding:9px 10px;vertical-align:middle}
        .table thead th{font-size:11px;text-transform:uppercase;letter-spacing:.4px;color:var(--nav);background:var(--soft);border-bottom:1px solid var(--line)}
        .table tbody td{color:var(--dark);border-color:#eef3f8}
        .table-responsive{border:1px solid var(--line);border-radius:14px;overflow:hidden}

        .form-control,.form-select{border:1px solid #cfe0ee;border-radius:10px;padding:8px 11px;font-size:12px}
        .btn{border-radius:10px;font-weight:700;font-size:12px;padding:7px 12px}
        .btn-primary{background:var(--nav);border-color:var(--nav)}
        .btn-primary:hover{background:#092c4c;border-color:#092c4c}
        .btn-info,.btn-warning,.btn-success{background:#fff!important;border:1px solid var(--line)!important;color:var(--nav)!important}
        .btn-info:hover,.btn-warning:hover,.btn-success:hover{background:var(--soft)!important;color:var(--nav)!important}

        .badge{font-size:10px;padding:5px 8px;border-radius:999px;font-weight:700}
        .badge.bg-success{background:#16a34a!important;color:#fff!important}
        .badge.bg-warning{background:#fef3c7!important;color:#92400e!important}
        .badge.bg-danger{background:#fee2e2!important;color:#b91c1c!important}
        .badge.bg-secondary{background:#e5e7eb!important;color:#374151!important}
        .alert{border-radius:12px;font-size:12px;padding:10px 13px}

        .filter-card,.filter-section,.filter-box,.filter-form,.export-card{display:none!important}

        @media(max-width:991px){
            .admin-sidebar{width:100%;position:relative}
            .admin-wrapper{display:block}
            .admin-content{margin-left:0;width:100%}
            .admin-topbar{flex-wrap:wrap;gap:10px}
            .admin-page{padding:15px}
        }
    </style>

    @stack('styles')
</head>
<body>
<div class="admin-wrapper">
    <aside class="admin-sidebar">
        <a href="{{ route('admin.dashboard') }}" class="admin-brand">
            <span class="admin-brand-icon"><i class="bi bi-house-door-fill"></i></span>
            <span>Subali Admin</span>
        </a>

        <div class="admin-menu-title">Menu Utama</div>

        <a href="{{ route('admin.dashboard') }}" class="admin-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <a href="{{ route('admin.tenants.index') }}" class="admin-link {{ request()->routeIs('admin.tenants.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i> Kelola Penghuni
        </a>

        <a href="{{ route('admin.bookings.index') }}" class="admin-link {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
            <i class="bi bi-calendar-check"></i> Kelola Pemesanan
        </a>

        <a href="{{ route('admin.payments.index') }}" class="admin-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}">
            <i class="bi bi-cash-coin"></i> Kelola Keuangan
        </a>

        <div class="admin-menu-title">Lainnya</div>

        <a href="{{ route('admin.access-logs.index') }}" class="admin-link {{ request()->routeIs('admin.access-logs.*') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i> Log Akses
        </a>

        <a href="{{ route('admin.reports.index') }}" class="admin-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-bar-graph"></i> Laporan
        </a>

        <a href="{{ route('home') }}" class="admin-link">
            <i class="bi bi-globe"></i> Lihat Website
        </a>
    </aside>

    <main class="admin-content">
        <div class="admin-topbar">
            <h1 class="top-title">@yield('title', 'Admin Subali House')</h1>

            <div class="d-flex align-items-center gap-3">
                <div class="admin-user">
                    <div class="admin-avatar"><i class="bi bi-person"></i></div>
                    <span>{{ Auth::user()->name ?? 'Admin' }}</span>
                </div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </button>
                </form>
            </div>
        </div>

        <div class="admin-page">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Admin layout JS
</script>

@stack('scripts')
</body>
</html>