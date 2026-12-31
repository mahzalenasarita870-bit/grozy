@extends('admin.layout')
@section('title', 'Toko')
@section('page_title', 'Manajemen Toko / Penjual (CRUD)')

@section('content')
@php $isSuperAdmin = (auth()->user()->role ?? '') === 'admin'; @endphp
<div class="row">
  <div class="{{ $isSuperAdmin ? 'col-lg-8' : 'col-12' }}">
    <div class="card shadow-sm">
      <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
          <thead class="bg-light">
            <tr>
              <th>Nama Toko</th>
              <th>Kategori</th>
              <th>Pemilik</th>
              <th>Koordinat</th>
              <th>Produk</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($stores as $s)
              <tr>
                <td class="font-weight-bold">{{ $s->name }}<br><small class="text-muted">{{ $s->address }}</small></td>
                <td><span class="badge badge-grozi">{{ $s->category }}</span></td>
                <td>{{ $s->owner->name ?? '-' }}</td>
                <td>
                  <a target="_blank" href="https://www.google.com/maps?q={{ $s->latitude }},{{ $s->longitude }}" class="text-primary text-sm">
                    <i class="fas fa-map-pin"></i> {{ number_format($s->latitude, 4) }}, {{ number_format($s->longitude, 4) }}
                  </a>
                </td>
                <td>{{ $s->products_count }}</td>
                <td>
                  <button class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#editStore{{ $s->id }}"><i class="fas fa-edit"></i></button>
                  @if($isSuperAdmin)
                  <form method="POST" action="{{ route('admin.stores.delete', $s) }}" class="d-inline" onsubmit="return confirm('Hapus toko {{ $s->name }}?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                  </form>
                  @endif

                  <div class="modal fade" id="editStore{{ $s->id }}" tabindex="-1">
                    <div class="modal-dialog">
                      <form method="POST" action="{{ route('admin.stores.update', $s) }}" class="modal-content">
                        @csrf @method('PUT')
                        <div class="modal-header"><h5 class="modal-title">Edit Toko</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                        <div class="modal-body">
                          <div class="form-group"><label>Nama Toko</label><input name="name" value="{{ $s->name }}" class="form-control" required></div>
                          <div class="form-group"><label>Kategori</label><input name="category" value="{{ $s->category }}" class="form-control" required></div>
                          <div class="form-group"><label>Alamat</label><input name="address" value="{{ $s->address }}" class="form-control"></div>
                          <div class="form-group"><label>No. Telepon Toko</label><input name="phone" value="{{ $s->phone }}" class="form-control"></div>
                          <div class="row">
                            <div class="col-4 form-group"><label>Bank / E-Wallet</label><input name="bank_name" value="{{ $s->bank_name }}" class="form-control" placeholder="BCA"></div>
                            <div class="col-4 form-group"><label>No. Rekening</label><input name="bank_account_number" value="{{ $s->bank_account_number }}" class="form-control"></div>
                            <div class="col-4 form-group"><label>Atas Nama</label><input name="bank_account_holder" value="{{ $s->bank_account_holder }}" class="form-control"></div>
                          </div>
                          <div class="row">
                            <div class="col-6 form-group"><label>Latitude</label><input name="latitude" value="{{ $s->latitude }}" class="form-control"></div>
                            <div class="col-6 form-group"><label>Longitude</label><input name="longitude" value="{{ $s->longitude }}" class="form-control"></div>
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
  </div>
  @if($isSuperAdmin)
  <div class="col-lg-4">
    <div class="card shadow-sm card-danger card-outline">
      <div class="card-header"><h3 class="card-title font-weight-bold">Tambah Toko</h3></div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.stores.store') }}">
          @csrf
          <div class="form-group"><label>Nama Toko</label><input name="name" class="form-control" required></div>
          <div class="form-group"><label>Kategori</label><input name="category" class="form-control" placeholder="Buah Segar" required></div>
          <div class="form-group"><label>Pemilik</label>
            <select name="owner_id" class="form-control">
              @foreach($sellers as $sl)<option value="{{ $sl->id }}">{{ $sl->name }}</option>@endforeach
            </select>
          </div>
          <div class="form-group"><label>Alamat</label><input name="address" class="form-control"></div>
          <div class="row">
            <div class="col-6 form-group"><label>Latitude</label><input name="latitude" value="-7.79558" class="form-control"></div>
            <div class="col-6 form-group"><label>Longitude</label><input name="longitude" value="110.36949" class="form-control"></div>
          </div>
          <button class="btn btn-grozi btn-block">Simpan Toko</button>
        </form>
      </div>
    </div>
  </div>
  @endif
</div>
@endsection
