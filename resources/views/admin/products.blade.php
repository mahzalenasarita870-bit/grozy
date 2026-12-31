@extends('admin.layout')
@section('title', 'Produk')
@section('page_title', 'Manajemen Produk (CRUD)')

@section('content')
<div class="card shadow-sm card-danger card-outline mb-3">
  <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-plus-circle mr-1"></i> Tambah Produk Baru</h3></div>
  <div class="card-body">
    <form method="POST" action="{{ route('admin.products.store') }}" class="row">
      @csrf
      <div class="col-md-3 form-group">
        <label>Toko</label>
        <select name="store_id" class="form-control" required>
          @foreach($stores as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
        </select>
      </div>
      <div class="col-md-2 form-group">
        <label>Kategori</label>
        <select name="category_id" class="form-control">
          @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
        </select>
      </div>
      <div class="col-md-3 form-group"><label>Nama Produk</label><input name="name" class="form-control" required></div>
      <div class="col-md-2 form-group"><label>Harga (Rp)</label><input name="price" type="number" class="form-control" required></div>
      <div class="col-md-1 form-group"><label>Stok</label><input name="stock" type="number" class="form-control" value="50" required></div>
      <div class="col-md-1 form-group"><label>Unit</label><input name="unit" class="form-control" value="kg" required></div>
      <div class="col-12"><button class="btn btn-grozi"><i class="fas fa-save mr-1"></i> Simpan Produk</button></div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body table-responsive p-0">
    <table class="table table-hover mb-0">
      <thead class="bg-light">
        <tr><th>Foto</th><th>SKU</th><th>Produk</th><th>Kategori</th><th>Toko</th><th>Harga</th><th>Berat</th><th>Stok</th><th>Terjual</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        @foreach($products as $p)
          <tr>
            <td>
              <img src="{{ asset(ltrim($p->image_url ?: '/images/brand/logo.png', '/')) }}" alt="{{ $p->name }}" style="width:44px;height:44px;object-fit:contain;border-radius:8px;border:1px solid #e2e8f0;background:#fff;">
            </td>
            <td><code>{{ $p->sku }}</code></td>
            <td class="font-weight-bold">{{ $p->name }}</td>
            <td><span class="badge badge-grozi">{{ $p->categoryRef->name ?? $p->category }}</span></td>
            <td>{{ $p->store->name ?? '-' }}</td>
            <td>Rp {{ number_format($p->price, 0, ',', '.') }} / {{ $p->unit }}</td>
            <td>{{ $p->weight_gram }}g</td>
            <td><span class="badge badge-{{ $p->stock > 10 ? 'success' : 'warning' }}">{{ $p->stock }}</span></td>
            <td>{{ $p->sold_count }}</td>
            <td>
              <button class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#editProd{{ $p->id }}"><i class="fas fa-edit"></i></button>
              <form method="POST" action="{{ route('admin.products.delete', $p) }}" class="d-inline" onsubmit="return confirm('Hapus produk {{ $p->name }}?')">
                @csrf @method('DELETE')
                <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
              </form>

              <div class="modal fade" id="editProd{{ $p->id }}" tabindex="-1">
                <div class="modal-dialog">
                  <form method="POST" action="{{ route('admin.products.update', $p) }}" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Edit Produk</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                    <div class="modal-body">
                      <div class="form-group"><label>Nama Produk</label><input name="name" value="{{ $p->name }}" class="form-control" required></div>
                      <div class="form-group"><label>Kategori</label>
                        <select name="category_id" class="form-control">
                          @foreach($categories as $c)
                            <option value="{{ $c->id }}" {{ $p->category_id === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="row">
                        <div class="col-4 form-group"><label>Harga</label><input name="price" type="number" value="{{ $p->price }}" class="form-control" required></div>
                        <div class="col-4 form-group"><label>Stok</label><input name="stock" type="number" value="{{ $p->stock }}" class="form-control" required></div>
                        <div class="col-4 form-group"><label>Unit</label><input name="unit" value="{{ $p->unit }}" class="form-control" required></div>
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
