@extends('admin.layout')
@section('title', 'Pembayaran')
@section('page_title', 'Transaksi Pembayaran (Midtrans Snap)')

@section('content')
<div class="alert alert-info">
  <i class="fas fa-info-circle mr-1"></i>
  Endpoint Webhook Midtrans: <code>{{ url('/api/v1/payments/webhook') }}</code> •
  Status Server Key: <b>{{ config('grozi.midtrans.server_key') ? 'Configured (Live/Sandbox)' : 'Demo Simulator Mode' }}</b>
</div>
<div class="card shadow-sm">
  <div class="card-body table-responsive p-0">
    <table class="table table-hover mb-0">
      <thead class="bg-light">
        <tr><th>Gateway Order ID</th><th>Pesanan</th><th>Tipe</th><th>Nominal</th><th>Status</th><th>Waktu Bayar</th><th>Link Bayar</th></tr>
      </thead>
      <tbody>
        @forelse($payments as $p)
          <tr>
            <td><code>{{ $p->gateway_order_id }}</code></td>
            <td>#{{ $p->order->order_code ?? '-' }}</td>
            <td>{{ strtoupper($p->payment_type ?: 'SNAP') }}</td>
            <td class="font-weight-bold">Rp {{ number_format($p->gross_amount, 0, ',', '.') }}</td>
            <td><span class="badge badge-{{ in_array($p->transaction_status, ['settlement','capture','paid']) ? 'success' : 'warning' }}">{{ strtoupper($p->transaction_status) }}</span></td>
            <td>{{ $p->paid_at ? $p->paid_at->format('d M Y H:i') : '-' }}</td>
            <td>
              @if($p->redirect_url)
                <a href="{{ $p->redirect_url }}" target="_blank" class="btn btn-xs btn-outline-primary">Buka Link</a>
              @else - @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi pembayaran.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
