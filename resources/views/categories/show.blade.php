@extends('layouts.master')

@section('title', 'Detail Kategori')

@section('content')
<div class="card">
    <div class="card-body">
        <h3>{{ $category->name }}</h3>

        <p>
            <strong>Slug:</strong>
            {{ $category->slug }}
        </p>

        <p>
            {{ $category->description }}
        </p>
    </div>
</div>
@endsection