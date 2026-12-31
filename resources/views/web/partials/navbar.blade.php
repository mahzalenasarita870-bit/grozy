@php
  $cartCount = auth()->check()
      ? \App\Models\Cart::where('user_id', auth()->id())->sum('qty')
      : 0;
@endphp

<div class="topbar-grozi">
  <div class="container-grozi topbar-inner">
    <span><i class="fas fa-truck-fast" style="color:#4ade80;"></i> Pengiriman Instan &amp; Ekspedisi Nasional • 1 Database MySQL Terpadu</span>
    <div class="topbar-links">
      <a href="{{ route('web.track') }}"><i class="fas fa-search-location"></i> Lacak Pesanan</a>
      <a href="{{ url('/api/v1/health') }}" target="_blank"><i class="fas fa-code"></i> REST API</a>
      <a href="{{ route('admin.login') }}"><i class="fas fa-store"></i> Panel Toko</a>
    </div>
  </div>
</div>

<header class="navbar-grozi">
  <div class="container-grozi nav-inner">
    <a href="{{ route('web.home') }}" class="brand-grozi">
      <img src="{{ asset('images/brand/logo.png') }}" alt="Grozi" style="width:42px;height:42px;object-fit:contain;border-radius:10px;">
      <span>GROZI</span>
    </a>

    <nav class="nav-links" id="groziNavLinks">
      <a href="{{ route('web.home') }}" class="{{ request()->routeIs('web.home') ? 'active' : '' }}">Beranda</a>
      <a href="{{ route('web.catalog') }}" class="{{ request()->routeIs('web.catalog', 'web.product') ? 'active' : '' }}">Katalog Produk</a>
      <a href="{{ route('web.stores') }}" class="{{ request()->routeIs('web.stores', 'web.store.show') ? 'active' : '' }}">Toko Mitra</a>
      <a href="{{ route('web.track') }}" class="{{ request()->routeIs('web.track') ? 'active' : '' }}">Lacak Resi</a>
    </nav>

    <div class="nav-actions">
      <a href="{{ route('web.cart.index') }}" class="cart-btn" title="Keranjang Belanja">
        <i class="fas fa-shopping-cart"></i>
        <span class="cart-label">Keranjang</span>
        <span class="cart-badge">{{ $cartCount }}</span>
      </a>

      @auth
        <a href="{{ route('web.account') }}" class="btn-g btn-g-dark btn-g-sm">
          <i class="fas fa-user"></i>
          <span>{{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}</span>
        </a>
      @else
        <a href="{{ route('web.login') }}" class="btn-g btn-g-outline btn-g-sm">Masuk</a>
        <a href="{{ route('web.register') }}" class="btn-g btn-g-primary btn-g-sm">Daftar</a>
      @endauth

      <button class="mobile-toggle" id="mobileMenuToggle" aria-label="Menu">
        <i class="fas fa-bars"></i>
      </button>
    </div>
  </div>
</header>
