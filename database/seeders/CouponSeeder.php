<?php
// database/seeders/CouponSeeder.php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::factory()->count(15)->active()->create();
        Coupon::factory()->count(8)->expired()->create();
        Coupon::factory()->count(2)->noExpiry()->create();

        $this->command->info('Coupons seeded: 25 (15 aktif, 8 kadaluarsa, 2 tanpa batas waktu)');
    }
}