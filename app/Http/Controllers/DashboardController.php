<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $this->authenticatedUser();

        /*
         * Periode analisis yang diperbolehkan.
         */
        $period = (int) $request->query('period', 30);

        if (!in_array($period, [7, 30, 90], true)) {
            $period = 30;
        }

        $startDate = now()
            ->subDays($period - 1)
            ->startOfDay();

        $endDate = now()->endOfDay();

        /*
         * Statistik persediaan umum.
         */
        $activeProducts = Product::query()
            ->where('status', true);

        $totalBarang = (clone $activeProducts)
            ->count();

        $totalUnitStok = (int) (clone $activeProducts)
            ->sum('stok');

        $stokMenipis = (clone $activeProducts)
            ->where('stok', '>', 0)
            ->whereColumn(
                'stok',
                '<=',
                'stok_minimum'
            )
            ->count();

        $stokKosong = (clone $activeProducts)
            ->where('stok', 0)
            ->count();

        $nilaiPersediaan = (float) Product::query()
            ->where('status', true)
            ->selectRaw(
                'COALESCE(SUM(stok * harga_beli), 0) as total'
            )
            ->value('total');

        /*
         * Statistik transaksi berdasarkan periode.
         */
        $periodMovements = StockMovement::query()
            ->whereBetween(
                'tanggal_transaksi',
                [$startDate, $endDate]
            );

        $transaksiPeriode = (clone $periodMovements)
            ->count();

        $barangMasukPeriode = (int) (clone $periodMovements)
            ->where('jenis', 'masuk')
            ->sum('jumlah');

        $barangKeluarPeriode = (int) (clone $periodMovements)
            ->where('jenis', 'keluar')
            ->sum('jumlah');

        /*
         * Hanya transaksi keluar dengan alasan penjualan
         * yang dihitung sebagai produk terjual.
         *
         * Penyesuaian stock opname, barang rusak, dan retur
         * tidak dimasukkan ke statistik penjualan.
         */
        $salesByProduct = StockMovement::query()
            ->where('jenis', 'keluar')
            ->where('alasan', 'penjualan')
            ->whereBetween(
                'tanggal_transaksi',
                [$startDate, $endDate]
            )
            ->select('product_id')
            ->selectRaw(
                'SUM(jumlah) as total_terjual'
            )
            ->groupBy('product_id')
            ->pluck(
                'total_terjual',
                'product_id'
            );

        /*
         * Menyiapkan data analitik setiap barang.
         */
        $products = Product::with('category')
            ->where('status', true)
            ->orderBy('nama_barang')
            ->get()
            ->map(function (Product $product) use (
                $salesByProduct,
                $period
            ) {
                $totalTerjual = (int) (
                    $salesByProduct[$product->id] ?? 0
                );

                $stok = (int) $product->stok;

                $stokMinimum = (int) $product->stok_minimum;

                $rataRataHarian = $totalTerjual > 0
                    ? $totalTerjual / $period
                    : 0;

                /*
                 * Estimasi hanya dibuat jika terdapat
                 * transaksi penjualan pada periode terpilih.
                 */
                if ($stok <= 0) {
                    $estimasiHariHabis = 0;
                } elseif ($rataRataHarian > 0) {
                    $estimasiHariHabis = round(
                        $stok / $rataRataHarian,
                        1
                    );
                } else {
                    $estimasiHariHabis = null;
                }

                /*
                 * Target stok menggunakan kebutuhan 14 hari
                 * atau dua kali stok minimum.
                 */
                $targetMinimum = $stokMinimum > 0
                    ? $stokMinimum * 2
                    : 1;

                $targetBerdasarkanPenjualan = (int) ceil(
                    $rataRataHarian * 14
                );

                $targetStok = max(
                    $targetMinimum,
                    $targetBerdasarkanPenjualan
                );

                $jumlahRestock = max(
                    0,
                    $targetStok - $stok
                );

                /*
                 * Prioritas:
                 * 4 = stok kosong
                 * 3 = stok di bawah batas minimum
                 * 2 = diperkirakan habis maksimal 3 hari
                 * 1 = diperkirakan habis maksimal 7 hari
                 */
                if ($stok === 0) {
                    $priorityScore = 4;
                } elseif ($stok <= $stokMinimum) {
                    $priorityScore = 3;
                } elseif (
                    $estimasiHariHabis !== null
                    && $estimasiHariHabis <= 3
                ) {
                    $priorityScore = 2;
                } elseif (
                    $estimasiHariHabis !== null
                    && $estimasiHariHabis <= 7
                ) {
                    $priorityScore = 1;
                } else {
                    $priorityScore = 0;
                }

                $product->setAttribute(
                    'total_terjual',
                    $totalTerjual
                );

                $product->setAttribute(
                    'rata_rata_harian',
                    round($rataRataHarian, 2)
                );

                $product->setAttribute(
                    'estimasi_hari_habis',
                    $estimasiHariHabis
                );

                $product->setAttribute(
                    'target_stok',
                    $targetStok
                );

                $product->setAttribute(
                    'jumlah_restock',
                    $jumlahRestock
                );

                $product->setAttribute(
                    'priority_score',
                    $priorityScore
                );

                return $product;
            });

        /*
         * Produk terlaris.
         */
        $bestSellers = $products
            ->filter(function (Product $product) {
                return $product->total_terjual > 0;
            })
            ->sortByDesc('total_terjual')
            ->take(5)
            ->values();

        /*
         * Produk kurang laku.
         *
         * Hanya barang yang masih memiliki stok yang
         * ditampilkan.
         */
        $slowMovers = $products
            ->filter(function (Product $product) {
                return $product->stok > 0;
            })
            ->sort(function (
                Product $first,
                Product $second
            ) {
                $salesComparison =
                    $first->total_terjual
                    <=>
                    $second->total_terjual;

                if ($salesComparison !== 0) {
                    return $salesComparison;
                }

                return $second->stok
                    <=>
                    $first->stok;
            })
            ->take(5)
            ->values();

        /*
         * Daftar barang yang perlu direstock.
         */
        $restockItems = $products
            ->filter(function (Product $product) {
                return $product->priority_score > 0;
            })
            ->sort(function (
                Product $first,
                Product $second
            ) {
                if (
                    $first->priority_score
                    !==
                    $second->priority_score
                ) {
                    return $second->priority_score
                        <=>
                        $first->priority_score;
                }

                $firstDays =
                    $first->estimasi_hari_habis
                    ?? PHP_INT_MAX;

                $secondDays =
                    $second->estimasi_hari_habis
                    ?? PHP_INT_MAX;

                return $firstDays <=> $secondDays;
            })
            ->take(7)
            ->values();

        /*
         * Transaksi terbaru tanpa dibatasi periode.
         */
        $recentMovements = StockMovement::with([
            'product',
            'user',
        ])
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $maxBestSeller = max(
            1,
            (int) ($bestSellers->max(
                'total_terjual'
            ) ?? 1)
        );

        $viewData = [
            'period' => $period,
            'startDate' => $startDate,
            'endDate' => $endDate,

            'user' => $user,
            'totalBarang' => $totalBarang,
            'totalUnitStok' => $totalUnitStok,
            'stokMenipis' => $stokMenipis,
            'stokKosong' => $stokKosong,
            'nilaiPersediaan' => $nilaiPersediaan,

            'transaksiPeriode' => $transaksiPeriode,
            'barangMasukPeriode' => $barangMasukPeriode,
            'barangKeluarPeriode' => $barangKeluarPeriode,

            'bestSellers' => $bestSellers,
            'slowMovers' => $slowMovers,
            'restockItems' => $restockItems,
            'recentMovements' => $recentMovements,
            'maxBestSeller' => $maxBestSeller,
        ];

        if ($user->isAdmin()) {
            return view(
                'dashboard.admin',
                [
                    ...$viewData,

                    'title' =>
                    'Dashboard Administrator',

                    'totalPetugas' =>
                    User::where(
                        'role',
                        'petugas'
                    )
                        ->where(
                            'status',
                            true
                        )
                        ->count(),
                ]
            );
        }

        return view(
            'dashboard.petugas',
            [
                ...$viewData,
                'title' => 'Dashboard Petugas',
            ]
        );
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User,
            401,
            'Silakan login terlebih dahulu.'
        );

        return $user;
    }
}
