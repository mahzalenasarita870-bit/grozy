@extends('admin.layout')
@section('title', $isAdmin ? 'Semua Pesanan (Pelanggan & Penjual)' : 'Pesanan Toko Saya')
@section('page_title', $isAdmin ? 'Semua Pesanan Terpadu (APK Pelanggan & Penjual)' : 'Penjualan & Pesanan — ' . ($store->name ?? 'Toko Saya'))

@section('content')
@if(!$isAdmin && $wallet)
<div class="row mb-3">
  <div class="col-md-4">
    <div class="info-box shadow-sm mb-2" style="border-radius:14px;">
      <span class="info-box-icon bg-danger" style="border-radius:12px;"><i class="fas fa-coins"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Total Penjualan Lunas</span>
        <span class="info-box-number">Rp {{ number_format($wallet['total_sales'], 0, ',', '.') }}</span>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="info-box shadow-sm mb-2" style="border-radius:14px;">
      <span class="info-box-icon bg-success" style="border-radius:12px;"><i class="fas fa-wallet"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Saldo Siap Ditarik</span>
        <span class="info-box-number">Rp {{ number_format($wallet['available_balance'], 0, ',', '.') }}</span>
      </div>
    </div>
  </div>
  <div class="col-md-4 d-flex align-items-center mb-2">
    <a href="{{ route('admin.withdrawals') }}" class="btn btn-success btn-lg btn-block shadow-sm font-weight-bold" style="border-radius:12px;">
      <i class="fas fa-money-bill-transfer mr-1"></i> Tarik Uang Hasil Penjualan
    </a>
  </div>
</div>
@endif

