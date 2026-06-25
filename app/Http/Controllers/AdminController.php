<?php
 // app/Http/Controllers/AdminController.php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        // ── Validasi & parsing filter ─────────────────────────────────────────
        $period     = $request->input('period', '30');   // 7 / 30 / 90 / custom
        $startDate  = null;
        $endDate    = null;

        if ($period === 'custom') {
            $startDate = $request->input('start_date')
                ? now()->parse($request->input('start_date'))->startOfDay()
                : now()->subDays(30)->startOfDay();
            $endDate   = $request->input('end_date')
                ? now()->parse($request->input('end_date'))->endOfDay()
                : now()->endOfDay();
        } else {
            $startDate = now()->subDays((int) $period)->startOfDay();
            $endDate   = now()->endOfDay();
        }

        $categoryFilter = $request->input('category_id');   // opsional
        $statusFilter   = $request->input('status');        // opsional

        // ── Closure helper: apply filter tanggal & status ke query orders ────
        $applyOrderFilter = function ($query) use ($startDate, $endDate, $statusFilter) {
            $query->whereBetween('orders.created_at', [$startDate, $endDate]);
            if ($statusFilter && $statusFilter !== 'all') {
                $query->where('orders.status', $statusFilter);
            } else {
                $query->whereNotIn('orders.status', ['cancelled']);
            }
        };

        // ── 1. Top 10 produk terlaris ─────────────────────────────────────────
        $topProducts = DB::table('order_items')
            ->join('orders',   'order_items.order_id',   '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->select(
                'products.id',
                'products.name',
                'products.price',
                'categories.name as category_name',
                DB::raw('SUM(order_items.quantity)           as total_qty'),
                DB::raw('SUM(order_items.subtotal)           as total_revenue'),
                DB::raw('COUNT(DISTINCT order_items.order_id) as total_orders'),
            )
            ->when($categoryFilter, fn($q) => $q->where('products.category_id', $categoryFilter))
            ->tap($applyOrderFilter)
            ->groupBy('products.id', 'products.name', 'products.price', 'categories.name')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        // ── 2. Revenue per kategori ───────────────────────────────────────────
        $revenueByCategory = DB::table('order_items')
            ->join('orders',     'order_items.order_id',   '=', 'orders.id')
            ->join('products',   'order_items.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id',   '=', 'categories.id')
            ->select(
                'categories.id',
                'categories.name as category_name',
                DB::raw('SUM(order_items.subtotal)            as total_revenue'),
                DB::raw('SUM(order_items.quantity)            as total_qty'),
                DB::raw('COUNT(DISTINCT orders.id)            as total_orders'),
            )
            ->tap($applyOrderFilter)
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total_revenue')
            ->get();

        // ── 3. Rating produk ──────────────────────────────────────────────────
        $productRatings = DB::table('products')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->select(
                'products.id',
                'products.name',
                'categories.name as category_name',
                DB::raw('ROUND(AVG(products.rating), 1) as avg_rating'),
                DB::raw('SUM(products.review_count)     as total_reviews'),
            )
            ->where('products.review_count', '>', 0)
            ->when($categoryFilter, fn($q) => $q->where('products.category_id', $categoryFilter))
            ->groupBy('products.id', 'products.name', 'categories.name')
            ->orderByDesc('avg_rating')
            ->orderByDesc('total_reviews')
            ->limit(10)
            ->get();

        // ── 4. User paling aktif ──────────────────────────────────────────────
        $activeUsers = DB::table('orders')
            ->join('users', 'orders.user_id', '=', 'users.id')
            ->select(
                'users.id',
                'users.name',
                'users.email',
                DB::raw('COUNT(orders.id)        as total_orders'),
                DB::raw('SUM(orders.total)        as total_spent'),
                DB::raw('AVG(orders.total)        as avg_order_value'),
                DB::raw('MAX(orders.created_at)   as last_order_at'),
            )
            ->tap($applyOrderFilter)
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('total_orders')
            ->limit(10)
            ->get();

        // ── 5. Analisis sentimen rating dari tabel reviews ────────────────────
        // Positif (4-5), Netral (3), Negatif (1-2).
        // Pakai CASE WHEN di SQL supaya pengelompokan terjadi di level DB,
        // bukan di PHP, agar tetap efisien untuk dataset besar.
        $sentimentRaw = DB::table('reviews')
            ->select(
                DB::raw("
                    CASE
                        WHEN rating >= 4 THEN 'Positif'
                        WHEN rating = 3 THEN 'Netral'
                        ELSE 'Negatif'
                    END as sentiment
                "),
                DB::raw('COUNT(*) as total')
            )
            ->when($categoryFilter, function ($q) use ($categoryFilter) {
                $q->whereIn('product_id', function ($sub) use ($categoryFilter) {
                    $sub->select('id')->from('products')->where('category_id', $categoryFilter);
                });
            })
            ->groupBy('sentiment')
            ->pluck('total', 'sentiment');

        // Normalisasi supaya ketiga kategori selalu ada (default 0 kalau kosong),
        // dan urutannya konsisten untuk ditampilkan di chart.
        $sentimentAnalysis = [
            'Positif' => (int) ($sentimentRaw['Positif'] ?? 0),
            'Netral'  => (int) ($sentimentRaw['Netral'] ?? 0),
            'Negatif' => (int) ($sentimentRaw['Negatif'] ?? 0),
        ];

        $totalReviews = array_sum($sentimentAnalysis);

        // ── 6. Statistik kupon ─────────────────────────────────────────────────
        // Kupon aktif: belum kadaluarsa (atau tanpa expiry) DAN kuota belum penuh
        // (atau tanpa limit). Kupon kadaluarsa: expires_at sudah lewat NOW().
        $now = now();

        $activeCouponsCount = DB::table('coupons')
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->where(function ($q) {
                $q->whereNull('usage_limit')
                  ->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->count();

        $expiredCouponsCount = DB::table('coupons')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->count();

        $totalCouponUsage = DB::table('coupons')->sum('used_count');

        $couponStats = [
            'active_coupons'    => $activeCouponsCount,
            'expired_coupons'   => $expiredCouponsCount,
            'total_usage'       => (int) $totalCouponUsage,
        ];

        // Breakdown kupon per tipe diskon, untuk visualisasi tambahan
        $couponsByType = DB::table('coupons')
            ->select(
                'discount_type',
                DB::raw('COUNT(*) as total_coupons'),
                DB::raw('SUM(used_count) as total_usage'),
            )
            ->groupBy('discount_type')
            ->get();

        // ── Summary cards (ikut filter) ───────────────────────────────────────
        $summaryQuery = fn() => DB::table('orders')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->when(
                $statusFilter && $statusFilter !== 'all',
                fn($q) => $q->where('status', $statusFilter),
                fn($q) => $q->whereNotIn('status', ['cancelled'])
            );

        $summary = [
            'total_revenue'  => (clone $summaryQuery())->sum('total'),
            'total_orders'   => (clone $summaryQuery())->count(),
            'total_products' => DB::table('products')->where('status', 'active')->count(),
            'total_users'    => DB::table('users')
                                    ->whereIn('id', (clone $summaryQuery())->pluck('user_id'))
                                    ->count(),
        ];

        // ── Data untuk dropdown filter ────────────────────────────────────────
        $categories = DB::table('categories')->orderBy('name')->get(['id', 'name']);
        $statuses   = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

        return view('admin.dashboard', compact(
            'topProducts', 'revenueByCategory', 'productRatings', 'activeUsers',
            'summary', 'categories', 'statuses',
            'period', 'startDate', 'endDate', 'categoryFilter', 'statusFilter',
            'sentimentAnalysis', 'totalReviews', 'couponStats', 'couponsByType',
        ));
    }
}