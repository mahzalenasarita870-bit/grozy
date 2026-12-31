@extends('web.layouts.app')
@section('title', 'Pembayaran Midtrans #' . $order->order_code . ' | Grozi')

@section('content')
<section class="section-grozi">
  <div class="container-grozi" style="max-width:640px;">
    <div class="card-grozi">
      <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e2e8f0;padding-bottom:14px;margin-bottom:16px;">
        <div>
          <div style="font-size:0.8rem;color:#64748b;">Kode Pesanan</div>
          <h2 style="margin:0;color:#e82727;">#{{ $order->order_code }}</h2>
        </div>
        <span id="livePayBadge" class="badge-g {{ $order->payment_status === 'paid' ? 'badge-paid' : 'badge-pending' }}">
          {{ strtoupper($order->payment_status) }}
        </span>
      </div>

      <div style="display:grid;gap:8px;font-size:0.9rem;margin-bottom:16px;">
        @foreach($order->items as $it)
          <div style="display:flex;justify-content:space-between;">
            <span>{{ $it->product_name }} ({{ $it->qty }}x)</span>
            <b>Rp {{ number_format($it->subtotal, 0, ',', '.') }}</b>
          </div>
        @endforeach
        <div style="display:flex;justify-content:space-between;">
          <span style="color:#64748b;">Ongkir ({{ strtoupper($order->courier_code) }} {{ $order->courier_service }})</span>
          <b>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</b>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:1.2rem;padding-top:10px;border-top:1px solid #e2e8f0;">
          <b>Total Pembayaran</b>
          <b style="color:#e82727;">Rp {{ number_format($order->total_price, 0, ',', '.') }}</b>
        </div>
      </div>

      @php $isCodOrder = str_contains(strtolower((string) $order->payment_method), 'cod'); @endphp
      @if($isCodOrder)
        <div class="alert-g alert-g-success" style="flex-direction:column;align-items:flex-start;gap:6px;">
          <div><i class="fas fa-hand-holding-dollar"></i> <b>Pesanan COD (Bayar di Tempat) Berhasil Dibuat!</b></div>
          <small style="font-weight:500;">
            Pesanan Anda sedang diproses penjual. Silakan siapkan uang tunai sebesar
            <b>Rp {{ number_format($order->total_price, 0, ',', '.') }}</b> saat kurir tiba di alamat tujuan.
          </small>
        </div>
        <a href="{{ route('web.account') }}" class="btn-g btn-g-primary btn-g-block">Lihat Riwayat Pesanan</a>
      @else
        @if(!$hasMidtransKey)
          <div class="alert-g alert-g-info" style="flex-direction:column;align-items:flex-start;">
            <div><i class="fas fa-key"></i> <b>Kunci Midtrans Sandbox Belum Diisi di `.env`</b></div>
            <small style="font-weight:500;">
              Untuk popup pembayaran <b>Midtrans Snap Asli</b> (QRIS, BCA/BNI/Mandiri VA, GoPay), isi
              <code>MIDTRANS_SERVER_KEY</code> &amp; <code>MIDTRANS_CLIENT_KEY</code> dari
              <a href="https://dashboard.sandbox.midtrans.com" target="_blank" style="text-decoration:underline;color:#0369a1;">dashboard.sandbox.midtrans.com</a>
              di file <code>backend-laravel/.env</code>.
            </small>
          </div>
        @endif

        @if($order->payment_status === 'paid')
          <div class="alert-g alert-g-success">
            <i class="fas fa-check-circle"></i>
            <span>Pembayaran telah terverifikasi LUNAS! Pesanan Anda sedang diproses.</span>
          </div>
          <a href="{{ route('web.account') }}" class="btn-g btn-g-primary btn-g-block">Lihat Riwayat Pesanan</a>
        @else
          @if($hasMidtransKey && $order->payment?->snap_token)
            <button type="button" id="btnPayMidtransSnap" class="btn-g btn-g-primary btn-g-block" style="margin-bottom:10px;">
              <i class="fas fa-lock"></i> Bayar Sekarang via Midtrans Snap Asli
            </button>
          @endif

          @if($order->payment?->redirect_url)
            <a href="{{ $order->payment->redirect_url }}" target="_blank" class="btn-g btn-g-outline btn-g-block" style="margin-bottom:10px;">
              <i class="fas fa-external-link-alt"></i>
              {{ $hasMidtransKey ? 'Buka Halaman Pembayaran Midtrans' : 'Buka Sandbox Payment Gateway' }}
            </a>
          @endif

          <button type="button" id="btnCheckPayStatus" class="btn-g btn-g-dark btn-g-block">
            <i class="fas fa-sync"></i> Cek Status Pembayaran Otomatis
          </button>
          <small id="payStatusHint" style="display:block;text-align:center;color:#64748b;margin-top:8px;">
            Halaman otomatis memeriksa status ke Midtrans setiap 4 detik.
          </small>
        @endif
      @endif
    </div>
  </div>
</section>
@endsection

@push('scripts')
@if($hasMidtransKey && $clientKey)
  <script src="{{ $snapJsUrl }}" data-client-key="{{ $clientKey }}"></script>
@endif
<script>
  const orderId = {{ $order->id }};
  const snapToken = @json($order->payment?->snap_token);
  const badge = document.getElementById('livePayBadge');
  const hint = document.getElementById('payStatusHint');

  async function checkGatewayStatus() {
    try {
      const r = await fetch(`/api/v1/payments/${orderId}/status`, { headers: { 'Accept': 'application/json' } });
      const d = await r.json();
      const st = (d?.data?.payment_status || 'pending').toUpperCase();
      if (badge) badge.textContent = st;
      if (st === 'PAID') {
        if (hint) hint.textContent = 'Pembayaran LUNAS! Memuat ulang...';
        window.location.reload();
      }
    } catch (_) {}
  }

  document.getElementById('btnCheckPayStatus')?.addEventListener('click', checkGatewayStatus);

  document.getElementById('btnPayMidtransSnap')?.addEventListener('click', () => {
    if (window.snap && snapToken) {
      window.snap.pay(snapToken, {
        onSuccess: checkGatewayStatus,
        onPending: checkGatewayStatus,
        onError: () => groziToast('Pembayaran gagal atau dibatalkan.'),
      });
    }
  });

  if (@json($order->payment_status) !== 'paid') {
    setInterval(checkGatewayStatus, 4000);
  }
</script>
@endpush
