<?php
// database/seeders/ReviewSeeder.php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $totalReviews = 300;

        // Distribusi rating realistis sesuai Challenge 2:
        // 40% bintang 5, 30% bintang 4, 20% bintang 3, 10% bintang 1-2
        $distribution = [
            'fiveStars'  => (int) round($totalReviews * 0.40), // 120
            'fourStars'  => (int) round($totalReviews * 0.30), // 90
            'threeStars' => (int) round($totalReviews * 0.20), // 60
            'lowStars'   => (int) round($totalReviews * 0.10), // 30
        ];

        $userIds    = User::query()->pluck('id')->all();
        $productIds = Product::query()->pluck('id')->all();

        if (empty($userIds) || empty($productIds)) {
            $this->command->warn('Skip seeding reviews: tidak ada users atau products. Pastikan UserSeeder & ProductSeeder sudah jalan duluan.');
            return;
        }

        // PENTING: load pair (user_id, product_id) yang SUDAH ADA di database,
        // bukan hanya yang baru dibuat di sesi ini. Ini mencegah duplicate
        // entry kalau seeder ini dijalankan ulang tanpa fresh migrate,
        // karena ada unique constraint user_id+product_id di tabel reviews.
        $usedPairs = Review::query()
            ->get(['user_id', 'product_id'])
            ->mapWithKeys(fn ($r) => [$r->user_id . '-' . $r->product_id => true])
            ->all();

        $maxPossiblePairs = count($userIds) * count($productIds);
        $alreadyUsed       = count($usedPairs);

        if ($alreadyUsed + $totalReviews > $maxPossiblePairs) {
            $this->command->warn(
                "Kombinasi user-product tidak cukup untuk {$totalReviews} review baru ".
                "(tersedia: " . ($maxPossiblePairs - $alreadyUsed) . " slot). ".
                "Akan membuat sebanyak slot yang tersedia saja."
            );
        }

        $generatePair = function () use ($userIds, $productIds, &$usedPairs) {
            // Coba beberapa kali untuk menemukan pair yang belum dipakai.
            for ($attempt = 0; $attempt < 50; $attempt++) {
                $userId    = $userIds[array_rand($userIds)];
                $productId = $productIds[array_rand($productIds)];
                $key       = $userId . '-' . $productId;

                if (! isset($usedPairs[$key])) {
                    $usedPairs[$key] = true;
                    return [$userId, $productId];
                }
            }

            // Semua kombinasi sudah penuh / hampir penuh
            return null;
        };

        $created = 0;

        foreach ($distribution as $state => $count) {
            for ($i = 0; $i < $count; $i++) {
                $pair = $generatePair();

                if ($pair === null) {
                    $this->command->warn('Berhenti lebih awal: kombinasi user-product sudah penuh.');
                    break 2; // keluar dari kedua loop
                }

                [$userId, $productId] = $pair;

                Review::factory()
                    ->{$state}()
                    ->forPair($userId, $productId)
                    ->create();

                $created++;
            }
        }

        $this->command->info("Reviews seeded: {$created} (target distribusi: 40% bintang5 / 30% bintang4 / 20% bintang3 / 10% bintang1-2)");
    }
}