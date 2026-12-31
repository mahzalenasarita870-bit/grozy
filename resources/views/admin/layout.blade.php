<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Dashboard') | Grozi Admin &amp; Toko</title>
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/adminlte/adminlte.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
  <style>
    :root {
      --grozi-red: #E82727;
      --grozi-dark: #B91C1C;
      --grozi-navy: #0F172A;
      --grozi-slate: #334155;
      --grozi-bg: #F1F5F9;
    }
    body, h1, h2, h3, h4, h5, h6, .nav-link, .btn, .table {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif !important;
    }
    body { background: var(--grozi-bg); color: var(--grozi-navy); }
    .content-wrapper { background: var(--grozi-bg) !important; }
    .main-header {
      background: rgba(255,255,255,.92) !important;
      backdrop-filter: blur(10px);
      border-bottom: 1px solid #E2E8F0 !important;
      box-shadow: 0 2px 12px rgba(15,23,42,.04) !important;
    }
    .main-sidebar {
      background: linear-gradient(180deg, #0F172A 0%, #1E293B 100%) !important;
      box-shadow: 4px 0 24px rgba(15,23,42,.12) !important;
    }
    .brand-link {
      background: linear-gradient(135deg, #E82727 0%, #B91C1C 100%) !important;
      border-bottom: none !important;
      padding: 15px 16px !important;
    }
    .sidebar-dark-danger .nav-sidebar > .nav-item > .nav-link {
      border-radius: 10px;
      margin: 2px 8px;
      padding: 9px 12px;
      color: #CBD5E1;
      font-weight: 500;
      font-size: 0.88rem;
      transition: all .16s ease;
    }
    .sidebar-dark-danger .nav-sidebar > .nav-item > .nav-link:hover {
      background: rgba(255,255,255,.08);
      color: #fff;
    }
    .sidebar-dark-danger .nav-sidebar > .nav-item > .nav-link.active {
      background: linear-gradient(135deg, #E82727 0%, #DC2626 100%) !important;
      color: #fff !important;
      font-weight: 700;
      box-shadow: 0 6px 16px rgba(232,39,39,.32);
    }
    .nav-header {
      color: #64748B !important;
      font-size: 0.68rem !important;
      font-weight: 700 !important;
      letter-spacing: 0.08em;
      padding: 14px 16px 6px !important;
    }
    .card {
      border: 1px solid #E2E8F0 !important;
      border-radius: 16px !important;
      box-shadow: 0 4px 18px rgba(15,23,42,.04) !important;
      overflow: hidden;
    }
    .card-header {
      background: #fff;
      border-bottom: 1px solid #F1F5F9 !important;
      padding: 15px 20px !important;
    }
    .kpi-card {
      border-radius: 16px;
      padding: 20px;
      color: #fff;
      position: relative;
      overflow: hidden;
      box-shadow: 0 10px 24px rgba(15,23,42,.1);
      transition: transform .18s ease, box-shadow .18s ease;
      display: block;
      text-decoration: none !important;
      margin-bottom: 16px;
    }
    .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 16px 32px rgba(15,23,42,.14); color: #fff; }
    .kpi-card .kpi-label { font-size: 0.78rem; font-weight: 600; opacity: .9; text-transform: uppercase; letter-spacing: .04em; }
    .kpi-card .kpi-val { font-size: 1.65rem; font-weight: 800; line-height: 1.2; margin: 6px 0 4px; }
    .kpi-card .kpi-sub { font-size: 0.78rem; opacity: .88; }
    .kpi-card .kpi-ico {
      position: absolute; right: 16px; top: 18px;
      width: 46px; height: 46px; border-radius: 14px;
      background: rgba(255,255,255,.18);
      display: grid; place-items: center; font-size: 1.25rem;
    }
    .kpi-red { background: linear-gradient(135deg, #EF4444 0%, #B91C1C 100%); }
    .kpi-green { background: linear-gradient(135deg, #10B981 0%, #047857 100%); }
    .kpi-blue { background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); }
    .kpi-amber { background: linear-gradient(135deg, #F59E0B 0%, #B45309 100%); }
    .kpi-slate { background: linear-gradient(135deg, #334155 0%, #0F172A 100%); }
    .btn-grozi {
      background: linear-gradient(135deg, #E82727 0%, #B91C1C 100%);
      color: #fff; border: none; border-radius: 10px; font-weight: 600;
    }
    .btn-grozi:hover { background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%); color: #fff; }
    .badge-grozi { background: #FEE2E2; color: #B91C1C; font-weight: 700; border-radius: 99px; padding: 4px 10px; }
    .table td, .table th { vertical-align: middle; font-size: 0.87rem; border-color: #F1F5F9; }
    .table thead th { font-size: 0.74rem; text-transform: uppercase; letter-spacing: .05em; color: #64748B; font-weight: 700; background: #F8FAFC; }
    .status-pill {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 5px 11px; border-radius: 99px; font-size: 0.76rem; font-weight: 700;
    }
    .pill-green { background: #DCFCE7; color: #15803D; }
    .pill-amber { background: #FEF3C7; color: #B45309; }
    .pill-red { background: #FEE2E2; color: #B91C1C; }
    .main-footer { background: #fff; border-top: 1px solid #E2E8F0; color: #64748B; }
    .small-box { border-radius: 16px !important; box-shadow: 0 8px 22px rgba(15,23,42,.08) !important; }
    .shopee-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .shopee-tab {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 8px 14px; border-radius: 99px; font-size: 0.84rem; font-weight: 700;
      background: #fff; color: #475569; border: 1.5px solid #E2E8F0;
      transition: all .15s ease; text-decoration: none !important;
    }
    .shopee-tab:hover { border-color: #E82727; color: #E82727; }
    .shopee-tab.active { background: #E82727; color: #fff; border-color: #E82727; box-shadow: 0 4px 12px rgba(232,39,39,.25); }
    .shopee-tab .cnt {
      background: rgba(15,23,42,.08); padding: 1px 7px; border-radius: 99px; font-size: 0.72rem;
    }
    .shopee-tab.active .cnt { background: rgba(255,255,255,.24); color: #fff; }
  </style>
  @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav align-items-center">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
      <li class="nav-item d-none d-sm-inline-block mr-2">
        <span class="status-pill pill-amber">
          <i class="fas fa-fire"></i> Firebase: {{ config('grozi.firebase.project_id') }}
        </span>
      </li>
      <li class="nav-item d-none d-md-inline-block mr-2">
        <a href="{{ url('/api/v1/health') }}" target="_blank" class="status-pill pill-green" style="text-decoration:none;">
          <i class="fas fa-circle" style="font-size:.5rem;"></i> REST API Live
        </a>
      </li>
      <li class="nav-item d-none d-lg-inline-block">
        <a href="{{ route('web.home') }}" target="_blank" class="status-pill pill-red" style="text-decoration:none;">
          <i class="fas fa-globe"></i> Lihat Web Toko
        </a>
      </li>
    </ul>

    <ul class="navbar-nav ml-auto align-items-center">
      <li class="nav-item mr-2">
        <span class="nav-link text-dark font-weight-bold" style="font-size:.86rem;">
          <i class="fas fa-user-circle text-danger mr-1"></i> {{ auth()->user()->name ?? 'User' }}
          <span class="badge badge-{{ (auth()->user()->role ?? '') === 'admin' ? 'danger' : 'info' }} ml-1" style="border-radius:99px;padding:4px 9px;">
            {{ (auth()->user()->role ?? '') === 'admin' ? 'ADMIN WEB' : 'PENJUAL TOKO' }}
          </span>
        </span>
      </li>
      <li class="nav-item">
        <form method="POST" action="{{ route('admin.logout') }}">
          @csrf
          <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius:10px;font-weight:600;">
            <i class="fas fa-sign-out-alt mr-1"></i> Keluar
          </button>
        </form>
      </li>
    </ul>
  </nav>

  <!-- Sidebar -->
  <aside class="main-sidebar sidebar-dark-danger elevation-4">
    <a href="{{ route('admin.dashboard') }}" class="brand-link d-flex align-items-center justify-content-center">
      <img src="{{ asset('images/brand/logo.png') }}" alt="Grozi" style="width:30px;height:30px;object-fit:contain;border-radius:8px;background:#fff;padding:2px;" class="mr-2">
      <span class="brand-text font-weight-bold text-white" style="letter-spacing:.02em;">GROZI {{ (auth()->user()->role ?? '') === 'admin' ? 'ADMIN' : 'TOKO' }}</span>
    </a>

    <div class="sidebar">
      @php
        $isSuperAdmin = (auth()->user()->role ?? '') === 'admin';
        $pendingPayoutBadge = $isSuperAdmin
            ? \App\Models\Withdrawal::whereIn('status', ['pending', 'approved'])->count()
            : 0;
        $pendingOrderBadge = $isSuperAdmin
            ? \App\Models\Order::whereIn('status', ['Menunggu Konfirmasi', 'Diproses'])->count()
            : 0;
      @endphp
      <nav class="mt-3 pb-4">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
          <li class="nav-item">
            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
              <i class="nav-icon fas fa-chart-pie"></i>
              <p>Dashboard {{ $isSuperAdmin ? 'Terpadu' : 'Toko Saya' }}</p>
            </a>
          </li>

          @if(!$isSuperAdmin)
            <li class="nav-header">PENJUALAN &amp; SALDO TOKO</li>
            <li class="nav-item">
              <a href="{{ route('admin.orders') }}" class="nav-link {{ request()->routeIs('admin.orders') ? 'active' : '' }}">
                <i class="nav-icon fas fa-receipt"></i>
                <p>Pesanan Toko Saya</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.withdrawals') }}" class="nav-link {{ request()->routeIs('admin.withdrawals') ? 'active' : '' }}">
                <i class="nav-icon fas fa-wallet"></i>
                <p>Saldo &amp; Tarik Dana</p>
              </a>
            </li>
            <li class="nav-header">KELOLA TOKO SAYA</li>
            <li class="nav-item">
              <a href="{{ route('admin.products') }}" class="nav-link {{ request()->routeIs('admin.products') ? 'active' : '' }}">
                <i class="nav-icon fas fa-boxes-stacked"></i>
                <p>Produk Toko Saya</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.stores') }}" class="nav-link {{ request()->routeIs('admin.stores') ? 'active' : '' }}">
                <i class="nav-icon fas fa-store"></i>
                <p>Profil &amp; Rekening</p>
              </a>
            </li>
          @else
            <li class="nav-header">DATA APLIKASI (PELANGGAN &amp; PENJUAL)</li>
            <li class="nav-item">
              <a href="{{ route('admin.orders') }}" class="nav-link {{ request()->routeIs('admin.orders') ? 'active' : '' }}">
                <i class="nav-icon fas fa-receipt"></i>
                <p>
                  Semua Pesanan
                  @if($pendingOrderBadge > 0)
                    <span class="right badge badge-danger">{{ $pendingOrderBadge }}</span>
                  @endif
                </p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.stores') }}" class="nav-link {{ request()->routeIs('admin.stores') ? 'active' : '' }}">
                <i class="nav-icon fas fa-store"></i>
                <p>Semua Toko / Penjual</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.products') }}" class="nav-link {{ request()->routeIs('admin.products') ? 'active' : '' }}">
                <i class="nav-icon fas fa-boxes-stacked"></i>
                <p>Semua Produk</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.categories') }}" class="nav-link {{ request()->routeIs('admin.categories') ? 'active' : '' }}">
                <i class="nav-icon fas fa-tags"></i>
                <p>Kategori</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.carts') }}" class="nav-link {{ request()->routeIs('admin.carts') ? 'active' : '' }}">
                <i class="nav-icon fas fa-shopping-cart"></i>
                <p>Keranjang Pelanggan</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.users') }}" class="nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}">
                <i class="nav-icon fas fa-users"></i>
                <p>Pengguna &amp; Hak Akses</p>
              </a>
            </li>
            <li class="nav-header">INTEGRASI &amp; SINKRONISASI</li>
            <li class="nav-item">
              <a href="{{ route('admin.payouts') }}" class="nav-link {{ request()->routeIs('admin.payouts') ? 'active' : '' }}">
                <i class="nav-icon fas fa-money-bill-transfer"></i>
                <p>
                  Penarikan Dana Toko
                  @if($pendingPayoutBadge > 0)
                    <span class="right badge badge-warning">{{ $pendingPayoutBadge }}</span>
                  @endif
                </p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.payments') }}" class="nav-link {{ request()->routeIs('admin.payments') ? 'active' : '' }}">
                <i class="nav-icon fas fa-credit-card"></i>
                <p>Midtrans Payment Log</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.addresses') }}" class="nav-link {{ request()->routeIs('admin.addresses') ? 'active' : '' }}">
                <i class="nav-icon fas fa-map-location-dot"></i>
                <p>Google Maps &amp; Tracking</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.notifications') }}" class="nav-link {{ request()->routeIs('admin.notifications') ? 'active' : '' }}">
                <i class="nav-icon fas fa-bell"></i>
                <p>Push Notification (FCM)</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.firebase.sync') }}" class="nav-link {{ request()->routeIs('admin.firebase.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-fire"></i>
                <p>Konversi Firebase</p>
              </a>
            </li>
          @endif
        </ul>
      </nav>
    </div>
  </aside>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <div class="content-header py-3">
      <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
        <div>
          <h1 class="m-0 font-weight-bold" style="font-size:1.55rem;color:#0F172A;">@yield('page_title', 'Dashboard')</h1>
          <small class="text-muted">Terhubung: APK Pelanggan • APK Penjual • Firebase • Midtrans • Google Maps • MySQL</small>
        </div>
        @if($isSuperAdmin)
          <div class="d-flex" style="gap:8px;">
            <a href="{{ route('admin.firebase.sync') }}" class="btn btn-sm btn-outline-warning font-weight-bold" style="border-radius:10px;">
              <i class="fas fa-sync-alt mr-1"></i> Sync Firebase
            </a>
            <a href="{{ route('admin.addresses') }}" class="btn btn-sm btn-grozi">
              <i class="fas fa-map-marked-alt mr-1"></i> Peta Live
            </a>
          </div>
        @endif
      </div>
    </div>

    <section class="content pb-4">
      <div class="container-fluid">
        @if(session('success'))
          <div class="alert alert-success alert-dismissible fade show" style="border-radius:12px;">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
          </div>
        @endif

        @if($errors->any())
          <div class="alert alert-danger alert-dismissible fade show" style="border-radius:12px;">
            <ul class="mb-0">
              @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
              @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
          </div>
        @endif

        @yield('content')
      </div>
    </section>
  </div>

  <footer class="main-footer text-sm">
    <strong>Grozi Unified Platform</strong> — Laravel {{ app()->version() }} • 1 Firebase • 1 API • 1 MySQL.
    <div class="float-right d-none d-sm-inline-block"><b>UAS</b> Pemrograman Mobile</div>
  </footer>
</div>

<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/adminlte/adminlte.min.js') }}"></script>
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
@stack('scripts')
</body>
</html>