<!-- Shopee-style Status Filter Tabs -->
<div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap:8px;">
  <div class="shopee-tabs mb-0">
    @foreach($tabCounts as $label => $cnt)
      <a href="{{ route('admin.orders', ['filter' => $label]) }}" class="shopee-tab {{ $filter === $label ? 'active' : '' }}">
        <span>{{ $label }}</span>
        <span class="cnt">{{ $cnt }}</span>
      </a>
    @endforeach
  </div>
  <span class="status-pill pill-green"><i class="fas fa-circle" style="font-size:.45rem;"></i> Auto-Sync 10 dtk</span>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
    <h3 class="card-title font-weight-bold mb-0">
      <i class="fas fa-receipt text-danger mr-1"></i>
      {{ $isAdmin ? 'Daftar Pesanan Seluruh Toko & Pelanggan' : 'Pesanan Khusus Toko: ' . ($store->name ?? '') }}
    </h3>
    <div class="card-tools ml-auto">
      @if($isAdmin)
        <a href="{{ route('admin.firebase.sync') }}" class="btn btn-xs btn-warning font-weight-bold" style="border-radius:8px;">
          <i class="fas fa-fire mr-1"></i> Impor Pesanan Terbaru dari Firebase
        </a>
      @else
        <span class="badge badge-light border">Menunggu Bayar: Rp {{ number_format($wallet['pending_payment_sales'] ?? 0, 0, ',', '.') }}</span>
      @endif
    </div>
  </div>
  <div class="card-body table-responsive p-0">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>Order</th>
          @if($isAdmin)<th>Toko</th>@endif
          <th>Pelanggan</th>
          <th>Item Terjual</th>
          <th>Ekspedisi</th>
          <th>Nominal</th>
          <th>Bayar</th>
          <th style="min-width:220px;">Update Status &amp; GPS</th>
        </tr>
      </thead>
      <tbody>
        @forelse($orders as $o)
          <tr>
            <td>
              <span class="font-weight-bold text-danger">#{{ $o->order_code }}</span>
              <br><small class="text-muted">{{ $o->created_at?->format('d M Y H:i') }}</small>
            </td>
            @if($isAdmin)
              <td><span class="badge badge-light border font-weight-bold">{{ $o->store->name ?? '-' }}</span></td>
            @endif
            <td>
              <b>{{ $o->customer_name }}</b><br>
              <small class="text-muted">{{ $o->customer_phone ?: '-' }}@if($o->customer_email) • {{ $o->customer_email }}@endif</small>
              @if($o->shipping_address)
                <br><small class="text-dark"><i class="fas fa-home text-muted"></i> {{ \Illuminate\Support\Str::limit($o->shipping_address, 80) }}</small>
              @endif
              @if($o->shipping_latitude && $o->shipping_longitude)
                <br><a target="_blank" class="text-xs text-primary" href="https://www.google.com/maps?q={{ $o->shipping_latitude }},{{ $o->shipping_longitude }}">
                  <i class="fas fa-location-dot"></i> Lihat di Google Maps
                </a>
              @endif
            </td>
            <td>
              @foreach($o->items as $it)
                <div class="text-sm">{{ $it->product_name }} <span class="text-muted">({{ $it->qty }}x × Rp {{ number_format($it->unit_price, 0, ',', '.') }})</span></div>
              @endforeach
              @if($o->notes)
                <small class="text-info d-block mt-1"><i class="fas fa-sticky-note"></i> {{ $o->notes }}</small>
              @endif
            </td>
            <td>
              <span class="badge badge-info" style="border-radius:99px;">{{ strtoupper($o->courier_code) }} {{ $o->courier_service }}</span><br>
              <small class="text-muted">Ongkir: Rp {{ number_format($o->shipping_cost, 0, ',', '.') }}</small>
              @if($o->tracking_number)<br><code class="text-xs">{{ $o->tracking_number }}</code>@endif
            </td>
            <td>
              <div class="font-weight-bold text-success">Rp {{ number_format($o->subtotal, 0, ',', '.') }}</div>
              <small class="text-muted">Total: Rp {{ number_format($o->total_price, 0, ',', '.') }}</small>
            </td>
            <td>
              <span class="badge badge-{{ $o->payment_status === 'paid' ? 'success' : 'warning' }}" style="border-radius:99px;padding:4px 9px;">{{ strtoupper($o->payment_status) }}</span>
              <br><small class="text-muted">{{ $o->payment_method }}</small>
            </td>
            <td>
              <form method="POST" action="{{ route('admin.orders.status', $o) }}">
                @csrf
                <select name="status" class="form-control form-control-sm mb-1" style="border-radius:8px;">
                  @foreach(['Menunggu Konfirmasi','Diproses','Dikirim','Selesai','Ditolak'] as $st)
                    <option value="{{ $st }}" {{ $o->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                  @endforeach
                </select>
                <input name="tracking_number" value="{{ $o->tracking_number }}" class="form-control form-control-sm mb-1" style="border-radius:8px;" placeholder="No. Resi (opsional)">
                <button class="btn btn-xs btn-grozi btn-block"><i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Push FCM</button>
              </form>
              <div class="d-flex mt-1" style="gap:4px;">
                <button type="button" class="btn btn-xs btn-outline-success flex-fill btn-send-gps" data-order-id="{{ $o->id }}" style="border-radius:8px;">
                  <i class="fas fa-location-crosshairs"></i> Kirim GPS Live
                </button>
                <a href="{{ route('web.track', ['kode' => $o->order_code]) }}" target="_blank" class="btn btn-xs btn-outline-info" style="border-radius:8px;">
                  <i class="fas fa-map"></i>
                </a>
                @if($isAdmin)
                  <form method="POST" action="{{ route('admin.orders.delete', $o) }}" onsubmit="return confirm('Hapus pesanan #{{ $o->order_code }}?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-xs btn-outline-danger" style="border-radius:8px;"><i class="fas fa-trash"></i></button>
                  </form>
                @endif
              </div>
              <small id="gpsOrderMsg{{ $o->id }}" class="d-block text-muted text-xs mt-1"></small>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="{{ $isAdmin ? 8 : 7 }}" class="text-center text-muted py-5">
              <i class="fas fa-shopping-bag fa-2x mb-2 text-black-50 d-block"></i>
              Belum ada pesanan pada tab <b>{{ $filter }}</b>. Pesanan baru dari APK Pelanggan &amp; Web akan langsung muncul di sini.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.btn-send-gps').forEach((btn) => {
  btn.addEventListener('click', () => {
    const orderId = btn.dataset.orderId;
    const msgEl = document.getElementById('gpsOrderMsg' + orderId);
    if (!navigator.geolocation) {
      msgEl.textContent = 'Browser tidak mendukung GPS.';
      return;
    }
    btn.disabled = true;
    msgEl.className = 'd-block text-muted text-xs mt-1';
    msgEl.textContent = 'Mengambil GPS asli perangkat...';
    navigator.geolocation.getCurrentPosition(
      async (pos) => {
        try {
          const r = await fetch(`/api/v1/orders/${orderId}/location`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ latitude: pos.coords.latitude, longitude: pos.coords.longitude })
          });
          const d = await r.json();
          if (r.ok && d.success) {
            msgEl.className = 'd-block text-success font-weight-bold text-xs mt-1';
            msgEl.textContent = `✓ GPS terkirim (${pos.coords.latitude.toFixed(5)}, ${pos.coords.longitude.toFixed(5)})`;
          } else {
            msgEl.className = 'd-block text-danger text-xs mt-1';
            msgEl.textContent = d.message || 'Gagal kirim GPS.';
          }
        } catch (e) {
          msgEl.className = 'd-block text-danger text-xs mt-1';
          msgEl.textContent = 'Error jaringan.';
        }
        btn.disabled = false;
      },
      (err) => {
        msgEl.className = 'd-block text-danger text-xs mt-1';
        msgEl.textContent = 'Izin GPS ditolak: ' + err.message;
        btn.disabled = false;
      },
      { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
    );
  });
});

// Auto-refresh otomatis pesanan masuk dari APK Pelanggan (tidak mengganggu saat sedang edit status/resi)
setInterval(() => {
  const active = document.activeElement;
  if (active && ['INPUT', 'SELECT', 'TEXTAREA'].includes(active.tagName)) return;
  window.location.reload();
}, 10000);
</script>
@endpush
