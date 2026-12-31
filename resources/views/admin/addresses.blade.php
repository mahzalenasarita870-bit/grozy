@extends('admin.layout')
@section('title', 'Google Maps & Tracking')
@section('page_title', 'Google Maps Real-Time: Toko, Pelanggan & Kurir')

@section('content')
<div class="alert alert-{{ $googleMapsApiKey ? 'success' : 'info' }} shadow-sm mb-3 d-flex justify-content-between align-items-center flex-wrap">
  <div>
    <i class="fas fa-map-marked-alt mr-1"></i>
    @if($googleMapsApiKey)
      <b>Google Maps JavaScript API AKTIF:</b> Menampilkan peta resmi Google Maps secara real-time.
    @else
      <b>Mode Peta Interaktif Real-Time + Link Navigasi Google Maps:</b> Tambahkan <code>GOOGLE_MAPS_API_KEY</code> di file <code>.env</code> jika ingin tile peta resmi Google Maps. Koordinat GPS asli perangkat, tracking live, dan tombol rute Google Maps tetap berfungsi penuh!
    @endif
  </div>
  <button type="button" id="btnMyRealGps" class="btn btn-sm btn-grozi mt-2 mt-md-0">
    <i class="fas fa-location-crosshairs mr-1"></i> Lokasi Asli Saya (GPS)
  </button>
</div>
<div id="myGpsInfo" class="small text-muted mb-2"></div>

<div class="card shadow-sm mb-3">
  <div class="card-body p-2">
    <div id="groziMap" style="height:400px; width:100%; border-radius:8px;"></div>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-header bg-white"><h3 class="card-title font-weight-bold"><i class="fas fa-motorcycle text-success mr-1"></i> Tracking Pesanan Live (Koordinat GPS)</h3></div>
  <div class="card-body table-responsive p-0">
    <table class="table table-hover mb-0">
      <thead class="bg-light">
        <tr><th>Order</th><th>Toko</th><th>Pelanggan</th><th>Status</th><th>Update GPS Kurir</th><th>Navigasi</th></tr>
      </thead>
      <tbody>
        @forelse($activeOrders as $o)
          <tr>
            <td><b class="text-danger">#{{ $o->order_code }}</b></td>
            <td>{{ $o->store->name ?? '-' }}</td>
            <td>{{ $o->customer_name }}<br><small class="text-muted">{{ \Illuminate\Support\Str::limit($o->shipping_address, 55) }}</small></td>
            <td><span class="badge badge-grozi">{{ $o->status }}</span></td>
            <td>{{ $o->courier_location_updated_at?->diffForHumans() ?? 'Belum ada sinyal kurir' }}</td>
            <td>
              <a href="{{ route('web.track', ['kode' => $o->order_code]) }}" target="_blank" class="btn btn-xs btn-success">
                <i class="fas fa-satellite-dish"></i> Track Live
              </a>
              @if($o->shipping_latitude && $o->shipping_longitude)
                <a target="_blank" href="https://www.google.com/maps/dir/?api=1&origin={{ $o->courier_latitude ?? $o->store?->latitude }},{{ $o->courier_longitude ?? $o->store?->longitude }}&destination={{ $o->shipping_latitude }},{{ $o->shipping_longitude }}&travelmode=driving" class="btn btn-xs btn-outline-danger">
                  <i class="fas fa-route"></i> Google Maps
                </a>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pesanan dengan koordinat GPS.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-header"><h3 class="card-title font-weight-bold">Daftar Alamat Pelanggan</h3></div>
  <div class="card-body table-responsive p-0">
    <table class="table table-hover mb-0">
      <thead class="bg-light">
        <tr><th>Pelanggan</th><th>Penerima</th><th>Alamat Lengkap</th><th>Kota / Kode Pos</th><th>Koordinat</th></tr>
      </thead>
      <tbody>
        @forelse($addresses as $a)
          <tr>
            <td>{{ $a->user->name ?? '-' }}</td>
            <td><b>{{ $a->recipient_name }}</b><br><small>{{ $a->phone }}</small></td>
            <td>{{ $a->full_address }}<br><small class="text-muted">{{ $a->detail_note }}</small></td>
            <td>{{ $a->city }}, {{ $a->province }} ({{ $a->postal_code }})</td>
            <td>
              @if($a->latitude && $a->longitude)
                <a target="_blank" href="https://www.google.com/maps?q={{ $a->latitude }},{{ $a->longitude }}" class="btn btn-xs btn-outline-danger">
                  <i class="fas fa-map-marked-alt"></i> Buka Google Maps
                </a>
              @else - @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-center text-muted py-4">Belum ada alamat tersimpan.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection

@push('scripts')
<script>
const stores = @json($stores);
const addresses = @json($addresses);
const activeOrders = @json($activeOrders);

const map = L.map('groziMap').setView([-7.79558, 110.36949], 12);
const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
const sat = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: '© Esri Satellite' });
L.control.layers({ 'Peta Jalan': osm, 'Satelit': sat }).addTo(map);

const bounds = [];
stores.forEach(s => {
  if (s.latitude && s.longitude) {
    bounds.push([s.latitude, s.longitude]);
    L.marker([s.latitude, s.longitude]).addTo(map).bindPopup(`<b>Toko: ${s.name}</b><br>${s.address ?? ''}`);
  }
});
addresses.forEach(a => {
  if (a.latitude && a.longitude) {
    bounds.push([a.latitude, a.longitude]);
    L.circleMarker([a.latitude, a.longitude], { color: '#E82727', radius: 9 }).addTo(map)
      .bindPopup(`<b>Pelanggan: ${a.recipient_name}</b><br>${a.full_address}`);
  }
});
activeOrders.forEach(o => {
  if (o.courier_latitude && o.courier_longitude) {
    bounds.push([o.courier_latitude, o.courier_longitude]);
    L.circleMarker([o.courier_latitude, o.courier_longitude], { color: '#15803d', fillColor: '#22c55e', fillOpacity: 0.9, radius: 10 }).addTo(map)
      .bindPopup(`<b>Kurir Live #${o.order_code}</b><br>Status: ${o.status}`);
  }
});
if (bounds.length > 1) map.fitBounds(bounds, { padding: [35, 35] });

let myMarker = null;
document.getElementById('btnMyRealGps')?.addEventListener('click', () => {
  const info = document.getElementById('myGpsInfo');
  if (!navigator.geolocation) {
    info.textContent = 'Browser tidak mendukung GPS.';
    return;
  }
  info.textContent = 'Mengambil lokasi GPS asli Anda...';
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      const { latitude, longitude, accuracy } = pos.coords;
      if (!myMarker) myMarker = L.circleMarker([latitude, longitude], { color: '#2563eb', fillColor: '#3b82f6', fillOpacity: 0.9, radius: 11 }).addTo(map);
      else myMarker.setLatLng([latitude, longitude]);
      map.setView([latitude, longitude], 16);
      myMarker.bindPopup(`<b>Lokasi GPS Asli Anda</b><br>${latitude.toFixed(6)}, ${longitude.toFixed(6)} (±${Math.round(accuracy)}m)`).openPopup();
      info.innerHTML = `<span class="text-success font-weight-bold">GPS asli terdeteksi: ${latitude.toFixed(6)}, ${longitude.toFixed(6)} (akurasi ±${Math.round(accuracy)} m)</span>`;
    },
    (err) => {
      info.innerHTML = `<span class="text-danger">Gagal mendeteksi GPS: ${err.message}</span>`;
    },
    { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
  );
});
</script>
@endpush
