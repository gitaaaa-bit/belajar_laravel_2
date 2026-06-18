@extends('layouts.master')

@section('title', 'Tambah Kategori')

@section('content')

<div class="container">
    <h3>Tambah Kategori</h3>

    <form action="{{ route('categories.store') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label>Nama Kategori</label>
            <input type="text" id="name" name="name" class="form-control">
        </div>

        <div class="mb-3">
            <label>Slug</label>
            <input type="text" id="slug" name="slug" class="form-control">
        </div>

        <div class="mb-3">
            <label>Deskripsi</label>
            <textarea name="description" class="form-control"></textarea>
        </div>

        <div class="form-check mb-3">
            <input type="checkbox" name="is_active" class="form-check-input" checked>
            <label class="form-check-label">Aktif</label>
        </div>

        <button class="btn btn-primary">
            Simpan
        </button>
    </form>
</div>

@endsection

@push('scripts')
<script>
document.getElementById('name').addEventListener('keyup', function () {
    document.getElementById('slug').value =
        this.value
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/(^-|-$)/g, '');
});
</script>
@endpush