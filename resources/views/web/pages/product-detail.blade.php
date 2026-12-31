@extends('web.layouts.app')
@section('title', $product->name . ' | Grozi')

@section('content')
<section class="section-grozi">
  <div class="container-grozi">
    <div style="font-size:0.86rem;color:#64748b;margin-bottom:18px;">
      <a href="{{ route('web.home') }}">Beranda</a> /
      <a href="{{ route('web.catalog') }}">Katalog</a> /
      <strong style="color:#0f172a;">{{ $product->name }}</strong>
    </div>

    <div class="layout-2col">
      <div class="card-grozi" style="display:grid;grid-template-columns:1fr 1.2fr;gap:28px;align-items:center;">
        <div class="prod-thumb" style="height:280px;border-radius:16px;padding:18px;">
          <span class="prod-badge-cat">{{ $product->categoryRef->name ?? $product->category }}</span>
          <img src="{{ asset(ltrim($product->image_url ?: '/images/brand/logo.png', '/')) }}" alt="{{ $product->name }}" style="width:100%;height:100%;object-fit:contain;max-height:240px;">
        </div>

        <div>
          <span class="badge-g badge-blue" style="margin-bottom:8px;">SKU: {{ $product->sku }}</span>
          <h1 style="margin:6px 0 8px;font-size:1.9rem;font-weight:800;">{{ $product->name }}</h1>
          <div style="display:flex;gap:14px;font-size:0.88rem;color:#64748b;margin-bottom:14px;">
            <span style="color:#f59e0b;font-weight:700;"><i class="fas fa-star"></i> {{ number_format($product->rating, 1) }}</span>
            <span>{{ $product->sold_count }} terjual</span>
            <span>Berat {{ $product->weight_gram }}g</span>
          </div>

          <div style="font-size:2rem;font-weight:800;color:#e82727;margin-bottom:14px;">
            Rp {{ number_format($product->price, 0, ',', '.') }}
            <span style="font-size:0.9rem;color:#64748b;font-weight:500;">/ {{ $product->unit }}</span>
          </div>

          <p style="color:#334155;font-size:0.95rem;margin-bottom:20px;">
            {{ $product->description ?: 'Produk bahan makanan segar pilihan berkualitas tinggi langsung dari mitra toko terpercaya Grozi.' }}
          </p>

          <form method="POST" action="{{ route('web.cart.add') }}" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <div class="qty-stepper">
              <button type="button" data-qty-step="-1" data-target="detailQty">−</button>
              <input id="detailQty" type="number" name="qty" value="1" min="1" max="{{ max(1, $product->stock) }}">
              <button type="button" data-qty-step="1" data-target="detailQty">+</button>
            </div>
            <button type="submit" class="btn-g btn-g-primary">
              <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
            </button>
          </form>
        </div>
      </div>

      <aside class="card-grozi">
        <div class="section-eyebrow">Toko Penyedia</div>
        <div style="display:flex;align-items:center;gap:12px;margin:10px 0 14px;">
          <div class="store-avatar" style="margin:0;"><i class="fas fa-store"></i></div>
          <div>
            <div style="font-weight:800;">{{ $product->store->name ?? 'Grozi Store' }}</div>
            <div style="font-size:0.82rem;color:#64748b;">{{ $product->store->city ?? 'Yogyakarta' }}</div>
          </div>
        </div>
        <p style="font-size:0.85rem;color:#475569;margin:0 0 14px;">
          <i class="fas fa-location-dot" style="color:#e82727;"></i> {{ $product->store->address ?? '-' }}
        </p>
        <div style="display:grid;gap:8px;font-size:0.84rem;color:#334155;margin-bottom:16px;">
          <div><i class="fas fa-box" style="color:#15803d;width:18px;"></i> Stok tersedia: <b>{{ $product->stock }} {{ $product->unit }}</b></div>
          <div><i class="fas fa-star" style="color:#f59e0b;width:18px;"></i> Rating toko: <b>{{ number_format($product->store->rating ?? 4.9, 1) }}</b></div>
        </div>
        @if($product->store)
          <a href="{{ route('web.store.show', $product->store->slug) }}" class="btn-g btn-g-outline btn-g-block">
            <i class="fas fa-store"></i> Kunjungi Toko
          </a>
        @endif
      </aside>
    </div>

    @if($relatedProducts->isNotEmpty())
      <div style="margin-top:46px;">
        <h2 class="section-title" style="margin-bottom:20px;">Produk Terkait Lainnya</h2>
        <div class="prod-grid">
          @foreach($relatedProducts as $rel)
            @include('web.partials.product-card', ['product' => $rel])
          @endforeach
        </div>
      </div>
    @endif
  </div>
</section>
@endsection
