@php
  $imgUrl = $product->image_url ?: ($product->categoryRef->image_url ?? '/images/brand/logo.png');
  $catName = $product->categoryRef->name ?? $product->category ?? 'Grocery';
@endphp

<article class="prod-card">
  <a href="{{ route('web.product', $product) }}" class="prod-thumb" style="padding:10px;">
    <span class="prod-badge-cat">{{ $catName }}</span>
    <span class="prod-badge-stock">Stok {{ $product->stock }}</span>
    <img src="{{ asset(ltrim($imgUrl, '/')) }}" alt="{{ $product->name }}" style="width:100%;height:100%;object-fit:contain;max-height:130px;border-radius:10px;">
  </a>
  <div class="prod-body">
    <div class="prod-store">
      <i class="fas fa-store"></i> {{ $product->store->name ?? 'Grozi Store' }}
    </div>
    <a href="{{ route('web.product', $product) }}">
      <h3 class="prod-title">{{ $product->name }}</h3>
    </a>
    <div class="prod-meta">
      <span class="star"><i class="fas fa-star"></i> {{ number_format($product->rating, 1) }}</span>
      <span>• {{ $product->sold_count }} terjual</span>
      <span>• {{ $product->weight_gram }}g</span>
    </div>
    <div class="prod-footer">
      <div>
        <div class="prod-price">Rp {{ number_format($product->price, 0, ',', '.') }}</div>
        <div class="prod-unit">per {{ $product->unit }}</div>
      </div>
      <form method="POST" action="{{ route('web.cart.add') }}">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <input type="hidden" name="qty" value="1">
        <button type="submit" class="btn-g btn-g-primary btn-g-sm" title="Tambah ke Keranjang">
          <i class="fas fa-cart-plus"></i> Beli
        </button>
      </form>
    </div>
  </div>
</article>
