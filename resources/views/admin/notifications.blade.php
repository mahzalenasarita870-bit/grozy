@extends('admin.layout')
@section('title', 'Push Notification')
@section('page_title', 'Push Notification (Firebase Cloud Messaging)')

@section('content')
<div class="row">
  <div class="col-lg-4">
    <div class="card shadow-sm card-danger card-outline">
      <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-paper-plane mr-1"></i> Kirim Push Notification</h3></div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.notifications.send') }}">
          @csrf
          <div class="form-group">
            <label>Target Pengguna (Opsional)</label>
            <select name="user_id" class="form-control">
              <option value="">-- Broadcast ke Role --</option>
              @foreach($users as $u)
                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role }}) {{ $u->fcm_token ? '🔔' : '' }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group">
            <label>Target Role</label>
            <select name="target_role" class="form-control">
              <option value="all">Semua Pengguna</option>
              <option value="customer">Pelanggan</option>
              <option value="seller">Penjual</option>
            </select>
          </div>
          <div class="form-group"><label>Judul</label><input name="title" class="form-control" placeholder="Promo Buah Segar!" required></div>
          <div class="form-group"><label>Isi Pesan</label><textarea name="body" class="form-control" rows="3" placeholder="Diskon 20% khusus hari ini!" required></textarea></div>
          <button class="btn btn-grozi btn-block"><i class="fas fa-bell mr-1"></i> Kirim Notifikasi</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card shadow-sm">
      <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
          <thead class="bg-light"><tr><th>Judul &amp; Pesan</th><th>Target</th><th>Status FCM</th><th>Waktu</th></tr></thead>
          <tbody>
            @foreach($notifications as $n)
              <tr>
                <td><b>{{ $n->title }}</b><br><small class="text-muted">{{ $n->body }}</small><br><small class="text-xs text-info">{{ $n->fcm_response }}</small></td>
                <td><span class="badge badge-light border">{{ strtoupper($n->target_role) }}</span><br><small>{{ $n->user->name ?? 'Broadcast' }}</small></td>
                <td><span class="badge badge-{{ $n->fcm_sent ? 'success' : 'secondary' }}">{{ $n->fcm_sent ? 'TERKIRIM' : 'DB LOG' }}</span></td>
                <td class="text-xs">{{ $n->created_at?->format('d M Y H:i') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
