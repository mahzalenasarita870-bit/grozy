<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Simulator Pembayaran Midtrans | Grozi</title>
  <link rel="stylesheet" href="{{ asset('vendor/adminlte/adminlte.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
</head>
<body class="bg-light py-5">
<div class="container" style="max-width:520px;">
  <div class="card shadow border-0">
    <div class="card-header text-white text-center" style="background:#E82727;">
      <h4 class="mb-0 font-weight-bold"><i class="fas fa-shield-alt mr-1"></i> Grozi Midtrans Sandbox Simulator</h4>
    </div>
    <div class="card-body">
      @if(session('success'))
        <div class="alert alert-success"><i class="fas fa-check-circle mr-1"></i> {{ session('success') }}</div>
      @endif
      <p class="mb-1 text-muted text-sm">Order ID Gateway:</p>
      <h5><code>{{ $payment->gateway_order_id }}</code></h5>
      <hr>
      <div class="d-flex justify-content-between mb-2">
        <span>Total Pembayaran</span>
        <b class="text-danger">Rp {{ number_format($payment->gross_amount, 0, ',', '.') }}</b>
      </div>
      <div class="d-flex justify-content-between mb-3">
        <span>Status</span>
        <span class="badge badge-{{ $payment->transaction_status === 'settlement' ? 'success' : 'warning' }}">{{ strtoupper($payment->transaction_status) }}</span>
      </div>
      @if($payment->transaction_status !== 'settlement')
        <form method="POST" action="{{ route('payment.simulator.pay', $payment->gateway_order_id) }}">
          @csrf
          <button class="btn btn-success btn-block btn-lg"><i class="fas fa-qrcode mr-1"></i> Bayar Sekarang (QRIS Demo)</button>
        </form>
      @else
        <div class="text-center text-success font-weight-bold py-2"><i class="fas fa-check-double fa-2x mb-2"></i><br>Pembayaran Selesai! Anda boleh kembali ke aplikasi Grozi.</div>
      @endif
    </div>
  </div>
</div>
</body>
</html>
