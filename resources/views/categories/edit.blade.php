@extends('layouts.master')

@section('title', 'Edit Kategori')

@section('content')

<div class="container">
    <h3>Edit Kategori</h3>

    <form action="{{ route('categories.update', $category) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label>Nama Kategori</label>
            <input type="text"
                   id="name"
                   name="name"
                   class="form-control"
                   value="{{ old('name', $category->name) }}">
        </div>

        <div class="mb-3">
            <label>Slug</label>
            <input type="text"
                   id="slug"
                   name="slug"
                   class="form-control"
                   value="{{ old('slug', $category->slug) }}">
        </div>

        <div class="mb-3">
            <label>Deskripsi</label>
            <textarea name="description"
                      class="form-control">{{ old('description', $category->description) }}</textarea>
        </div>

        <div class="form-check mb-3">
            <input type="checkbox"
                   name="is_active"
                   class="form-check-input"
                   {{ $category->is_active ? 'checked' : '' }}>
            <label class="form-check-label">Aktif</label>
        </div>

        <button class="btn btn-primary">
            Update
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