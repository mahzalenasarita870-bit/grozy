@extends('admin.layout')
@php $isSuperAdmin = (auth()->user()->role ?? '') === 'admin'; @endphp
@section('title', $isSuperAdmin ? 'Dashboard Admin Terpadu' : 'Dashboard Toko Saya')
@section('page_title', $isSuperAdmin ? 'Dashboard Admin Terpadu (Pelanggan & Penjual)' : 'Dashboard ' . ($activeStore->name ?? 'Toko Saya'))

@section('content')
@if($isSuperAdmin)
  <!-- KPI Cards Row -->
  <div class="row">
    <div class="col-xl-3 col-md-6">
      <a href="{{ route('admin.orders') }}" class="kpi-card kpi-red">
        <div class="kpi-label">Total Pesanan (Semua APK)</div>
        <div class="kpi-val">{{ $stats['orders'] }}</div>
        <div class="kpi-sub">{{ $stats['pending_orders'] }} sedang diproses / menunggu</div>
        <div class="kpi-ico"><i class="fas fa-receipt"></i></div>
      </a>
    </div>
    <div class="col-xl-3 col-md-6">
      <a href="{{ route('admin.payments') }}" class="kpi-card kpi-green">
        <div class="kpi-label">Pendapatan Terverifikasi</div>
        <div class="kpi-val">Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</div>
        <div class="kpi-sub">Midtrans Sandbox Settlement</div>
        <div class="kpi-ico"><i class="fas fa-coins"></i></div>
      </a>
    </div>
    <div class="col-xl-3 col-md-6">
      <a href="{{ route('admin.stores') }}" class="kpi-card kpi-blue">
        <div class="kpi-label">Toko &amp; Katalog Aktif</div>
        <div class="kpi-val">{{ $stats['stores'] }} Toko</div>
        <div class="kpi-sub">{{ $stats['products'] }} produk • {{ $stats['categories'] }} kategori</div>
        <div class="kpi-ico"><i class="fas fa-store"></i></div>
      </a>
    </div>
    <div class="col-xl-3 col-md-6">
      <a href="{{ route('admin.users') }}" class="kpi-card kpi-slate">
        <div class="kpi-label">Pengguna Terdaftar</div>
        <div class="kpi-val">{{ $stats['users'] }} Akun</div>
        <div class="kpi-sub">{{ $stats['customers'] }} pelanggan • {{ $stats['sellers'] }} penjual</div>
        <div class="kpi-ico"><i class="fas fa-users"></i></div>
      </a>
    </div>
  </div>

  <!-- Connected Architecture Strip -->
  <div class="card mb-4" style="background:linear-gradient(135deg,#fff 0%,#FFF5F5 100%);">
    <div class="card-body py-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:12px;">
      <div class="d-flex align-items-center flex-wrap" style="gap:10px;">
        <span class="badge badge-danger px-3 py-2" style="border-radius:99px;"><i class="fas fa-mobile-screen mr-1"></i> APK Pelanggan</span>
        <i class="fas fa-arrows-left-right text-muted"></i>
        <span class="badge badge-dark px-3 py-2" style="border-radius:99px;"><i class="fas fa-database mr-1"></i> MySQL ({{ $stats['db_driver'] }}) + Firebase</span>
        <i class="fas fa-arrows-left-right text-muted"></i>
        <span class="badge badge-info px-3 py-2" style="border-radius:99px;"><i class="fas fa-store mr-1"></i> APK Penjual</span>
        <i class="fas fa-arrows-left-right text-muted"></i>
        <span class="badge badge-success px-3 py-2" style="border-radius:99px;"><i class="fas fa-shield-alt mr-1"></i> Web Admin</span>
      </div>
      <div class="d-flex" style="gap:8px;">
        <a href="{{ route('admin.firebase.sync') }}" class="btn btn-sm btn-warning font-weight-bold" style="border-radius:10px;">
          <i class="fas fa-fire mr-1"></i> Konversi DB ↔ Firebase
        </a>
        <a href="{{ route('admin.payouts') }}" class="btn btn-sm btn-success font-weight-bold" style="border-radius:10px;">
          <i class="fas fa-money-bill-transfer mr-1"></i> Tarik Dana ({{ $stats['pending_payouts_count'] }})
        </a>
      </div>
    </div>
  </div>

  <!-- Orders & Charts Row -->
  <div class="row">
    <div class="col-lg-7">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-receipt text-danger mr-1"></i> Pesanan Terbaru (Semua Pelanggan &amp; Toko)</h3>
          <a href="{{ route('admin.orders') }}" class="btn btn-xs btn-grozi ml-auto">Kelola Semua</a>
        </div>
        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Pelanggan</th>
                <th>Toko</th>
                <th>Total</th>
                <th>Bayar</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse($recentOrders as $order)
                <tr>
                  <td><b class="text-danger">#{{ $order->order_code }}</b></td>
                  <td>{{ $order->customer_name }}<br><small class="text-muted">{{ $order->customer_email ?: '-' }}</small></td>
                  <td><span class="badge badge-light border">{{ $order->store->name ?? '-' }}</span></td>
                  <td class="font-weight-bold">Rp {{ number_format($order->total_price, 0, ',', '.') }}</td>
                  <td>
                    <span class="badge badge-{{ $order->payment_status === 'paid' ? 'success' : 'warning' }}" style="border-radius:99px;padding:4px 9px;">
                      {{ strtoupper($order->payment_status) }}
                    </span>
                  </td>
                  <td><span class="badge badge-grozi">{{ $order->status }}</span></td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center text-muted py-5">
                    <i class="fas fa-inbox fa-2x mb-2 text-black-50 d-block"></i>
                    Pesanan sudah dikosongkan — siap untuk transaksi baru dari APK Pelanggan atau Web!
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card h-100">
        <div class="card-header">
          <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-chart-bar text-danger mr-1"></i> Distribusi Produk per Toko</h3>
        </div>
        <div class="card-body">
          <canvas id="storeChart" height="220"></canvas>
        </div>
      </div>
    </div>
  </div>
