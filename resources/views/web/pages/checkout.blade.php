@extends('web.layouts.app')
@section('title', 'Checkout & Pembayaran | Grozi')

@section('content')
<section class="section-grozi">
  <div class="container-grozi">
    <h1 class="section-title" style="margin-bottom:24px;">Checkout &amp; Pembayaran Sandbox</h1>

    <form method="POST" action="{{ route('web.checkout.process') }}" class="layout-2col">
      @csrf
      <input type="hidden" id="subtotalValue" value="{{ $subtotal }}">
      <input type="hidden" id="totalWeightInput" value="{{ $totalWeight }}">
      <input type="hidden" id="shippingCostInput" value="{{ $defaultShipping }}">
      <input type="hidden" id="latInput" name="shipping_latitude" value="{{ old('shipping_latitude', $savedAddress?->latitude ?? '-7.79558') }}">
      <input type="hidden" id="lngInput" name="shipping_longitude" value="{{ old('shipping_longitude', $savedAddress?->longitude ?? '110.36949') }}">

      <div style="display:grid;gap:20px;">
        <div class="card-grozi">
          <h3 style="margin:0 0 16px;"><i class="fas fa-map-location-dot" style="color:#e82727;"></i> Data Penerima &amp; Lokasi</h3>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div class="form-group-g">
              <label>Nama Penerima</label>
              <input name="customer_name" class="input-g" value="{{ old('customer_name', $savedAddress?->recipient_name ?? auth()->user()->name) }}" required>
            </div>
            <div class="form-group-g">
              <label>No. HP / WhatsApp</label>
              <input name="customer_phone" class="input-g" value="{{ old('customer_phone', $savedAddress?->phone ?? auth()->user()->phone) }}" placeholder="081234567890" required>
            </div>
          </div>

          <div class="form-group-g">
            <label>Kota Tujuan (RajaOngkir)</label>
            <select id="checkoutCity" name="destination_city_id" class="select-g">
              @foreach($cities as $city)
                <option value="{{ $city['city_id'] }}" {{ old('destination_city_id', $savedAddress?->city_id) == $city['city_id'] ? 'selected' : '' }}>{{ $city['city_name'] }} — {{ $city['province'] }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-group-g">
            <label>Alamat Lengkap Pengiriman</label>
            <textarea name="shipping_address" id="addressText" rows="2" class="textarea-g" placeholder="Jl. Melati No. 17..." required>{{ old('shipping_address', $savedAddress?->full_address) }}</textarea>
          </div>

          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
            <span style="font-size:0.82rem;font-weight:700;color:#475569;">Klik peta atau tombol GPS untuk mengisi alamat asli Anda otomatis:</span>
            <button type="button" id="btnWebGps" class="btn-g btn-g-primary btn-g-sm">
              <i class="fas fa-location-crosshairs"></i> Gunakan Lokasi Terkini (GPS)
            </button>
          </div>
          <small id="gpsStatusMsg" style="display:block;color:#64748b;margin-bottom:8px;font-size:0.78rem;"></small>
          <div id="checkoutMap" style="height:260px;border-radius:12px;border:1px solid #e2e8f0;"></div>
        </div>

        <div class="card-grozi">
          <h3 style="margin:0 0 16px;"><i class="fas fa-truck-fast" style="color:#e82727;"></i> Ekspedisi &amp; Metode Pembayaran</h3>
          <div class="form-group-g">
            <label>Pilih Kurir / Ekspedisi</label>
            <select id="checkoutCourier" name="courier_code" class="select-g">
              <option value="jne">JNE Express</option>
              <option value="instant">Grozi Instant (30-60 menit)</option>
              <option value="jnt">J&amp;T Express</option>
              <option value="sicepat">SiCepat</option>
              <option value="pos">POS Indonesia</option>
              <option value="tiki">TIKI</option>
            </select>
            <small id="courierMetaLabel" style="color:#64748b;display:block;margin-top:6px;">Menghitung ongkir otomatis via REST API...</small>
          </div>

          <div class="form-group-g">
            <label>Metode Pembayaran (Midtrans Sandbox / COD)</label>
            <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;">
              <label style="border:1.5px solid #e2e8f0;border-radius:12px;padding:12px;cursor:pointer;display:flex;gap:8px;align-items:center;">
                <input type="radio" name="payment_method" value="qris" checked> <span><b>QRIS (Midtrans)</b></span>
              </label>
              <label style="border:1.5px solid #e2e8f0;border-radius:12px;padding:12px;cursor:pointer;display:flex;gap:8px;align-items:center;">
                <input type="radio" name="payment_method" value="bank"> <span><b>Transfer VA</b></span>
              </label>
              <label style="border:1.5px solid #e2e8f0;border-radius:12px;padding:12px;cursor:pointer;display:flex;gap:8px;align-items:center;">
                <input type="radio" name="payment_method" value="ewallet"> <span><b>E-Wallet</b></span>
              </label>
              <label style="border:1.5px solid #e2e8f0;border-radius:12px;padding:12px;cursor:pointer;display:flex;gap:8px;align-items:center;">
                <input type="radio" name="payment_method" value="cod"> <span><b>COD (Bayar di Tempat)</b></span>
              </label>
            </div>
          </div>

          <div class="form-group-g" style="margin-bottom:0;">
            <label>Catatan (Opsional)</label>
            <input name="notes" class="input-g" placeholder="Misal: Titip di pos satpam">
          </div>
        </div>
      </div>

      <aside class="card-grozi">
        <h3 style="margin:0 0 14px;">Ringkasan Pesanan</h3>
        <div style="display:grid;gap:10px;padding-bottom:14px;border-bottom:1px solid #e2e8f0;margin-bottom:14px;">
          @foreach($items as $ci)
            <div style="display:flex;justify-content:space-between;font-size:0.88rem;">
              <span>{{ $ci->product->name ?? '-' }} <span style="color:#64748b;">({{ $ci->qty }}x)</span></span>
              <b>Rp {{ number_format(($ci->product->price ?? 0) * $ci->qty, 0, ',', '.') }}</b>
            </div>
          @endforeach
        </div>

        <div style="display:grid;gap:8px;font-size:0.9rem;margin-bottom:18px;">
          <div style="display:flex;justify-content:space-between;">
            <span style="color:#64748b;">Subtotal Produk</span>
            <b>Rp {{ number_format($subtotal, 0, ',', '.') }}</b>
          </div>
          <div style="display:flex;justify-content:space-between;">
            <span style="color:#64748b;">Ongkos Kirim</span>
            <b id="shippingCostLabel">Rp {{ number_format($defaultShipping, 0, ',', '.') }}</b>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:1.15rem;padding-top:10px;border-top:1px solid #e2e8f0;">
            <b>Total Bayar</b>
            <b id="grandTotalLabel" style="color:#e82727;">Rp {{ number_format($subtotal + $defaultShipping, 0, ',', '.') }}</b>
          </div>
        </div>

        <button type="submit" class="btn-g btn-g-primary btn-g-block">
          <i class="fas fa-lock"></i> Buat Pesanan &amp; Bayar Sekarang
        </button>
      </aside>
    </form>
  </div>
</section>
@endsection

@push('scripts')
<script>
  const map = L.map('checkoutMap').setView([-7.79558, 110.36949], 13);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
  let marker = L.marker([-7.79558, 110.36949]).addTo(map);
  const gpsStatus = document.getElementById('gpsStatusMsg');
  const citySelectEl = document.getElementById('checkoutCity');

  async function applyCoordinatesAndFillAddress(lat, lng, zoomTo = false) {
    marker.setLatLng([lat, lng]);
    if (zoomTo) map.setView([lat, lng], 17);
    document.getElementById('latInput').value = lat.toFixed(6);
    document.getElementById('lngInput').value = lng.toFixed(6);
    if (gpsStatus) gpsStatus.textContent = 'Mencari alamat lengkap otomatis dari titik koordinat...';

    try {
      const r = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1&accept-language=id`);
      const d = await r.json();
      if (d.display_name) {
        document.getElementById('addressText').value = d.display_name;
      }
      const detectedCity = ((d.address?.city || d.address?.county || d.address?.town || d.address?.state || '') + '').toLowerCase();
      if (citySelectEl && detectedCity) {
        for (const opt of citySelectEl.options) {
          const optText = opt.text.toLowerCase();
          if (optText.includes(detectedCity) || (detectedCity.includes('yogyakarta') && opt.value === '501')) {
            citySelectEl.value = opt.value;
            citySelectEl.dispatchEvent(new Event('change'));
            break;
          }
        }
      }
      if (gpsStatus) {
        gpsStatus.style.color = '#15803d';
        gpsStatus.textContent = `Alamat otomatis terisi (${lat.toFixed(5)}, ${lng.toFixed(5)})`;
      }
    } catch (_) {
      if (gpsStatus) {
        gpsStatus.style.color = '#b91c1c';
        gpsStatus.textContent = 'Titik peta tersimpan, silakan lengkapi detail alamat jika diperlukan.';
      }
    }
  }

  map.on('click', (e) => applyCoordinatesAndFillAddress(e.latlng.lat, e.latlng.lng, false));

  document.getElementById('btnWebGps')?.addEventListener('click', () => {
    if (!navigator.geolocation) {
      if (gpsStatus) { gpsStatus.style.color = '#b91c1c'; gpsStatus.textContent = 'Browser Anda tidak mendukung GPS Geolocation.'; }
      return;
    }
    const btn = document.getElementById('btnWebGps');
    btn.disabled = true;
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mendeteksi GPS...';
    navigator.geolocation.getCurrentPosition(
      async (pos) => {
        await applyCoordinatesAndFillAddress(pos.coords.latitude, pos.coords.longitude, true);
        btn.disabled = false;
        btn.innerHTML = orig;
      },
      (err) => {
        if (gpsStatus) {
          gpsStatus.style.color = '#b91c1c';
          gpsStatus.textContent = 'Izin GPS ditolak atau gagal (' + err.message + '). Silakan izinkan lokasi di browser.';
        }
        btn.disabled = false;
        btn.innerHTML = orig;
      },
      { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
    );
  });
</script>
@endpush
