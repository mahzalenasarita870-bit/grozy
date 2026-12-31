@extends('web.layouts.app')
@section('title', 'Katalog Produk | Grozi')

@section('content')
<section class="section-grozi">
  <div class="container-grozi">
    <div class="section-head">
      <div>
        <div class="section-eyebrow">Katalog Database Real-Time</div>
        <h1 class="section-title">
          {{ $activeCategory ? $activeCategory->name : 'Semua Produk Segar' }}
        </h1>
      </div>

      <form method="GET" action="{{ route('web.catalog') }}" style="display:flex;gap:8px;flex-wrap:wrap;">
        @if(request('kategori'))
          <input type="hidden" name="kategori" value="{{ request('kategori') }}">
        @endif
        <input type="text" name="q" value="{{ request('q') }}" class="input-g" placeholder="Cari produk..." style="width:220px;">
        <select name="sort" class="select-g" style="width:170px;" onchange="this.form.submit()">
          <option value="popular" {{ $sort === 'popular' ? 'selected' : '' }}>Terlaris</option>
          <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Terbaru</option>
          <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Harga Termurah</option>
          <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Harga Tertinggi</option>
        </select>
        <button class="btn-g btn-g-primary btn-g-sm"><i class="fas fa-filter"></i> Filter</button>
      </form>
    </div>

    <div class="filter-bar">
      <a href="{{ route('web.catalog') }}" class="chip-filter {{ !request('kategori') ? 'active' : '' }}">Semua</a>
      @foreach($categories as $cat)
        <a href="{{ route('web.catalog', ['kategori' => $cat->slug, 'q' => request('q')]) }}"
           class="chip-filter {{ request('kategori') === $cat->slug ? 'active' : '' }}">
          <i class="{{ $cat->icon ?: 'fas fa-tag' }}"></i> {{ $cat->name }} ({{ $cat->products_count }})
        </a>
      @endforeach
    </div>

    @if($products->isEmpty())
      <div class="card-grozi" style="text-align:center;padding:48px;">
        <i class="fas fa-box-open fa-3x" style="color:#94a3b8;margin-bottom:12px;"></i>
        <h3>Produk tidak ditemukan</h3>
        <p style="color:#64748b;">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
        <a href="{{ route('web.catalog') }}" class="btn-g btn-g-primary">Reset Filter</a>
      </div>
    @else
      <div class="prod-grid">
        @foreach($products as $product)
          @include('web.partials.product-card', ['product' => $product])
        @endforeach
      </div>

      <div style="margin-top:28px;display:flex;justify-content:center;">
        {{ $products->links() }}
      </div>
    @endif
  </div>
</section>
@endsection
