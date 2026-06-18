<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CategoryProductController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;

// Route Parameters
Route::get('/users/{id}', function (int $id) {
    return "User ID: {$id}";
});

Route::get('/users/{id}/posts/{postId?}', function (
    int $id,
    ?int $postId = null
) {
    if ($postId) {
        return "Post #{$postId} milik User #{$id}";
    }

    return "Semua post milik User #{$id}";
});

// Admin Routes
Route::prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/dashboard', [AdminController::class, 'index'])
            ->name('dashboard');

        Route::get('/users', fn () => 'Admin Users')
            ->name('users');
    });

// Resource Routes
Route::resource('products', ProductController::class);

Route::resource('categories', CategoryController::class);

Route::resource('orders', OrderController::class)
    ->except(['create', 'edit']);

// Nested Resource
// Route::resource(
//     'categories.products',
//     CategoryProductController::class
// )->only(['index', 'create', 'store']);

// Redirect
Route::redirect('/old-url', '/new-url', 301);

// Fallback
Route::fallback(function () {
    return response()->view('errors.404', [], 404);
});