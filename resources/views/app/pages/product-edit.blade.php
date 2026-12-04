@extends('app.layout')
@section('title','Ubah Produk')

@section('content')

                <div class="page-header">
                    <div>
                        <nav aria-label="Breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
                                <li class="breadcrumb-item"><a href="/app/products-list">Catalog</a></li>
                                <li class="breadcrumb-item"><a href="/app/products-list">Products</a></li>
                                <li class="breadcrumb-item active" aria-current="page">Ubah produk</li>
                            </ol>
                        </nav>
                        <h1 class="page-title">Ubah produk</h1>
                        <p class="page-subtitle">Stok tidak diubah di sini — gunakan <a href="/app/stock-adjustments">penyesuaian stok</a> agar tercatat di mutasi.</p>
                    </div>
                    <div class="page-actions">
                        <a class="btn btn-light" href="/app/product-details?id={{ $product->id }}">Batal</a>
                        <button type="submit" form="productEditForm" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan perubahan</button>
                    </div>
                </div>

                @if($errors->any())
                <div class="alert-strip danger mb-3"><i class="bi bi-exclamation-triangle"></i><div><strong>Produk gagal disimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
                @endif

                <form id="productEditForm" method="POST" action="{{ route('tillora.store.product.update', $product) }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="row g-app">
                        <div class="col-xl-8">
                            <div class="card">
                                <div class="card-body">
                                    <div class="form-section">
                                        <h2 class="form-section-title h6">Basic information</h2>
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label class="form-label" for="peName">Product name *</label>
                                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" id="peName" required maxlength="255" value="{{ old('name', $product->name) }}">
                                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="peSku">SKU *</label>
                                                <input type="text" name="sku" class="form-control @error('sku') is-invalid @enderror" id="peSku" required maxlength="100" value="{{ old('sku', $product->sku) }}">
                                                @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="peBarcode">Barcode</label>
                                                <input type="text" name="barcode" class="form-control @error('barcode') is-invalid @enderror" id="peBarcode" maxlength="100" value="{{ old('barcode', $product->barcode) }}">
                                                @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label" for="peCategory">Category</label>
                                                <select name="category_id" id="peCategory" class="form-select">
                                                    <option value="">— Pilih kategori —</option>
                                                    @foreach($categories as $c)
                                                    <option value="{{ $c->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $c->id)>{{ $c->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label" for="peBrand">Brand</label>
                                                <select name="brand_id" id="peBrand" class="form-select">
                                                    <option value="">— Pilih merek —</option>
                                                    @foreach($brands as $b)
                                                    <option value="{{ $b->id }}" @selected((string) old('brand_id', $product->brand_id ?? '') === (string) $b->id)>{{ $b->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label" for="peUnit">Unit</label>
                                                <select name="unit_id" id="peUnit" class="form-select">
                                                    <option value="">— Pilih satuan —</option>
                                                    @foreach($units as $u)
                                                    <option value="{{ $u->id }}" @selected((string) old('unit_id', $product->unit_id ?? '') === (string) $u->id)>{{ $u->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Stok saat ini</label>
                                                <input class="form-control" value="{{ number_format((int) $product->current_stock) }}" disabled>
                                                <div class="form-text">Ubah lewat <a href="/app/stock-adjustments">penyesuaian stok</a>.</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="peActive">Status</label>
                                                <select name="active" id="peActive" class="form-select">
                                                    <option value="1" {{ old('active', $product->active ?? true) ? 'selected' : '' }}>Aktif</option>
                                                    <option value="0" {{ ! old('active', $product->active ?? true) ? 'selected' : '' }}>Nonaktif</option>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label" for="peImage">Foto produk (JPEG/PNG/WebP ≤ 5 MB)</label>
                                                @if($product->image)
                                                <div class="mb-2"><img src="{{ \Illuminate\Support\Facades\Storage::url($product->image) }}" alt="" style="max-height:90px;border-radius:8px;"></div>
                                                @endif
                                                <input type="file" name="image" id="peImage" accept="image/*" class="form-control @error('image') is-invalid @enderror">
                                                <div class="form-text">Kosongkan untuk mempertahankan foto saat ini.</div>
                                                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-section">
                                        <h2 class="form-section-title h6">Pricing</h2>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label" for="peSell">Selling price (Rp) *</label>
                                                <input type="number" name="selling_price" id="peSell" class="form-control @error('selling_price') is-invalid @enderror" min="0" step="any" required value="{{ old('selling_price', $product->selling_price) }}">
                                                @error('selling_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="peCost">Cost price (Rp)</label>
                                                <input type="number" name="cost_price" id="peCost" class="form-control" min="0" step="any" value="{{ old('cost_price', $product->cost_price) }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="peWholesale">Wholesale price (Rp)</label>
                                                <input type="number" name="wholesale_price" id="peWholesale" class="form-control" min="0" step="any" value="{{ old('wholesale_price', $product->wholesale_price) }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="peMember">Member price (Rp)</label>
                                                <input type="number" name="member_price" id="peMember" class="form-control" min="0" step="any" value="{{ old('member_price', $product->member_price) }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="peMin">Minimum stock</label>
                                                <input type="number" name="min_stock" id="peMin" class="form-control" min="0" step="1" value="{{ old('min_stock', $product->min_stock ?? 0) }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="peMax">Maximum stock</label>
                                                <input type="number" name="max_stock" id="peMax" class="form-control" min="0" step="1" value="{{ old('max_stock', $product->max_stock ?? 0) }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
@endsection
