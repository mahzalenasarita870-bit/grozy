@extends('web.layouts.app')
@section('title', 'Akun Saya | Grozi')

@section('content')
<section class="section-grozi">
  <div class="container-grozi">
    <div class="layout-2col">
      <div>
        <h1 class="section-title" style="margin-bottom:18px;">Riwayat Pesanan Saya</h1>
        @forelse($orders as $order)
          <div class="card-grozi" style="margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
              <div>
                <b style="color:#e82727;">#{{ $order->order_code }}</b>
                <span style="color:#64748b;font-size:0.82rem;"> • {{ $order->created_at?->format('d M Y H:i') }}</span>
              </div>
              <div style="display:flex;gap:6px;">
                <span class="badge-g {{ $order->payment_status === 'paid' ? 'badge-paid' : 'badge-pending' }}">
                  {{ strtoupper($order->payment_status) }}
                </span>
                <span class="badge-g badge-blue">{{ $order->status }}</span>
              </div>
            </div>
            <div style="font-size:0.88rem;color:#334155;margin-bottom:10px;">
              @foreach($order->items as $it)
                <div>{{ $it->product_name }} ({{ $it->qty }}x) — Rp {{ number_format($it->subtotal, 0, ',', '.') }}</div>
              @endforeach
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-top:10px;border-top:1px solid #e2e8f0;">
              <b style="color:#e82727;">Total: Rp {{ number_format($order->total_price, 0, ',', '.') }}</b>
              <div style="display:flex;gap:8px;">
                @if($order->payment && $order->payment_status !== 'paid')
                  <a href="{{ route('web.payment', $order) }}" class="btn-g btn-g-primary btn-g-sm">Bayar Sekarang</a>
                @endif
                <a href="{{ route('web.track', ['kode' => $order->order_code]) }}" class="btn-g btn-g-outline btn-g-sm">Lacak</a>
              </div>
            </div>
          </div>
        @empty
          <div class="card-grozi" style="text-align:center;padding:40px;">
            <p style="color:#64748b;">Anda belum memiliki pesanan.</p>
            <a href="{{ route('web.catalog') }}" class="btn-g btn-g-primary">Belanja Sekarang</a>
          </div>
        @endforelse
      </div>

      <aside class="card-grozi">
        <div class="store-avatar" style="background:linear-gradient(135deg,#e82727,#fb7185);"><i class="fas fa-user"></i></div>
        <h3 style="margin:0 0 4px;">{{ $user->name }}</h3>
        <div style="font-size:0.86rem;color:#64748b;margin-bottom:12px;">{{ $user->email }}</div>
        <div style="display:grid;gap:6px;font-size:0.84rem;margin-bottom:18px;">
          <div>No. HP: <b>{{ $user->phone ?: '-' }}</b></div>
          <div>Role: <span class="badge-g badge-red">{{ strtoupper($user->role) }}</span></div>
          <div>Provider: <b>{{ strtoupper($user->auth_provider) }}</b></div>
        </div>
        @if($user->role === 'admin')
          <a href="{{ route('admin.dashboard') }}" class="btn-g btn-g-dark btn-g-block" style="margin-bottom:8px;">
            <i class="fas fa-tachometer-alt"></i> Buka Admin Dashboard
          </a>
        @endif
        <form method="POST" action="{{ route('web.logout') }}">
          @csrf
          <button class="btn-g btn-g-outline btn-g-block"><i class="fas fa-sign-out-alt"></i> Keluar</button>
        </form>
      </aside>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
// Auto-refresh otomatis agar pesanan dari APK Pelanggan / update status Penjual langsung terlihat di Web
setInterval(() => {
  window.location.reload();
}, 12000);
</script>
@endpush
