@extends('admin.layout')
@section('title', 'Konversi & Sinkronisasi Firebase')
@section('page_title', 'Konversi Database MySQL ↔ Firebase Firestore')

@section('content')
<div class="alert alert-{{ $status['reachable'] ? 'success' : 'warning' }} shadow-sm">
  <i class="fas fa-fire mr-1"></i>
  Project Firebase: <code>{{ $status['project_id'] }}</code> •
  Status Koneksi REST API Firestore:
  <b>{{ $status['reachable'] ? 'TERHUBUNG LIVE' : 'PERLU PERIKSA (' . $status['error'] . ')' }}</b>
</div>

<div class="row mb-3">
  <div class="col-md-6">
    <div class="card card-outline card-danger shadow-sm h-100">
      <div class="card-header">
        <h3 class="card-title font-weight-bold"><i class="fas fa-cloud-upload-alt text-danger mr-1"></i> Konversi MySQL → Firebase Firestore</h3>
      </div>
      <div class="card-body">
        <p class="text-sm text-muted">
          Mengonversi &amp; menyalin seluruh data dari database MySQL (<code>grozi_db</code>) ke koleksi Firebase Firestore:
          <b>stores</b>, <b>categories</b>, <b>products</b>, <b>users</b>, <b>orders</b> (lengkap dengan titik koordinat GPS), dan <b>payouts</b>.
        </p>
        <form method="POST" action="{{ route('admin.firebase.export') }}">
          @csrf
          <button type="submit" class="btn btn-grozi btn-block font-weight-bold py-2">
            <i class="fas fa-sync-alt mr-1"></i> Ekspor &amp; Sinkronkan Semua ke Firebase
          </button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card card-outline card-info shadow-sm h-100">
      <div class="card-header">
        <h3 class="card-title font-weight-bold"><i class="fas fa-cloud-download-alt text-info mr-1"></i> Impor Firebase Firestore → MySQL</h3>
      </div>
      <div class="card-body">
        <p class="text-sm text-muted">
          Menarik akun pengguna asli (beserta <code>fcmToken</code>) dan pesanan pelanggan dari Firebase Firestore (APK Pelanggan &amp; Penjual) masuk otomatis ke database MySQL tanpa duplikat.
        </p>
        <form method="POST" action="{{ route('admin.firebase.import') }}">
          @csrf
          <button type="submit" class="btn btn-info btn-block font-weight-bold py-2">
            <i class="fas fa-database mr-1"></i> Impor Data Firebase ke MySQL
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-header bg-white">
    <h3 class="card-title font-weight-bold"><i class="fas fa-table mr-1 text-danger"></i> Perbandingan Jumlah Data (MySQL vs Firebase Firestore)</h3>
  </div>
  <div class="card-body table-responsive p-0">
    <table class="table table-hover mb-0">
      <thead class="bg-light">
        <tr>
          <th>Koleksi / Tabel</th>
          <th class="text-center">Database MySQL</th>
          <th class="text-center">Firebase Firestore</th>
          <th class="text-center">Status Sinkron</th>
        </tr>
      </thead>
      <tbody>
        @foreach(['users' => 'Pengguna (users)', 'stores' => 'Toko (stores)', 'categories' => 'Kategori (categories)', 'products' => 'Produk (products)', 'orders' => 'Pesanan (orders)', 'payouts' => 'Penarikan Dana (payouts/withdrawals)'] as $key => $label)
          @php
            $mCount = $status['mysql'][$key] ?? 0;
            $fCount = $status['firestore'][$key] ?? null;
          @endphp
          <tr>
            <td class="font-weight-bold">{{ $label }}</td>
            <td class="text-center"><span class="badge badge-dark px-2 py-1">{{ $mCount }}</span></td>
            <td class="text-center">
              @if($fCount === null)
                <span class="badge badge-danger">Error</span>
              @else
                <span class="badge badge-warning px-2 py-1">{{ $fCount }}</span>
              @endif
            </td>
            <td class="text-center">
              @if($fCount !== null && $fCount >= $mCount && $mCount > 0)
                <span class="badge badge-success"><i class="fas fa-check"></i> Tersinkron</span>
              @elseif($fCount === 0 && $mCount > 0)
                <span class="badge badge-secondary">Siap Diekspor</span>
              @elseif($fCount !== null && $fCount > $mCount)
                <span class="badge badge-info">Ada Data Baru di Firebase</span>
              @else
                <span class="badge badge-light border">-</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

<div class="card shadow-sm mt-3">
  <div class="card-header bg-white">
    <h3 class="card-title font-weight-bold"><i class="fas fa-code mr-1 text-success"></i> Endpoint REST API (Siap Tes di Postman)</h3>
  </div>
  <div class="card-body text-sm">
    <div><code>GET /api/v1/firebase/status</code> — Cek status koneksi &amp; jumlah dokumen MySQL vs Firestore</div>
    <div><code>POST /api/v1/firebase/sync-to-firestore</code> — Konversi semua data MySQL → Firebase Firestore</div>
    <div><code>POST /api/v1/firebase/import-from-firestore</code> — Impor user &amp; order Firebase Firestore → MySQL</div>
    <div><code>POST /api/v1/orders/{id}/location</code> — Kirim koordinat GPS live kurir (<code>latitude</code>, <code>longitude</code>)</div>
    <div><code>GET /api/v1/orders/{id}/tracking</code> — Data tracking live + jarak km + ETA + link Google Maps</div>
  </div>
</div>
@endsection
