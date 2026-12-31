@extends('admin.layout')
@section('title', 'Saldo & Tarik Dana')
@section('page_title', 'Saldo & Tarik Dana — ' . $store->name)

@section('content')
<div class="alert alert-info shadow-sm mb-3">
  <i class="fas fa-user-shield mr-1"></i>
  <b>Alur Penarikan Dana Aman:</b> Setiap pengajuan penarikan dari toko akan berstatus <b>Menunggu Verifikasi Admin</b> dan <b>wajib dikonfirmasi / ditransfer oleh Admin</b> di menu <i>Penarikan Dana Toko</i>. Jika ditolak, saldo otomatis dikembalikan ke toko.
</div>
<div class="row mb-3">
  <div class="col-lg-3 col-6">
    <div class="small-box bg-success">
      <div class="inner">
        <h3>Rp {{ number_format($wallet['available_balance'], 0, ',', '.') }}</h3>
        <p>Saldo Siap Ditarik</p>
      </div>
      <div class="icon"><i class="fas fa-wallet"></i></div>
    </div>
  </div>
  <div class="col-lg-3 col-6">
    <div class="small-box bg-danger">
      <div class="inner">
        <h3>Rp {{ number_format($wallet['total_sales'], 0, ',', '.') }}</h3>
        <p>Total Penjualan Lunas</p>
      </div>
      <div class="icon"><i class="fas fa-coins"></i></div>
    </div>
  </div>
  <div class="col-lg-3 col-6">
    <div class="small-box bg-warning">
      <div class="inner">
        <h3>Rp {{ number_format($wallet['withdrawn_reserved'], 0, ',', '.') }}</h3>
        <p>Menunggu Transfer Admin</p>
      </div>
      <div class="icon"><i class="fas fa-hourglass-half"></i></div>
    </div>
  </div>
  <div class="col-lg-3 col-6">
    <div class="small-box bg-info">
      <div class="inner">
        <h3>Rp {{ number_format($wallet['withdrawn_paid'], 0, ',', '.') }}</h3>
        <p>Sudah Ditransfer</p>
      </div>
      <div class="icon"><i class="fas fa-check-double"></i></div>
    </div>
  </div>
</div>

