@extends('web.layouts.app')
@section('title', $store->name . ' | Grozi')

@section('content')
<section class="section-grozi">
  <div class="container-grozi">
    <div class="card-grozi" style="display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap;margin-bottom:28px;">
      <div style="display:flex;gap:16px;align-items:center;">
        <img src="{{ asset(ltrim($store->image_url, '/')) }}" alt="{{ $store->name }}" style="width:74px;height:74px;object-fit:cover;border-radius:16px;border:1px solid #e2e8f0;">
        <div>
          <span class="badge-g badge-red" style="margin-bottom:6px;">{{ $store->category }}</span>
          <h1 style="margin:0;font-size:1.6rem;">{{ $store->name }}</h1>
          <div style="font-size:0.88rem;color:#64748b;margin-top:4px;">
            <i class="fas fa-location-dot" style="color:#e82727;"></i> {{ $store->address }} ({{ $store->city }})
          </div>
        </div>
      </div>
      <div style="text-align:right;">
        <div style="font-size:1.4rem;font-weight:800;color:#f59e0b;"><i class="fas fa-star"></i> {{ number_format($store->rating, 1) }}</div>
        <div style="font-size:0.82rem;color:#64748b;">{{ $products->count() }} Produk Aktif</div>
        @if($store->latitude && $store->longitude)
          <a target="_blank" href="https://www.google.com/maps?q={{ $store->latitude }},{{ $store->longitude }}" class="btn-g btn-g-outline btn-g-sm" style="margin-top:8px;">
            <i class="fas fa-map-pin"></i> Buka Google Maps
          </a>
        @endif
      </div>
    </div>

    <div class="prod-grid">
      @forelse($products as $product)
        @include('web.partials.product-card', ['product' => $product])
      @empty
        <div class="card-grozi" style="grid-column:1/-1;text-align:center;">Belum ada produk di toko ini.</div>
      @endforelse
    </div>
  </div>
</section>
@endsection
