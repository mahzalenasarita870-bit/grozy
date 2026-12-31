@extends('web.layouts.app')
@section('title', 'Keranjang Belanja | Grozi')

@section('content')
<section class="section-grozi">
  <div class="container-grozi">
    <h1 class="section-title" style="margin-bottom:24px;"><i class="fas fa-shopping-cart" style="color:#e82727;"></i> Keranjang Belanja Anda</h1>

    @if($items->isEmpty())
      <div class="card-grozi" style="text-align:center;padding:56px 24px;">
        <i class="fas fa-shopping-basket fa-4x" style="color:#cbd5e1;margin-bottom:14px;"></i>
        <h3>Keranjang masih kosong</h3>
        <p style="color:#64748b;margin-bottom:20px;">Yuk pilih sayur, buah, daging, atau kebutuhan harian segar dari toko mitra Grozi!</p>
        <a href="{{ route('web.catalog') }}" class="btn-g btn-g-primary">Mulai Belanja</a>
      </div>
    @else
      <div class="layout-2col">
        <div style="display:grid;gap:14px;">
          @foreach($items as $item)
            <div class="card-grozi" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:18px;">
              <div style="display:flex;align-items:center;gap:14px;">
                <img src="{{ asset(ltrim($item->product->image_url ?: '/images/brand/logo.png', '/')) }}" alt="{{ $item->product->name ?? '' }}" style="width:62px;height:62px;object-fit:contain;background:#fff5f5;border-radius:12px;padding:6px;border:1px solid #e2e8f0;">
                <div>
                  <div style="font-size:0.75rem;color:#64748b;">{{ $item->product->store->name ?? 'Grozi Store' }}</div>
                  <div style="font-weight:800;font-size:1rem;">{{ $item->product->name ?? '-' }}</div>
                  <div style="color:#e82727;font-weight:700;font-size:0.9rem;">
                    Rp {{ number_format($item->product->price ?? 0, 0, ',', '.') }} / {{ $item->product->unit ?? 'pcs' }}
                  </div>
                </div>
              </div>

              <div style="display:flex;align-items:center;gap:12px;">
                <form method="POST" action="{{ route('web.cart.update', $item) }}" style="display:flex;gap:8px;align-items:center;">
                  @csrf @method('PUT')
                  <input type="number" name="qty" min="1" max="99" value="{{ $item->qty }}" class="input-g" style="width:72px;padding:7px 10px;">
                  <button class="btn-g btn-g-outline btn-g-sm">Update</button>
                </form>

                <div style="font-weight:800;min-width:110px;text-align:right;">
                  Rp {{ number_format(($item->product->price ?? 0) * $item->qty, 0, ',', '.') }}
                </div>

                <form method="POST" action="{{ route('web.cart.destroy', $item) }}">
                  @csrf @method('DELETE')
                  <button class="btn-g btn-g-sm" style="background:#fee2e2;color:#b91c1c;" title="Hapus">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </div>
            </div>
          @endforeach
        </div>

        <aside class="card-grozi">
          <h3 style="margin:0 0 14px;">Ringkasan Keranjang</h3>
          <div style="display:grid;gap:10px;font-size:0.92rem;padding-bottom:14px;border-bottom:1px solid #e2e8f0;margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;">
              <span style="color:#64748b;">Jumlah Item</span>
              <b>{{ $items->sum('qty') }} barang</b>
            </div>
            <div style="display:flex;justify-content:space-between;">
              <span style="color:#64748b;">Estimasi Berat</span>
              <b>{{ $totalWeight }} gram</b>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:1.1rem;">
              <b>Subtotal</b>
              <b style="color:#e82727;">Rp {{ number_format($subtotal, 0, ',', '.') }}</b>
            </div>
          </div>

          <a href="{{ route('web.checkout') }}" class="btn-g btn-g-primary btn-g-block">
            Lanjut ke Checkout <i class="fas fa-arrow-right"></i>
          </a>
          <a href="{{ route('web.catalog') }}" class="btn-g btn-g-outline btn-g-block" style="margin-top:10px;">
            Tambah Produk Lain
          </a>
        </aside>
      </div>
    @endif
  </div>
</section>
@endsection
