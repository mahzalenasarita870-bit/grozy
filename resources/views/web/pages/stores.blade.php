@extends('web.layouts.app')
@section('title', 'Toko Mitra | Grozi')

@section('content')
<section class="section-grozi">
  <div class="container-grozi">
    <div class="section-head">
      <div>
        <div class="section-eyebrow">Direktori Mitra</div>
        <h1 class="section-title">Semua Toko Mitra Grozi</h1>
      </div>
    </div>

    <div class="card-grozi" style="padding:10px;margin-bottom:28px;">
      <div id="storesMap" style="height:340px;width:100%;border-radius:12px;"></div>
    </div>

    <div class="store-grid">
      @foreach($stores as $store)
        <a href="{{ route('web.store.show', $store->slug) }}" class="store-card">
          <img src="{{ asset(ltrim($store->image_url, '/')) }}" alt="{{ $store->name }}" style="width:100%;height:126px;object-fit:cover;border-radius:12px;margin-bottom:12px;border:1px solid #e2e8f0;">
          <h3 style="margin:0 0 4px;font-size:1.05rem;">{{ $store->name }}</h3>
          <div style="font-size:0.8rem;color:#64748b;margin-bottom:6px;">{{ $store->category }} • {{ $store->city }}</div>
          <p style="font-size:0.8rem;color:#475569;margin:0 0 12px;">{{ $store->address }}</p>
          <div style="display:flex;justify-content:space-between;font-size:0.84rem;font-weight:700;">
            <span style="color:#f59e0b;"><i class="fas fa-star"></i> {{ number_format($store->rating, 1) }}</span>
            <span style="color:#e82727;">{{ $store->products_count }} produk →</span>
          </div>
        </a>
      @endforeach
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
  const map = L.map('storesMap').setView([-7.79558, 110.36949], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
  const stores = @json($stores);
  stores.forEach(s => {
    if (s.latitude && s.longitude) {
      L.marker([s.latitude, s.longitude]).addTo(map)
        .bindPopup(`<b>${s.name}</b><br>${s.category}<br><a href="/toko/${s.slug}">Lihat Produk →</a>`);
    }
  });
</script>
@endpush
