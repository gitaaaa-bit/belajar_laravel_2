<?php
// database/factories/ReviewFactory.php

namespace Database\Factories;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    /**
     * Template komentar per rating, supaya komentar terasa relevan
     * dengan angka bintangnya (bukan lorem acak yang tidak nyambung).
     */
    private array $commentsByRating = [
        5 => [
            'Produk sangat memuaskan, kualitas sesuai ekspektasi!',
            'Mantap, pengiriman cepat dan barang sesuai foto.',
            'Recommended banget, pasti repeat order.',
            'Kualitas premium, worth it dengan harganya.',
        ],
        4 => [
            'Barang bagus, cuma pengiriman agak lama.',
            'Sesuai deskripsi, overall puas dengan produk ini.',
            'Kualitas oke, packing rapi dan aman.',
            'Lumayan bagus, mungkin bisa lebih baik di beberapa detail.',
        ],
        3 => [
            'Produk standar, tidak ada yang spesial tapi juga tidak buruk.',
            'Sesuai harga, kualitas biasa saja.',
            'Cukup memenuhi kebutuhan, tidak istimewa.',
        ],
        2 => [
            'Kurang sesuai ekspektasi, ada beberapa kekurangan.',
            'Kualitas di bawah harapan untuk harga segini.',
            'Agak kecewa, semoga bisa diperbaiki ke depannya.',
        ],
        1 => [
            'Sangat mengecewakan, tidak sesuai deskripsi.',
            'Barang rusak saat diterima, pelayanan kurang responsif.',
            'Tidak akan order lagi, kualitas jauh dari ekspektasi.',
        ],
    ];

    /**
     * Default definition: rating random 1-5 dengan distribusi merata.
     * Gunakan state realisticDistribution() di seeder untuk distribusi
     * yang sesuai ketentuan Challenge 2 (40% / 30% / 20% / 10%).
     */
    public function definition(): array
    {
        $rating = $this->faker->numberBetween(1, 5);

        return [
            'user_id'    => User::query()->inRandomOrder()->value('id'),
            'product_id' => Product::query()->inRandomOrder()->value('id'),
            'rating'     => $rating,
            'comment'    => $this->faker->randomElement($this->commentsByRating[$rating]),
            'created_at' => $this->faker->dateTimeBetween('-6 months', 'now'),
        ];
    }

    /**
     * State: rating tetap sesuai parameter, comment ikut menyesuaikan.
     * Dipakai oleh seeder untuk membangun distribusi 40/30/20/10.
     */
    public function withRating(int $rating): static
    {
        return $this->state(fn (array $attributes) => [
            'rating'  => $rating,
            'comment' => $this->faker->randomElement($this->commentsByRating[$rating]),
        ]);
    }

    /**
     * State: bintang 5 (Positif)
     */
    public function fiveStars(): static
    {
        return $this->withRating(5);
    }

    /**
     * State: bintang 4 (Positif)
     */
    public function fourStars(): static
    {
        return $this->withRating(4);
    }

    /**
     * State: bintang 3 (Netral)
     */
    public function threeStars(): static
    {
        return $this->withRating(3);
    }

    /**
     * State: bintang 1 atau 2 (Negatif), dipilih random di antara keduanya
     */
    public function lowStars(): static
    {
        return $this->state(function (array $attributes) {
            $rating = $this->faker->numberBetween(1, 2);

            return [
                'rating'  => $rating,
                'comment' => $this->faker->randomElement($this->commentsByRating[$rating]),
            ];
        });
    }

    /**
     * State: pasang review untuk produk & user tertentu (hindari duplikat
     * karena ada unique constraint user_id+product_id di migration).
     */
    public function forPair(int $userId, int $productId): static
    {
        return $this->state([
            'user_id'    => $userId,
            'product_id' => $productId,
        ]);
    }
}