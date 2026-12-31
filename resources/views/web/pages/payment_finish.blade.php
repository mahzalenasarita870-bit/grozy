<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kembali ke Aplikasi Grozi</title>
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/adminlte/adminlte.min.css') }}">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;padding:20px;">
  @php
    $intentUrl = 'intent://payment-finish?order_code=' . urlencode($orderCode)
        . '&status=' . urlencode($txStatus)
        . '#Intent;scheme=grozi;package=com.example.applikasi_pelanggan;end';
  @endphp
  <div class="card shadow border-0 text-center" style="max-width:440px;width:100%;border-radius:16px;overflow:hidden;">
    <div class="card-header text-white py-4" style="background:{{ $isPendingOrError ? '#D97706' : '#15803D' }};">
      <i class="fas {{ $isPendingOrError ? 'fa-clock' : 'fa-check-circle' }} fa-3x mb-2"></i>
      <h4 class="mb-0 font-weight-bold">
        {{ $isPendingOrError ? 'Status Pembayaran Diperiksa' : 'Pembayaran Selesai!' }}
      </h4>
      @if($orderCode !== '')
        <small>Pesanan #{{ $orderCode }}</small>
      @endif
    </div>
    <div class="card-body p-4">
      <p class="text-muted mb-3">
        Anda sedang diarahkan kembali secara otomatis ke aplikasi <b>Grozi</b>.
        Jika belum berpindah otomatis, tekan tombol di bawah.
      </p>
      <a id="btnOpenApp" href="{{ $intentUrl }}" class="btn btn-danger btn-lg btn-block font-weight-bold mb-2" style="background:#E82727;border:none;border-radius:10px;">
        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Aplikasi Grozi
      </a>
      <a href="{{ $deepLink }}" class="btn btn-outline-secondary btn-sm btn-block" style="border-radius:8px;">
        Buka via Deep Link (Alternatif)
      </a>
    </div>
  </div>
  <script>
    (function () {
      var intentUrl = @json($intentUrl);
      var deepLink = @json($deepLink);
      var isAndroid = /Android/i.test(navigator.userAgent || '');
      try {
        window.location.replace(isAndroid ? intentUrl : deepLink);
      } catch (e) {
        try { window.location.href = deepLink; } catch (_) {}
      }
      setTimeout(function () {
        var btn = document.getElementById('btnOpenApp');
        if (btn) btn.click();
      }, 700);
    })();
  </script>
</body>
</html>
