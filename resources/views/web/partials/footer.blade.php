<footer class="footer-grozi">
  <div class="container-grozi">
    <div class="footer-grid">
      <div>
        <div class="brand-grozi" style="color:#fff;margin-bottom:12px;">
          <img src="{{ asset('images/brand/logo.png') }}" alt="Grozi" style="width:40px;height:40px;object-fit:contain;border-radius:10px;">
          <span>GROZI</span>
        </div>
        <p style="font-size:0.88rem;line-height:1.65;color:#94a3b8;margin:0 0 14px;">
          Marketplace bahan makanan segar modern yang menghubungkan <strong>Aplikasi Pelanggan</strong>,
          <strong>Aplikasi Toko Penjual</strong>, dan <strong>Web Storefront</strong>
          dalam 1 Firebase, 1 Backend Laravel, &amp; 1 Database MySQL.
        </p>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <span class="badge-g" style="background:#1e293b;color:#4ade80;">Laravel {{ app()->version() }}</span>
          <span class="badge-g" style="background:#1e293b;color:#38bdf8;">MySQL / TiDB</span>
          <span class="badge-g" style="background:#1e293b;color:#fbbf24;">Firebase FCM</span>
        </div>
      </div>

      <div>
        <h4 class="footer-title">Navigasi</h4>
        <ul class="footer-links">
          <li><a href="{{ route('web.home') }}">Beranda</a></li>
          <li><a href="{{ route('web.catalog') }}">Katalog Produk</a></li>
          <li><a href="{{ route('web.stores') }}">Daftar Toko Mitra</a></li>
          <li><a href="{{ route('web.track') }}">Lacak Pesanan</a></li>
        </ul>
      </div>

      <div>
        <h4 class="footer-title">Akun &amp; Sistem</h4>
        <ul class="footer-links">
          <li><a href="{{ route('web.login') }}">Login Pelanggan</a></li>
          <li><a href="{{ route('web.register') }}">Daftar Akun Baru</a></li>
          <li><a href="{{ route('admin.login') }}">Login Toko Penjual</a></li>
          <li><a href="{{ url('/api/v1/health') }}" target="_blank">Status REST API</a></li>
        </ul>
      </div>

      <div>
        <h4 class="footer-title">Integrasi Pihak Ketiga</h4>
        <ul class="footer-links" style="color:#94a3b8;">
          <li><i class="fas fa-credit-card" style="width:18px;color:#fca5a5;"></i> Midtrans Sandbox (QRIS / VA / E-Wallet)</li>
          <li><i class="fas fa-map-marked-alt" style="width:18px;color:#86efac;"></i> Google Maps &amp; GPS Picker</li>
          <li><i class="fas fa-shipping-fast" style="width:18px;color:#7dd3fc;"></i> RajaOngkir (JNE, J&amp;T, SiCepat, POS)</li>
          <li><i class="fas fa-bell" style="width:18px;color:#fcd34d;"></i> Firebase Auth &amp; Push Notification</li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <span>© {{ date('Y') }} <strong>GROZI Marketplace</strong> — Tugas UAS Pemrograman Mobile.</span>
      <span>Project Firebase: <code>{{ config('grozi.firebase.project_id') }}</code></span>
    </div>
  </div>
</footer>
