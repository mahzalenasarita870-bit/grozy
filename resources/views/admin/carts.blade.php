@extends('admin.layout')
@section('title', 'Keranjang')
@section('page_title', 'Manajemen Keranjang Pelanggan (Carts)')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
  <small class="text-muted"><i class="fas fa-satellite-dish text-success mr-1"></i> Auto-Sync aktif: data keranjang APK Pelanggan diperbarui otomatis setiap 8 detik.</small>
  <button type="button" class="btn btn-xs btn-outline-danger" onclick="window.location.reload()" style="border-radius:8px;">
    <i class="fas fa-sync-alt mr-1"></i> Refresh Sekarang
  </button>
</div>
<div class="card shadow-sm">
  <div class="card-body table-responsive p-0">
    <table class="table table-hover mb-0">
      <thead class="bg-light">
        <tr>
          <th>ID</th>
          <th>Pelanggan</th>
          <th>Produk</th>
          <th>Toko</th>
          <th>Harga Satuan</th>
          <th>Qty</th>
          <th>Subtotal</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse($carts as $cart)
          <tr>
            <td>{{ $cart->id }}</td>
            <td><b>{{ $cart->user->name ?? '-' }}</b><br><small class="text-muted">{{ $cart->user->email ?? '' }}</small></td>
            <td class="font-weight-bold">{{ $cart->product->name ?? '-' }}</td>
            <td>{{ $cart->product->store->name ?? '-' }}</td>
            <td>Rp {{ number_format($cart->product->price ?? 0, 0, ',', '.') }}</td>
            <td style="max-width:120px;">
              <form method="POST" action="{{ route('admin.carts.update', $cart) }}" class="d-flex">
                @csrf @method('PUT')
                <input name="qty" type="number" min="1" value="{{ $cart->qty }}" class="form-control form-control-sm mr-1" style="width:65px;">
                <button class="btn btn-xs btn-outline-primary"><i class="fas fa-check"></i></button>
              </form>
            </td>
            <td class="font-weight-bold text-danger">Rp {{ number_format(($cart->product->price ?? 0) * $cart->qty, 0, ',', '.') }}</td>
            <td>
              <span class="badge badge-{{ $cart->is_selected ? 'success' : 'secondary' }}">
                {{ $cart->is_selected ? 'Dipilih' : 'Tidak' }}
              </span>
            </td>
            <td>
              <form method="POST" action="{{ route('admin.carts.delete', $cart) }}" onsubmit="return confirm('Hapus item keranjang ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="9" class="text-center text-muted py-4">Keranjang masih kosong.</td></tr>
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
}, 8000);
</script>
@endpush
