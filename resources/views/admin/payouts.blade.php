@extends('admin.layout')
@section('title', 'Penarikan Dana Toko')
@section('page_title', 'Verifikasi & Transfer Penarikan Dana Toko')

@section('content')
<div class="row mb-3">
  <div class="col-md-4">
    <div class="small-box bg-warning">
      <div class="inner">
        <h3>{{ $summary['pending_count'] }}</h3>
        <p>Menunggu Transfer (Rp {{ number_format($summary['pending_amount'], 0, ',', '.') }})</p>
      </div>
      <div class="icon"><i class="fas fa-hourglass-half"></i></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="small-box bg-success">
      <div class="inner">
        <h3>Rp {{ number_format($summary['paid_amount'], 0, ',', '.') }}</h3>
        <p>Sudah Ditransfer ({{ $summary['paid_count'] }} transaksi)</p>
      </div>
      <div class="icon"><i class="fas fa-check-double"></i></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="small-box bg-danger">
      <div class="inner">
        <h3>{{ $summary['rejected_count'] }}</h3>
        <p>Ditolak (Saldo Dikembalikan ke Toko)</p>
      </div>
      <div class="icon"><i class="fas fa-ban"></i></div>
    </div>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-header bg-white">
    <h3 class="card-title font-weight-bold"><i class="fas fa-money-bill-transfer text-danger mr-1"></i> Daftar Pengajuan Tarik Dana Semua Toko</h3>
  </div>
  <div class="card-body table-responsive p-0">
    <table class="table table-hover mb-0">
      <thead class="bg-light">
        <tr>
          <th>Kode</th>
          <th>Toko / Penjual</th>
          <th>Rekening Tujuan</th>
          <th>Nominal</th>
          <th>Status</th>
          <th style="min-width:250px;">Tindakan Admin</th>
        </tr>
      </thead>
      <tbody>
        @forelse($withdrawals as $wd)
          <tr>
            <td>
              <code>{{ $wd->withdrawal_code }}</code><br>
              <small class="text-muted">{{ $wd->created_at?->format('d M Y H:i') }}</small>
            </td>
            <td>
              <b>{{ $wd->store->name ?? '-' }}</b><br>
              <small class="text-muted">{{ $wd->user->email ?? $wd->store?->owner?->email ?? '-' }}</small>
              @if($wd->seller_note)<br><small class="text-info">"{{ $wd->seller_note }}"</small>@endif
            </td>
            <td>
              <b>{{ $wd->bank_name }}</b> — {{ $wd->account_number }}<br>
              <small class="text-muted">a.n {{ $wd->account_holder }}</small>
            </td>
            <td class="font-weight-bold text-danger">Rp {{ number_format($wd->amount, 0, ',', '.') }}</td>
            <td>
              <span class="badge badge-{{ $wd->status_badge }}">{{ $wd->status_label }}</span>
              @if($wd->transfer_reference)<br><code class="text-xs">{{ $wd->transfer_reference }}</code>@endif
              <div class="mt-1">
                <a href="{{ route('payout.simulator', $wd->withdrawal_code) }}" class="btn btn-xs btn-outline-success">
                  <i class="fas fa-external-link-alt mr-1"></i> Gateway
                </a>
              </div>
            </td>
            <td>
              <form method="POST" action="{{ route('admin.payouts.status', $wd) }}">
                @csrf
                <select name="status" class="form-control form-control-sm mb-1">
                  <option value="pending" {{ $wd->status === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                  <option value="approved" {{ $wd->status === 'approved' ? 'selected' : '' }}>Disetujui (Antre Transfer)</option>
                  <option value="paid" {{ $wd->status === 'paid' ? 'selected' : '' }}>Sudah Ditransfer (Lunas)</option>
                  <option value="rejected" {{ $wd->status === 'rejected' ? 'selected' : '' }}>Tolak (Kembalikan Saldo)</option>
                </select>
                <input name="transfer_reference" value="{{ $wd->transfer_reference }}" class="form-control form-control-sm mb-1" placeholder="No. Ref Transfer / Bukti">
                <input name="admin_note" value="{{ $wd->admin_note }}" class="form-control form-control-sm mb-1" placeholder="Catatan admin (opsional)">
                <button class="btn btn-xs btn-grozi btn-block"><i class="fas fa-check mr-1"></i> Simpan Status &amp; Kirim FCM</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada permintaan penarikan dana dari toko mana pun.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection

@push('scripts')
<script>
setInterval(() => {
  const active = document.activeElement;
  if (active && ['INPUT', 'SELECT', 'TEXTAREA'].includes(active.tagName)) return;
  window.location.reload();
}, 10000);
</script>
@endpush
