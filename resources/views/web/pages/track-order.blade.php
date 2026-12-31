@extends('web.layouts.app')
@section('title', 'Lacak Pesanan Real-Time | Grozi')

@section('content')
<section class="section-grozi">
  <div class="container-grozi" style="max-width:960px;">
    <div class="card-grozi" style="text-align:center;margin-bottom:24px;">
      <div class="section-eyebrow">Live Tracking &amp; Google Maps</div>
      <h1 class="section-title" style="margin-bottom:10px;">Lacak Pesanan &amp; Lokasi Kurir Real-Time</h1>
      <p style="color:#64748b;margin-bottom:20px;">Masukkan kode pesanan (contoh: <code>GZ-1046</code>) atau nomor resi (<code>JNE001046ID</code>).</p>

      <form method="GET" action="{{ route('web.track') }}" style="display:flex;gap:10px;max-width:540px;margin:0 auto;">
        <input name="kode" value="{{ $code }}" class="input-g" placeholder="Masukkan kode pesanan / resi..." required>
        <button class="btn-g btn-g-primary"><i class="fas fa-search"></i> Lacak</button>
      </form>
    </div>

    @if($code !== '')
      @if($order)
        <div class="card-grozi" style="margin-bottom:20px;">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding-bottom:14px;border-bottom:1px solid #e2e8f0;margin-bottom:16px;">
            <div>
              <div style="font-size:0.8rem;color:#64748b;">Kode Pesanan</div>
              <h2 style="margin:0;color:#e82727;">#{{ $order->order_code }}</h2>
              <small style="color:#64748b;">Toko: <b>{{ $order->store->name ?? 'Grozi' }}</b></small>
            </div>
            <div style="text-align:right;display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
              <span class="badge-g {{ $order->payment_status === 'paid' ? 'badge-paid' : 'badge-pending' }}">
                Bayar: {{ strtoupper($order->payment_status) }}
              </span>
              <span id="liveOrderStatus" class="badge-g badge-blue">{{ $order->status }}</span>
            </div>
          </div>

          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;font-size:0.9rem;margin-bottom:18px;">
            <div><span style="color:#64748b;">Penerima:</span><br><b>{{ $order->customer_name }}</b></div>
            <div><span style="color:#64748b;">Ekspedisi:</span><br><b>{{ strtoupper($order->courier_code) }} {{ $order->courier_service }}</b></div>
            <div><span style="color:#64748b;">No. Resi:</span><br><code>{{ $order->tracking_number ?: 'Belum diterbitkan' }}</code></div>
            <div><span style="color:#64748b;">Jarak &amp; Estimasi:</span><br><b id="liveEtaText" style="color:#15803d;">Menghitung jarak...</b></div>
            <div><span style="color:#64748b;">Total Pembayaran:</span><br><b style="color:#e82727;">Rp {{ number_format($order->total_price, 0, ',', '.') }}</b></div>
            <div><span style="color:#64748b;">Update GPS Kurir:</span><br><b id="liveUpdatedText">{{ $order->courier_location_updated_at?->diffForHumans() ?? 'Menunggu sinyal GPS kurir' }}</b></div>
          </div>

          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
            <span style="font-size:0.84rem;color:#475569;font-weight:700;">
              <i class="fas fa-satellite-dish" style="color:#e82727;"></i> Peta Tracking Real-Time (auto-update setiap 4 detik)
            </span>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <button type="button" id="btnTrackMyGps" class="btn-g btn-g-dark btn-g-sm">
                <i class="fas fa-location-crosshairs"></i> Lokasi Asli Saya (GPS)
              </button>
              <a id="btnOpenGoogleMapsRoute" href="#" target="_blank" class="btn-g btn-g-primary btn-g-sm">
                <i class="fas fa-route"></i> Rute di Google Maps
              </a>
            </div>
          </div>

          <small id="myGpsStatus" style="display:block;color:#64748b;margin-bottom:8px;font-size:0.8rem;"></small>
          <div id="liveTrackMap" style="height:340px;border-radius:14px;border:1px solid #e2e8f0;margin-bottom:18px;"></div>

          <h4 style="margin:0 0 10px;">Alamat Pengiriman</h4>
          <p style="margin:0 0 16px;font-size:0.9rem;color:#334155;">{{ $order->shipping_address }}</p>

          <h4 style="margin:0 0 10px;">Item Pesanan</h4>
          <div style="display:grid;gap:8px;">
            @foreach($order->items as $it)
              <div style="display:flex;justify-content:space-between;font-size:0.88rem;padding:8px 12px;background:#f8fafc;border-radius:8px;">
                <span>{{ $it->product_name }} ({{ $it->qty }}x)</span>
                <b>Rp {{ number_format($it->subtotal, 0, ',', '.') }}</b>
              </div>
            @endforeach
          </div>
        </div>
      @else
        <div class="alert-g alert-g-error">
          <i class="fas fa-circle-xmark"></i>
          <span>Pesanan atau resi <b>{{ $code }}</b> tidak ditemukan di database.</span>
        </div>
      @endif
    @endif
  </div>
