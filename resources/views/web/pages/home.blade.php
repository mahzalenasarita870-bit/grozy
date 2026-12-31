@extends('web.layouts.app')
@section('title', 'Grozi — Marketplace Bahan Makanan Segar')

@section('content')
<section class="hero-grozi">
  <div class="container-grozi hero-grid">
    <div>
      <div class="hero-pill">
        <i class="fas fa-bolt"></i>
        <span>Terhubung Langsung ke Database {{ $stats['db_driver'] }} &amp; Firebase</span>
      </div>
      <h1 class="hero-title">
        Belanja Bahan Makanan <span>Segar</span> Lebih Cepat &amp; Terpercaya
      </h1>
      <p class="hero-subtitle">
        Pesan sayur, buah, daging, seafood, dan kebutuhan sembako harian dari toko mitra terbaik.
        Pembayaran otomatis Midtrans Sandbox, lokasi akurat, &amp; pengiriman instan.
      </p>

      <form action="{{ route('web.catalog') }}" method="GET" class="hero-search">
        <input type="text" name="q" placeholder="Cari buah, daging, sembako, atau bumbu dapur...">
        <button type="submit" class="btn-g btn-g-primary">
          <i class="fas fa-search"></i> Cari Produk
        </button>
      </form>

      <div class="hero-stats">
        <div class="hero-stat-card">
          <div class="hero-stat-num">{{ $stats['products'] }}+</div>
          <div class="hero-stat-label">Produk Segar</div>
        </div>
        <div class="hero-stat-card">
          <div class="hero-stat-num">{{ $stats['stores'] }}</div>
          <div class="hero-stat-label">Toko Mitra</div>
        </div>
        <div class="hero-stat-card">
          <div class="hero-stat-num">{{ $stats['orders'] }}+</div>
          <div class="hero-stat-label">Pesanan Tercatat</div>
        </div>
      </div>
    </div>

    <div class="hero-showcase">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
        <span style="font-weight:800;font-size:0.95rem;">Produk Terlaris Hari Ini</span>
        <a href="{{ route('web.catalog') }}" class="section-link" style="font-size:0.8rem;">Lihat Semua →</a>
      </div>
      <div class="showcase-grid">
        @foreach($featuredProducts->take(4) as $item)
          <a href="{{ route('web.product', $item) }}" class="showcase-item">
            <div style="height:82px;display:grid;place-items:center;background:#fff5f5;border-radius:12px;padding:6px;margin-bottom:10px;">
              <img src="{{ asset(ltrim($item->image_url ?: '/images/brand/logo.png', '/')) }}" alt="{{ $item->name }}" style="max-height:70px;object-fit:contain;">
            </div>
            <div style="font-weight:800;font-size:0.92rem;margin-bottom:2px;">{{ $item->name }}</div>
            <div style="font-size:0.74rem;color:#64748b;margin-bottom:6px;">{{ $item->store->name ?? 'Grozi' }}</div>
            <div style="font-weight:800;color:#e82727;font-size:0.9rem;">
              Rp {{ number_format($item->price, 0, ',', '.') }}
              <span style="color:#64748b;font-weight:500;font-size:0.72rem;">/{{ $item->unit }}</span>
            </div>
          </a>
        @endforeach
      </div>
    </div>
  </div>
</section>

<section class="section-grozi">
  <div class="container-grozi">
    <div class="section-head">
      <div>
        <div class="section-eyebrow">Kategori Pilihan</div>
        <h2 class="section-title">Jelajahi Kebutuhan Dapur</h2>
      </div>
      <a href="{{ route('web.catalog') }}" class="section-link">Semua Kategori <i class="fas fa-arrow-right"></i></a>
    </div>

    <div class="cat-grid">
      @foreach($categories as $cat)
        <a href="{{ route('web.catalog', ['kategori' => $cat->slug]) }}" class="cat-card">
          <img src="{{ asset(ltrim($cat->image_url ?: '/images/brand/logo.png', '/')) }}" alt="{{ $cat->name }}" style="width:56px;height:56px;object-fit:cover;border-radius:14px;flex-shrink:0;border:1px solid #e2e8f0;">
          <div>
            <div class="cat-name">{{ $cat->name }}</div>
            <div class="cat-count">{{ $cat->products_count }} produk tersedia</div>
          </div>
        </a>
      @endforeach
    </div>
  </div>