<div class="row">
  <!-- Form Tarik Dana -->
  <div class="col-lg-6">
    <div class="card shadow-sm card-success card-outline">
      <div class="card-header">
        <h3 class="card-title font-weight-bold"><i class="fas fa-money-bill-wave text-success mr-1"></i> Ajukan Penarikan Dana</h3>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.withdrawals.store') }}">
          @csrf
          <div class="form-group">
            <label>Nominal Penarikan (Rp)</label>
            <div class="input-group">
              <div class="input-group-prepend"><span class="input-group-text font-weight-bold">Rp</span></div>
              <input id="wdAmount" name="amount" type="number" min="10000" max="{{ $wallet['available_balance'] }}" value="{{ old('amount') }}" class="form-control" placeholder="Minimal 10000" required>
              <div class="input-group-append">
                <button type="button" class="btn btn-outline-success" id="btnTarikSemua" {{ $wallet['available_balance'] < 10000 ? 'disabled' : '' }}>Tarik Semua</button>
              </div>
            </div>
            <small class="text-muted">Saldo tersedia: <b>Rp {{ number_format($wallet['available_balance'], 0, ',', '.') }}</b> • Min. penarikan Rp 10.000 (dihitung dari subtotal produk pesanan lunas).</small>
          </div>

          <div class="row">
            <div class="col-md-5 form-group">
              <label>Bank / E-Wallet</label>
              <input name="bank_name" value="{{ old('bank_name', $store->bank_name) }}" class="form-control" placeholder="BCA / BNI / Mandiri / DANA" required>
            </div>
            <div class="col-md-7 form-group">
              <label>Nomor Rekening / E-Wallet</label>
              <input name="account_number" value="{{ old('account_number', $store->bank_account_number) }}" class="form-control" placeholder="1234567890" required>
            </div>
          </div>

          <div class="form-group">
            <label>Nama Pemilik Rekening</label>
            <div class="input-group">
              <input id="wdHolder" name="account_holder" value="{{ old('account_holder', $store->bank_account_holder) }}" class="form-control" placeholder="Sesuai buku tabungan / akun e-wallet" required>
              <div class="input-group-append">
                <button type="button" id="btnValidateBank" class="btn btn-outline-info">
                  <i class="fas fa-shield-check"></i> Cek Rekening
                </button>
              </div>
            </div>
            <small id="validateBankMsg" class="d-block mt-1"></small>
          </div>

          <div class="form-group">
            <label>Catatan (Opsional)</label>
            <input name="seller_note" value="{{ old('seller_note') }}" class="form-control" placeholder="Misal: Tarik hasil penjualan minggu ini">
          </div>

          <button type="submit" class="btn btn-success btn-block font-weight-bold" {{ $wallet['available_balance'] < 10000 ? 'disabled' : '' }}>
            <i class="fas fa-paper-plane mr-1"></i> Kirim Permintaan Tarik Dana
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Form Simpan Rekening Default -->
  <div class="col-lg-6">
    <div class="card shadow-sm card-danger card-outline">
      <div class="card-header">
        <h3 class="card-title font-weight-bold"><i class="fas fa-building-columns text-danger mr-1"></i> Rekening Utama Toko</h3>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.withdrawals.bank') }}">
          @csrf @method('PUT')
          <div class="form-group">
            <label>Bank / E-Wallet Tujuan</label>
            <select name="bank_name" class="form-control" required>
              @php $banks = ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'BTN', 'DANA', 'OVO', 'GoPay', 'ShopeePay']; @endphp
              <option value="">-- Pilih Bank / E-Wallet --</option>
              @foreach($banks as $b)
                <option value="{{ $b }}" {{ ($store->bank_name ?? '') === $b ? 'selected' : '' }}>{{ $b }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group">
            <label>Nomor Rekening / No. HP E-Wallet</label>
            <input name="bank_account_number" value="{{ old('bank_account_number', $store->bank_account_number) }}" class="form-control" placeholder="Contoh: 8012345678" required>
          </div>
          <div class="form-group">
            <label>Atas Nama</label>
            <input name="bank_account_holder" value="{{ old('bank_account_holder', $store->bank_account_holder) }}" class="form-control" placeholder="Nama pemilik rekening" required>
          </div>
          <button type="submit" class="btn btn-grozi btn-block font-weight-bold">
            <i class="fas fa-save mr-1"></i> Simpan Rekening Toko
          </button>
        </form>

        <div class="mt-3 p-3 bg-light rounded text-sm">
          <div class="font-weight-bold mb-1"><i class="fas fa-circle-info text-info mr-1"></i> Rincian Pendapatan Toko</div>
          <div class="d-flex justify-content-between"><span>Pesanan Lunas (Selesai):</span><b>Rp {{ number_format($wallet['completed_sales'], 0, ',', '.') }}</b></div>
          <div class="d-flex justify-content-between"><span>Pesanan Lunas (Diproses/Dikirim):</span><b>Rp {{ number_format($wallet['in_progress_sales'], 0, ',', '.') }}</b></div>
          <div class="d-flex justify-content-between"><span>Menunggu Pembayaran Pelanggan:</span><b>Rp {{ number_format($wallet['pending_payment_sales'], 0, ',', '.') }}</b></div>
          <div class="d-flex justify-content-between text-muted"><span>Ongkir (diteruskan ke ekspedisi):</span><span>Rp {{ number_format($wallet['total_shipping'], 0, ',', '.') }}</span></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Riwayat Penarikan -->
<div class="card shadow-sm mt-2">
  <div class="card-header bg-white">
    <h3 class="card-title font-weight-bold"><i class="fas fa-history text-danger mr-1"></i> Riwayat Penarikan Dana Toko</h3>
  </div>
  <div class="card-body table-responsive p-0">
    <table class="table table-hover mb-0">
      <thead class="bg-light">
        <tr>
          <th>Kode</th>
          <th>Tanggal</th>
          <th>Rekening Tujuan</th>
          <th>Nominal</th>
          <th>Status</th>
          <th>Ref. Transfer / Catatan Admin</th>
        </tr>
      </thead>
      <tbody>
        @forelse($withdrawals as $wd)
          <tr>
            <td><code>{{ $wd->withdrawal_code }}</code></td>
            <td>{{ $wd->created_at?->format('d M Y H:i') }}</td>
            <td><b>{{ $wd->bank_name }}</b> — {{ $wd->account_number }}<br><small class="text-muted">a.n {{ $wd->account_holder }}</small></td>
            <td class="font-weight-bold text-success">Rp {{ number_format($wd->amount, 0, ',', '.') }}</td>
            <td>
              <span class="badge badge-{{ $wd->status_badge }}">{{ $wd->status_label }}</span>
              @if(in_array($wd->status, ['pending', 'approved'], true))
                <div class="text-xs text-muted mt-1"><i class="fas fa-clock mr-1"></i> Menunggu konfirmasi Admin</div>
              @endif
            </td>
            <td>
              @if($wd->transfer_reference)<div><code>{{ $wd->transfer_reference }}</code></div>@endif
              @if($wd->admin_note)<small class="text-muted">{{ $wd->admin_note }}</small>@endif
              @if(!$wd->transfer_reference && !$wd->admin_note)<small class="text-muted">{{ $wd->seller_note ?: '-' }}</small>@endif
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat penarikan dana.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('btnTarikSemua')?.addEventListener('click', () => {
  document.getElementById('wdAmount').value = '{{ $wallet['available_balance'] }}';
});

document.getElementById('btnValidateBank')?.addEventListener('click', async () => {
  const bank = document.querySelector('input[name="bank_name"]').value.trim();
  const acct = document.querySelector('input[name="account_number"]').value.trim();
  const holder = document.getElementById('wdHolder').value.trim();
  const msgEl = document.getElementById('validateBankMsg');
  if (!bank || !acct) {
    msgEl.className = 'd-block mt-1 text-danger';
    msgEl.textContent = 'Isi Nama Bank dan Nomor Rekening terlebih dahulu.';
    return;
  }
  msgEl.className = 'd-block mt-1 text-muted';
  msgEl.textContent = 'Memvalidasi rekening ke Gateway...';
  try {
    const res = await fetch('{{ route('admin.withdrawals.validate') }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
      },
      body: JSON.stringify({ bank_name: bank, account_number: acct, account_holder: holder })
    });
    const d = await res.json();
    if (d.valid) {
      if (d.account_name) document.getElementById('wdHolder').value = d.account_name;
      msgEl.className = 'd-block mt-1 text-success font-weight-bold';
      msgEl.textContent = '✓ ' + (d.message || 'Rekening valid.');
    } else {
      msgEl.className = 'd-block mt-1 text-danger';
      msgEl.textContent = '✗ ' + (d.message || 'Rekening tidak valid.');
    }
  } catch (e) {
    msgEl.className = 'd-block mt-1 text-danger';
    msgEl.textContent = 'Gagal menghubungi server validasi.';
  }
});

// Auto-refresh otomatis riwayat penarikan & saldo toko (tanpa mengganggu saat mengetik)
setInterval(() => {
  const active = document.activeElement;
  if (active && ['INPUT', 'SELECT', 'TEXTAREA'].includes(active.tagName)) return;
  window.location.reload();
}, 10000);
</script>
@endpush
