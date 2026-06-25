<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();

            // FK ke users: kalau user dihapus, review-nya ikut terhapus
            // (review tanpa pemilik tidak ada gunanya disimpan)
            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade');

            // FK ke products: kalau produk dihapus, review ikut terhapus
            // (review melekat ke produk yang sudah tidak ada)
            $table->foreignId('product_id')
                ->constrained('products')
                ->onDelete('cascade');

            $table->unsignedTinyInteger('rating'); // 1-5
            $table->text('comment')->nullable();

            $table->timestamp('created_at')->useCurrent();

            // Index untuk query yang sering dipakai:
            // - WHERE product_id = ? (tampilkan review per produk)
            // - WHERE user_id = ? (riwayat review user)
            // - GROUP BY rating / WHERE rating BETWEEN (analisis sentimen)
            $table->index('product_id');
            $table->index('user_id');
            $table->index('rating');

            // Composite index: query umum "review produk X urut terbaru"
            $table->index(['product_id', 'created_at']);

            // Cegah user memberi lebih dari 1 review untuk produk yang sama
            $table->unique(['user_id', 'product_id']);
        });

        // Constraint tambahan: rating harus 1-5 (proteksi di level DB).
        // Pakai raw statement karena Schema Builder Laravel belum punya
        // method check() bawaan untuk semua driver.
        DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating_range_check CHECK (rating BETWEEN 1 AND 5)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};