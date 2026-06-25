<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'min_order',
        'expires_at',
        'usage_limit',
        'used_count',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'min_order'      => 'decimal:2',
        'expires_at'     => 'datetime',
        'usage_limit'    => 'integer',
        'used_count'     => 'integer',
    ];

    /**
     * Cek apakah kupon masih aktif: belum kadaluarsa & kuota belum penuh.
     */
    public function isActive(): bool
    {
        $notExpired = $this->expires_at === null || $this->expires_at->isFuture();
        $hasQuota   = $this->usage_limit === null || $this->used_count < $this->usage_limit;

        return $notExpired && $hasQuota;
    }
}