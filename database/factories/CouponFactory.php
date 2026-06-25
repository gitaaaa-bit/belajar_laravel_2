<?php
// database/factories/CouponFactory.php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CouponFactory extends Factory
{
    public function definition(): array
    {
        $discountType = $this->faker->randomElement(['percent', 'fixed']);

        return [
            'code'           => Str::upper($this->faker->unique()->bothify('PROMO-####??')),
            'discount_type'  => $discountType,
            'discount_value' => $discountType === 'percent'
                ? $this->faker->numberBetween(5, 50)          // 5%-50%
                : $this->faker->numberBetween(5000, 100000),   // Rp 5.000 - Rp 100.000
            'min_order'      => $this->faker->randomElement([0, 50000, 100000, 200000]),
            'expires_at'     => $this->faker->dateTimeBetween('-2 months', '+2 months'),
            'usage_limit'    => $this->faker->randomElement([null, 50, 100, 200, 500]),
            'used_count'     => 0,
        ];
    }

    /**
     * State: kupon masih aktif (expires_at di masa depan, kuota belum penuh)
     */
    public function active(): static
    {
        return $this->state(function (array $attributes) {
            $usageLimit = $this->faker->randomElement([null, 100, 200, 500]);

            return [
                'expires_at'  => $this->faker->dateTimeBetween('+1 day', '+3 months'),
                'usage_limit' => $usageLimit,
                'used_count'  => $usageLimit ? $this->faker->numberBetween(0, (int) ($usageLimit * 0.8)) : $this->faker->numberBetween(0, 200),
            ];
        });
    }

    /**
     * State: kupon sudah kadaluarsa
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => $this->faker->dateTimeBetween('-3 months', '-1 day'),
        ]);
    }

    /**
     * State: kupon tanpa batas waktu (expires_at null)
     */
    public function noExpiry(): static
    {
        return $this->state(['expires_at' => null]);
    }
}