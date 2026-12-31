@extends('admin.layout')
@section('title', 'Pengguna')
@section('page_title', 'Pengguna (Firebase Auth & Database CRUD)')

@section('content')
<div class="card shadow-sm card-danger card-outline mb-3">
  <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-user-plus mr-1"></i> Tambah Pengguna Baru</h3></div>
  <div class="card-body">
    <form method="POST" action="{{ route('admin.users.store') }}" class="row">
      @csrf
      <div class="col-md-3 form-group"><label>Nama</label><input name="name" class="form-control" required></div>
      <div class="col-md-3 form-group"><label>Email</label><input name="email" type="email" class="form-control" required></div>
      <div class="col-md-2 form-group"><label>No. HP</label><input name="phone" class="form-control"></div>
      <div class="col-md-2 form-group"><label>Password</label><input name="password" type="password" class="form-control" required></div>
      <div class="col-md-2 form-group">
        <label>Role</label>
        <select name="role" class="form-control">
          <option value="customer">Customer</option>
          <option value="seller">Seller</option>
          <option value="admin">Admin</option>
        </select>
      </div>
      <div class="col-12"><button class="btn btn-grozi"><i class="fas fa-save mr-1"></i> Simpan Pengguna</button></div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body table-responsive p-0">
    <table class="table table-hover mb-0">
      <thead class="bg-light">
        <tr>
          <th>ID</th>
          <th>Nama</th>
          <th>Email</th>
          <th>Role</th>
          <th>Provider</th>
          <th>Firebase UID</th>
          <th>FCM</th>
          <th>Order / Cart</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @foreach($users as $u)
          <tr>
            <td>{{ $u->id }}</td>
            <td class="font-weight-bold">{{ $u->name }}<br><small class="text-muted">{{ $u->phone ?? '-' }}</small></td>
            <td>{{ $u->email }}</td>
            <td>
              <span class="badge badge-{{ $u->role === 'admin' ? 'danger' : ($u->role === 'seller' ? 'info' : 'secondary') }}">
                {{ strtoupper($u->role) }}
              </span>
            </td>
            <td><i class="fab fa-{{ $u->auth_provider === 'google' ? 'google text-danger' : 'envelope text-muted' }}"></i> {{ $u->auth_provider }}</td>
            <td><code>{{ $u->firebase_uid ? Str::limit($u->firebase_uid, 14) : '-' }}</code></td>
            <td>
              @if($u->fcm_token)
                <span class="badge badge-success"><i class="fas fa-bell"></i></span>
              @else
                <span class="badge badge-light border text-muted">-</span>
              @endif
            </td>
            <td>{{ $u->orders_count }} / {{ $u->carts_count }}</td>
            <td>
              <button class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#editUser{{ $u->id }}"><i class="fas fa-edit"></i></button>
              <form method="POST" action="{{ route('admin.users.delete', $u) }}" class="d-inline" onsubmit="return confirm('Hapus user {{ $u->name }}?')">
                @csrf @method('DELETE')
                <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
              </form>

              <div class="modal fade" id="editUser{{ $u->id }}" tabindex="-1">
                <div class="modal-dialog">
                  <form method="POST" action="{{ route('admin.users.update', $u) }}" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Edit Pengguna</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                    <div class="modal-body">
                      <div class="form-group"><label>Nama</label><input name="name" value="{{ $u->name }}" class="form-control" required></div>
                      <div class="form-group"><label>No. HP</label><input name="phone" value="{{ $u->phone }}" class="form-control"></div>
                      <div class="form-group"><label>Role</label>
                        <select name="role" class="form-control">
                          @foreach(['customer','seller','admin'] as $r)
                            <option value="{{ $r }}" {{ $u->role === $r ? 'selected' : '' }}>{{ strtoupper($r) }}</option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                      <button class="btn btn-grozi">Simpan</button>
                    </div>
                  </form>
                </div>
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