@else
  <!-- Seller View -->
  <div class="row">
    <div class="col-xl-3 col-md-6">
      <a href="{{ route('admin.withdrawals') }}" class="kpi-card kpi-green">
        <div class="kpi-label">Saldo Siap Ditarik</div>
        <div class="kpi-val">Rp {{ number_format($stats['available_balance'], 0, ',', '.') }}</div>
        <div class="kpi-sub">Klik untuk cairkan ke rekening</div>
        <div class="kpi-ico"><i class="fas fa-wallet"></i></div>
      </a>
    </div>
    <div class="col-xl-3 col-md-6">
      <a href="{{ route('admin.orders') }}" class="kpi-card kpi-red">
        <div class="kpi-label">Total Penjualan Lunas</div>
        <div class="kpi-val">Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</div>
        <div class="kpi-sub">Khusus {{ $activeStore->name ?? 'toko Anda' }}</div>
        <div class="kpi-ico"><i class="fas fa-coins"></i></div>
      </a>
    </div>
    <div class="col-xl-3 col-md-6">
      <a href="{{ route('admin.orders') }}" class="kpi-card kpi-blue">
        <div class="kpi-label">Pesanan Toko</div>
        <div class="kpi-val">{{ $stats['orders'] }}</div>
        <div class="kpi-sub">{{ $stats['pending_orders'] }} menunggu konfirmasi</div>
        <div class="kpi-ico"><i class="fas fa-receipt"></i></div>
      </a>
    </div>
    <div class="col-xl-3 col-md-6">
      <a href="{{ route('admin.withdrawals') }}" class="kpi-card kpi-amber">
        <div class="kpi-label">Sudah Ditarik / Proses</div>
        <div class="kpi-val">Rp {{ number_format($stats['withdrawn_total'], 0, ',', '.') }}</div>
        <div class="kpi-sub">Riwayat pencairan dana</div>
        <div class="kpi-ico"><i class="fas fa-money-bill-transfer"></i></div>
      </a>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-clock text-danger mr-1"></i> Penjualan Terbaru Toko Saya</h3>
          <a href="{{ route('admin.orders') }}" class="btn btn-xs btn-grozi ml-auto">Lihat Semua</a>
        </div>
        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr><th>Kode</th><th>Pelanggan</th><th>Hasil Toko</th><th>Bayar</th><th>Status</th></tr>
            </thead>
            <tbody>
              @forelse($recentOrders as $order)
                <tr>
                  <td><b class="text-danger">#{{ $order->order_code }}</b></td>
                  <td>{{ $order->customer_name }}</td>
                  <td class="font-weight-bold">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                  <td><span class="badge badge-{{ $order->payment_status === 'paid' ? 'success' : 'warning' }}">{{ strtoupper($order->payment_status) }}</span></td>
                  <td><span class="badge badge-grozi">{{ $order->status }}</span></td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-5">Belum ada penjualan di toko ini.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-wallet text-success mr-1"></i> Ringkasan Saldo Toko</h3>
          <a href="{{ route('admin.withdrawals') }}" class="btn btn-xs btn-success ml-auto" style="border-radius:8px;">Tarik Dana</a>
        </div>
        <div class="card-body">
          <div class="d-flex justify-content-between mb-2"><span class="text-muted">Penjualan Lunas (Selesai)</span><b>Rp {{ number_format($wallet['completed_sales'] ?? 0, 0, ',', '.') }}</b></div>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted">Penjualan Lunas (Diproses/Dikirim)</span><b>Rp {{ number_format($wallet['in_progress_sales'] ?? 0, 0, ',', '.') }}</b></div>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted">Menunggu Transfer</span><b class="text-warning">Rp {{ number_format($wallet['withdrawn_reserved'] ?? 0, 0, ',', '.') }}</b></div>
          <div class="d-flex justify-content-between mb-3"><span class="text-muted">Sudah Ditransfer</span><b class="text-success">Rp {{ number_format($wallet['withdrawn_paid'] ?? 0, 0, ',', '.') }}</b></div>
          <hr>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="font-weight-bold">Saldo Siap Ditarik</span>
            <span class="h4 font-weight-bold text-success mb-0">Rp {{ number_format($wallet['available_balance'] ?? 0, 0, ',', '.') }}</span>
          </div>
          <a href="{{ route('admin.withdrawals') }}" class="btn btn-success btn-block font-weight-bold py-2" style="border-radius:10px;">
            <i class="fas fa-money-bill-wave mr-1"></i> Tarik Hasil Penjualan ke Rekening
          </a>
        </div>
      </div>
    </div>
  </div>
@endif
@endsection

@if($isSuperAdmin)
@push('scripts')
<script>
const ctx = document.getElementById('storeChart');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: {!! json_encode($topStores->pluck('name')) !!},
    datasets: [{
      label: 'Jumlah Produk',
      data: {!! json_encode($topStores->pluck('products_count')) !!},
      backgroundColor: '#E82727',
      borderRadius: 8
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, grid: { color: '#F1F5F9' } }, x: { grid: { display: false } } }
  }
});
</script>
@endpush
@endif