</section>
@endsection

@if($order)
@push('scripts')
<script>
  const trackOrderId = {{ $order->id }};
  const trackMap = L.map('liveTrackMap').setView([
    {{ $order->shipping_latitude ?? $order->store?->latitude ?? -7.79558 }},
    {{ $order->shipping_longitude ?? $order->store?->longitude ?? 110.36949 }}
  ], 13);

  const streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(trackMap);
  const satLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: '© Esri Satellite' });
  L.control.layers({ 'Peta Jalan': streetLayer, 'Satelit': satLayer }).addTo(trackMap);

  let storeMarker = null;
  let destMarker = null;
  let courierMarker = null;
  let userMarker = null;
  let routeLine = null;
  let firstFit = true;

  const storeIcon = L.divIcon({ html: '<div style="background:#0f172a;color:#fff;width:32px;height:32px;border-radius:50%;display:grid;place-items:center;border:2px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.3);"><i class="fas fa-store"></i></div>', className: '', iconSize: [32, 32], iconAnchor: [16, 16] });
  const destIcon = L.divIcon({ html: '<div style="background:#e82727;color:#fff;width:32px;height:32px;border-radius:50%;display:grid;place-items:center;border:2px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.3);"><i class="fas fa-house"></i></div>', className: '', iconSize: [32, 32], iconAnchor: [16, 16] });
  const courierIcon = L.divIcon({ html: '<div style="background:#15803d;color:#fff;width:36px;height:36px;border-radius:50%;display:grid;place-items:center;border:2px solid #fff;box-shadow:0 3px 10px rgba(21,128,61,.45);"><i class="fas fa-motorcycle"></i></div>', className: '', iconSize: [36, 36], iconAnchor: [18, 18] });

  async function refreshLiveTracking() {
    try {
      const r = await fetch(`/api/v1/orders/${trackOrderId}/tracking`, { headers: { 'Accept': 'application/json' } });
      const json = await r.json();
      if (!json.success || !json.data) return;
      const d = json.data;

      document.getElementById('liveOrderStatus').textContent = d.status || '-';
      document.getElementById('liveEtaText').textContent = d.distance_km != null
        ? `${d.distance_km} km • ± ${d.eta_minutes} menit`
        : 'Koordinat tujuan belum lengkap';
      document.getElementById('liveUpdatedText').textContent = d.courier_live?.updated_human || 'Menunggu sinyal GPS kurir';

      const routeBtn = document.getElementById('btnOpenGoogleMapsRoute');
      if (d.google_maps_route_url) {
        routeBtn.href = d.google_maps_route_url;
        routeBtn.style.display = 'inline-flex';
      } else if (d.google_maps_destination_url) {
        routeBtn.href = d.google_maps_destination_url;
        routeBtn.style.display = 'inline-flex';
      }

      const pts = [];
      if (d.store?.latitude && d.store?.longitude) {
        const ll = [d.store.latitude, d.store.longitude];
        pts.push(ll);
        if (!storeMarker) storeMarker = L.marker(ll, { icon: storeIcon }).addTo(trackMap).bindPopup(`<b>Toko: ${d.store.name}</b><br>${d.store.address || ''}`);
        else storeMarker.setLatLng(ll);
      }

      if (d.destination?.latitude && d.destination?.longitude) {
        const ll = [d.destination.latitude, d.destination.longitude];
        pts.push(ll);
        if (!destMarker) destMarker = L.marker(ll, { icon: destIcon }).addTo(trackMap).bindPopup(`<b>Tujuan: ${d.destination.customer_name}</b><br>${d.destination.address || ''}`);
        else destMarker.setLatLng(ll);
      }

      if (d.courier_live?.latitude && d.courier_live?.longitude) {
        const ll = [d.courier_live.latitude, d.courier_live.longitude];
        pts.push(ll);
        if (!courierMarker) courierMarker = L.marker(ll, { icon: courierIcon }).addTo(trackMap).bindPopup(`<b>Posisi Kurir Live</b><br>${d.courier_live.updated_human || 'Baru saja'}`);
        else courierMarker.setLatLng(ll);
      }

      const activePt = (d.courier_live?.latitude && d.courier_live?.longitude)
        ? [d.courier_live.latitude, d.courier_live.longitude]
        : (d.store?.latitude && d.store?.longitude ? [d.store.latitude, d.store.longitude] : null);
      const destPt = (d.destination?.latitude && d.destination?.longitude)
        ? [d.destination.latitude, d.destination.longitude]
        : null;

      if (activePt && destPt) {
        if (routeLine) routeLine.setLatLngs([activePt, destPt]);
        else routeLine = L.polyline([activePt, destPt], { color: '#e82727', weight: 4, dashArray: '8 8' }).addTo(trackMap);
      }

      if (firstFit && pts.length > 0) {
        firstFit = false;
        if (pts.length === 1) trackMap.setView(pts[0], 15);
        else trackMap.fitBounds(pts, { padding: [45, 45] });
      }
    } catch (_) {}
  }

  document.getElementById('btnTrackMyGps')?.addEventListener('click', () => {
    const statusEl = document.getElementById('myGpsStatus');
    if (!navigator.geolocation) {
      statusEl.textContent = 'Browser tidak mendukung GPS.';
      return;
    }
    statusEl.textContent = 'Mengambil koordinat GPS asli dari perangkat Anda...';
    navigator.geolocation.getCurrentPosition(
      async (pos) => {
        const lat = pos.coords.latitude;
        const lng = pos.coords.longitude;
        if (!userMarker) {
          userMarker = L.circleMarker([lat, lng], { radius: 9, color: '#2563eb', fillColor: '#3b82f6', fillOpacity: 0.9 }).addTo(trackMap)
            .bindPopup(`<b>Lokasi GPS Asli Anda</b><br>${lat.toFixed(6)}, ${lng.toFixed(6)}`);
        } else {
          userMarker.setLatLng([lat, lng]);
        }
        trackMap.setView([lat, lng], 16);
        userMarker.openPopup();
        statusEl.style.color = '#15803d';
        statusEl.textContent = `GPS asli terdeteksi (akurasi ±${Math.round(pos.coords.accuracy)} m): ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
      },
      (err) => {
        statusEl.style.color = '#b91c1c';
        statusEl.textContent = 'Izin GPS ditolak atau gagal: ' + err.message;
      },
      { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
    );
  });

  refreshLiveTracking();
  setInterval(refreshLiveTracking, 4000);
</script>
@endpush
@endif
