{{-- resources/views/products/index.blade.php --}}

@extends('layouts.master')

@section('title', 'Daftar Produk')

@push('styles')
<style>
.product-card:hover {
    transform: translateY(-3px);
    transition: .2s;
}

.table td,
.table th {
    vertical-align: middle;
}
</style>
@endpush

@section('content')

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">

    <div>
        <h4 class="fw-bold mb-1">
            <i class="bi bi-box-seam text-primary me-2"></i>
            Daftar Produk
        </h4>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item">
                    <a href="{{ route('admin.dashboard') }}">
                        Dashboard
                    </a>
                </li>
                <li class="breadcrumb-item active">
                    Produk
                </li>
            </ol>
        </nav>
    </div>

    <a href="{{ route('products.create') }}"
       class="btn btn-primary shadow-sm px-4">
        <i class="bi bi-plus-circle me-1"></i>
        Tambah Produk
    </a>

</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show">
    {{ session('success') }}
    <button type="button"
            class="btn-close"
            data-bs-dismiss="alert"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show">
    {{ session('error') }}
    <button type="button"
            class="btn-close"
            data-bs-dismiss="alert"></button>
</div>
@endif

<div class="card border-0 shadow-sm mb-4" style="border-radius:12px;">
    <div class="card-body">

        <form method="GET" action="{{ route('products.index') }}">
            <div class="row g-3 align-items-end">

                <div class="col-md-5">
                    <label class="form-label fw-semibold">
                        Cari Produk
                    </label>

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Cari nama produk..."
                        value="{{ request('search') }}">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">
                        Kategori
                    </label>

                    <select name="category_id" class="form-select">
                        <option value="">
                            Semua Kategori
                        </option>

                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}"
                                {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit"
                            class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i>
                        Cari
                    </button>
                </div>

                <div class="col-md-2">
                    <a href="{{ route('products.index') }}"
                       class="btn btn-outline-secondary w-100">
                        Reset
                    </a>
                </div>

            </div>
        </form>

    </div>
</div>

<div class="card border-0 shadow-sm" style="border-radius:12px;">
    <div class="card-body p-0">

        <div class="table-responsive">

            <table class="table table-hover mb-0">

                <thead class="table-light">
                    <tr>
                        <th width="60">#</th>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th class="text-end">Harga</th>
                        <th class="text-center">Stok</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" width="160">Aksi</th>
                    </tr>
                </thead>

                <tbody>

                @forelse ($products as $product)

                    <tr>

                        <td>
                            {{ $loop->iteration }}
                        </td>

                        <td>
                            <div class="d-flex align-items-center gap-3">

                                @if ($product->image)
                                    <img
                                        src="{{ asset('storage/' . $product->image) }}"
                                        alt="{{ $product->name }}"
                                        class="rounded border"
                                        style="width:50px;height:50px;object-fit:cover;">
                                @else
                                    <div
                                        class="rounded border bg-light d-flex align-items-center justify-content-center"
                                        style="width:50px;height:50px;">
                                        <i class="bi bi-image text-muted"></i>
                                    </div>
                                @endif

                                <div>

                                    <div class="fw-semibold">
                                        {{ $product->name }}
                                    </div>

                                    @if ($product->is_featured)
                                        <span class="badge bg-warning text-dark">
                                            Featured
                                        </span>
                                    @endif

                                </div>

                            </div>
                        </td>

                        <td>
                            {{ $product->category->name ?? '-' }}
                        </td>

                        <td class="text-end fw-semibold">
                            Rp {{ number_format($product->price, 0, ',', '.') }}
                        </td>

                        <td class="text-center">
                            {{ $product->stock }}
                        </td>

                        <td class="text-center">
                            <span class="badge bg-{{ $product->status == 'active' ? 'success' : 'secondary' }}">
                                {{ ucfirst($product->status) }}
                            </span>
                        </td>

                        <td>
                            <div class="d-flex justify-content-center gap-1">

                                <a href="{{ route('products.show', $product) }}"
                                   class="btn btn-sm btn-info text-white"
                                   title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>

                                <a href="{{ route('products.edit', $product) }}"
                                   class="btn btn-sm btn-warning"
                                   title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <form action="{{ route('products.destroy', $product) }}"
                                      method="POST"
                                      onsubmit="return confirm('Hapus produk ini?')">

                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="btn btn-sm btn-danger"
                                            title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>

                                </form>

                            </div>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <div class="text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                Tidak ada produk ditemukan
                            </div>
                        </td>
                    </tr>

                @endforelse

                </tbody>

            </table>

        </div>

    </div>
</div>

@if(method_exists($products, 'links'))
<div class="mt-4">
    {{ $products->links() }}
</div>
@endif

@endsection

@push('scripts')
<script>
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(el => {
        bootstrap.Alert.getOrCreateInstance(el).close();
    });
}, 4000);
</script>
@endpush