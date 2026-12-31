<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Payout Gateway Sandbox | Grozi</title>
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/adminlte/adminlte.min.css') }}">
  <style>
    body { background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 55%, #f1f5f9 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .gw-card { max-width: 520px; width: 100%; border-radius: 16px; overflow: hidden; box-shadow: 0 18px 40px rgba(15,23,42,.12); }
    .gw-head { background: linear-gradient(135deg, #047857 0%, #10b981 100%); color: #fff; padding: 22px 24px; }
  </style>
</head>
<body>
  <div class="card gw-card border-0">
    <div class="gw-head">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="text-xs font-weight-bold text-uppercase" style="opacity:.85;">
            {{ $isLiveIris ? 'Midtrans Iris Disbursement Sandbox' : 'Grozi Disbursement Gateway (Sandbox Mode)' }}
          </div>
          <h4 class="font-weight-bold mb-1">Transfer Tarik Dana Toko</h4>
          <small style="opacity:.9;">Kode: <b>#{{ $withdrawal->withdrawal_code }}</b></small>
        </div>
        <span class="badge badge-light text-success px-2 py-1">
          <i class="fas fa-shield-alt"></i> {{ $isLiveIris ? 'IRIS LIVE' : 'SIMULATOR' }}
        </span>
      </div>
    </div>

    <div class="card-body p-4">
      @if(session('success'))
        <div class="alert alert-success text-sm"><i class="fas fa-check-circle mr-1"></i> {{ session('success') }}</div>
      @endif
      @if($errors->any())
        <div class="alert alert-danger text-sm">{{ $errors->first() }}</div>
      @endif

      <div class="bg-light rounded p-3 mb-3">
        <div class="d-flex justify-content-between mb-1">
          <span class="text-muted text-sm">Toko Pengaju</span>
          <b class="text-sm">{{ $withdrawal->store->name ?? '-' }}</b>
        </div>
        <div class="d-flex justify-content-between mb-1">
          <span class="text-muted text-sm">Bank / E-Wallet Tujuan</span>
          <b class="text-sm">{{ strtoupper($withdrawal->bank_name) }} — {{ $withdrawal->account_number }}</b>
        </div>
        <div class="d-flex justify-content-between mb-1">
          <span class="text-muted text-sm">Atas Nama</span>
          <b class="text-sm">{{ $withdrawal->account_holder }}</b>
        </div>
        <div class="d-flex justify-content-between mb-1">
          <span class="text-muted text-sm">Ref. Gateway</span>
          <code class="text-xs">{{ $withdrawal->gateway_reference ?? '-' }}</code>
        </div>
        <hr class="my-2">
        <div class="d-flex justify-content-between align-items-center">
          <span class="font-weight-bold">Nominal Transfer</span>
          <span class="h4 font-weight-bold text-success mb-0">Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</span>
        </div>
      </div>

      <div class="text-center mb-3">
        <span class="badge badge-{{ $withdrawal->status_badge }} px-3 py-2" style="font-size:.9rem;">
          Status: {{ $withdrawal->status_label }}
        </span>
        @if($withdrawal->gateway_status)
          <div class="text-xs text-muted mt-1">Gateway status: <code>{{ strtoupper($withdrawal->gateway_status) }}</code></div>
        @endif
      </div>

      @if($isLiveIris && $withdrawal->gateway_status === 'failed_create')
        <div class="alert alert-warning text-xs">
          <b>Respon Midtrans Iris Sandbox:</b>
          <pre class="mb-0 mt-1" style="white-space:pre-wrap;font-size:.72rem;">{{ json_encode($withdrawal->gateway_response, JSON_PRETTY_PRINT) }}</pre>
        </div>
      @endif

      @if(in_array($withdrawal->status, ['pending', 'approved'], true))
        @if($isLiveIris)
          <form method="POST" action="{{ route('payout.simulator.execute', $withdrawal->withdrawal_code) }}" class="mb-2">
            @csrf
            <input type="hidden" name="action" value="sync">
            <button type="submit" class="btn btn-success btn-block font-weight-bold py-2">
              <i class="fas fa-sync-alt mr-1"></i> Cek Status Live dari Midtrans Iris Sandbox
            </button>
          </form>
        @else
          <div class="alert alert-info text-xs mb-3">
            <i class="fas fa-info-circle mr-1"></i>
            <b>Mode Gateway Simulator:</b> Untuk mengirim instruksi transfer bank ke API <b>Midtrans Iris Sandbox</b> sungguhan, isi <code>MIDTRANS_IRIS_CREATOR_KEY</code> &amp; <code>MIDTRANS_IRIS_APPROVER_KEY</code> di file <code>.env</code>. Saat ini Anda dapat memproses eksekusi transfer di bawah untuk menguji alur penuh (auto-update saldo MySQL + notifikasi FCM).
          </div>
          <form method="POST" action="{{ route('payout.simulator.execute', $withdrawal->withdrawal_code) }}" class="mb-2">
            @csrf
            <input type="hidden" name="action" value="complete">
            <button type="submit" class="btn btn-success btn-block font-weight-bold py-2">
              <i class="fas fa-paper-plane mr-1"></i> Eksekusi Transfer ke Rekening (Settlement)
            </button>
          </form>
          <form method="POST" action="{{ route('payout.simulator.execute', $withdrawal->withdrawal_code) }}">
            @csrf
            <input type="hidden" name="action" value="reject">
            <button type="submit" class="btn btn-outline-danger btn-block btn-sm">
              <i class="fas fa-times mr-1"></i> Simulasikan Transfer Gagal (Kembalikan Saldo)
            </button>
          </form>
        @endif
      @else
        <div class="text-center text-muted text-sm mb-2">
          <i class="fas fa-check-circle text-{{ $withdrawal->status === 'paid' ? 'success' : 'danger' }} mr-1"></i>
          Transaksi selesai diproses pada {{ $withdrawal->processed_at?->format('d M Y H:i') ?? now()->format('d M Y H:i') }}.
          @if($withdrawal->transfer_reference)
            <br>No. Referensi: <code>{{ $withdrawal->transfer_reference }}</code>
          @endif
        </div>
      @endif

      <div class="text-center mt-3">
        <a href="{{ auth()->check() ? (auth()->user()->role === 'admin' ? route('admin.payouts') : route('admin.withdrawals')) : route('admin.login') }}" class="text-sm text-secondary">
          ← Kembali ke Panel Grozi
        </a>
      </div>
    </div>
  </div>
</body>
</html>