</section>

<section class="section-grozi" style="padding-top:0;">
  <div class="container-grozi">
    <div class="section-head">
      <div>
        <div class="section-eyebrow">Paling Diminati</div>
        <h2 class="section-title">Produk Unggulan Grozi</h2>
      </div>
      <a href="{{ route('web.catalog') }}" class="section-link">Lihat Katalog <i class="fas fa-arrow-right"></i></a>
    </div>

    <div class="prod-grid">
      @foreach($featuredProducts as $product)
        @include('web.partials.product-card', ['product' => $product])
      @endforeach
    </div>
  </div>
</section>

<section class="section-grozi" style="background:#fff;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;">
  <div class="container-grozi">
    <div class="section-head">
      <div>
        <div class="section-eyebrow">Toko Mitra Terverifikasi</div>
        <h2 class="section-title">Belanja Langsung dari Toko Terbaik</h2>
      </div>
      <a href="{{ route('web.stores') }}" class="section-link">Semua Toko <i class="fas fa-arrow-right"></i></a>
    </div>

    <div class="store-grid">
      @foreach($stores as $store)
        <a href="{{ route('web.store.show', $store->slug) }}" class="store-card">
          <img src="{{ asset(ltrim($store->image_url, '/')) }}" alt="{{ $store->name }}" style="width:100%;height:120px;object-fit:cover;border-radius:12px;margin-bottom:12px;border:1px solid #e2e8f0;">
          <div style="font-weight:800;font-size:1.05rem;margin-bottom:4px;">{{ $store->name }}</div>
          <div style="font-size:0.8rem;color:#64748b;margin-bottom:10px;">{{ $store->category }} • {{ $store->city }}</div>
          <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.82rem;font-weight:700;">
            <span style="color:#f59e0b;"><i class="fas fa-star"></i> {{ number_format($store->rating, 1) }}</span>
            <span style="color:#e82727;">{{ $store->products_count }} produk →</span>
          </div>
        </a>
      @endforeach
    </div>
  </div>
</section>

<section class="section-grozi">
  <div class="container-grozi">
    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
        <h3 style="margin:0 0 6px;font-size:1rem;">Midtrans Sandbox</h3>
        <p style="margin:0;font-size:0.86rem;color:#64748b;">Pembayaran otomatis QRIS, Transfer Virtual Account, dan E-Wallet dengan verifikasi gateway.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fas fa-map-marked-alt"></i></div>
        <h3 style="margin:0 0 6px;font-size:1rem;">GPS &amp; Peta Akurat</h3>
        <p style="margin:0;font-size:0.86rem;color:#64748b;">Titik lokasi toko dan alamat pengantaran terintegrasi peta interaktif.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fas fa-truck-fast"></i></div>
        <h3 style="margin:0 0 6px;font-size:1rem;">RajaOngkir Ekspedisi</h3>
        <p style="margin:0;font-size:0.86rem;color:#64748b;">Hitung ongkos kirim otomatis JNE, J&amp;T, SiCepat, POS, TIKI, atau Kurir Instan.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fas fa-mobile-screen"></i></div>
        <h3 style="margin:0 0 6px;font-size:1rem;">Sinkron Mobile &amp; Web</h3>
        <p style="margin:0;font-size:0.86rem;color:#64748b;">Web, Aplikasi Pelanggan, &amp; Aplikasi Toko Penjual berbagi 1 database MySQL.</p>
      </div>
    </div>
  </div>
</section>
@endsection
