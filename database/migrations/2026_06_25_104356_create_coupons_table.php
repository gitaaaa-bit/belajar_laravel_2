<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();

            // Unique karena kode kupon harus unik secara global
            $table->string('code', 50)->unique();

            $table->enum('discount_type', ['percent', 'fixed']);
            $table->decimal('discount_value', 12, 2);

            // Minimum order untuk bisa pakai kupon ini (0 = tanpa minimum)
            $table->decimal('min_order', 12, 2)->default(0);

            $table->timestamp('expires_at')->nullable();

            // null = tidak terbatas
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);

            $table->timestamps();

            // Index untuk query yang sering dipakai:
            // - WHERE expires_at > NOW() / < NOW() (kupon aktif vs kadaluarsa)
            $table->index('expires_at');

            // - WHERE discount_type = 'percent' (filter laporan per tipe diskon)
            $table->index('discount_type');

            // Composite index: query umum "kupon aktif & masih ada kuota"
            // (expires_at di masa depan, used_count < usage_limit)
            $table->index(['expires_at', 'usage_limit', 'used_count']);
        });

        // Constraint tambahan di level DB:
        // - discount_value tidak boleh negatif
        // - used_count tidak boleh melebihi usage_limit (kalau usage_limit di-set)
        DB::statement('ALTER TABLE coupons ADD CONSTRAINT coupons_discount_value_check CHECK (discount_value >= 0)');
        DB::statement('ALTER TABLE coupons ADD CONSTRAINT coupons_used_count_check CHECK (used_count >= 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};