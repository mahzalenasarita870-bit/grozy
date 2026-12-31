@extends('admin.layout')
@section('title', 'Kategori')
@section('page_title', 'Manajemen Kategori (CRUD)')

@section('content')
<div class="row">
  <div class="col-lg-4">
    <div class="card shadow-sm card-danger card-outline">
      <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-plus-circle mr-1"></i> Tambah Kategori</h3></div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.categories.store') }}">
          @csrf
          <div class="form-group">
            <label>Nama Kategori</label>
            <input name="name" class="form-control" placeholder="Contoh: Buah Segar" required>
          </div>
          <div class="form-group">
            <label>Icon FontAwesome</label>
            <input name="icon" class="form-control" value="fas fa-tags" placeholder="fas fa-apple-alt">
          </div>
          <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="description" class="form-control" rows="2" placeholder="Deskripsi singkat..."></textarea>
          </div>
          <button class="btn btn-grozi btn-block"><i class="fas fa-save mr-1"></i> Simpan Kategori</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card shadow-sm">
      <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
          <thead class="bg-light">
            <tr>
              <th>Icon</th>
              <th>Nama &amp; Deskripsi</th>
              <th>Slug</th>
              <th>Produk</th>
              <th style="min-width:170px;">Aksi (Edit / Hapus)</th>
            </tr>
          </thead>
          <tbody>
            @forelse($categories as $c)
              <tr>
                <td><i class="{{ $c->icon ?: 'fas fa-tags' }} text-danger fa-lg"></i></td>
                <td>
                  <b>{{ $c->name }}</b>
                  @if($c->description)<br><small class="text-muted">{{ $c->description }}</small>@endif
                </td>
                <td><code>{{ $c->slug }}</code></td>
                <td><span class="badge badge-info">{{ $c->products_count }}</span></td>
                <td>
                  <button class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#editCat{{ $c->id }}">
                    <i class="fas fa-edit"></i> Edit
                  </button>
                  <form method="POST" action="{{ route('admin.categories.delete', $c) }}" class="d-inline" onsubmit="return confirm('Hapus kategori {{ $c->name }}?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i> Hapus</button>
                  </form>

                  <!-- Modal Edit -->
                  <div class="modal fade" id="editCat{{ $c->id }}" tabindex="-1">
                    <div class="modal-dialog">
                      <form method="POST" action="{{ route('admin.categories.update', $c) }}" class="modal-content">
                        @csrf @method('PUT')
                        <div class="modal-header">
                          <h5 class="modal-title">Edit Kategori</h5>
                          <button type="button" class="close" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body">
                          <div class="form-group"><label>Nama</label><input name="name" value="{{ $c->name }}" class="form-control" required></div>
                          <div class="form-group"><label>Icon</label><input name="icon" value="{{ $c->icon }}" class="form-control"></div>
                          <div class="form-group"><label>Deskripsi</label><textarea name="description" class="form-control" rows="2">{{ $c->description }}</textarea></div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                          <button class="btn btn-grozi">Simpan Perubahan</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kategori.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
