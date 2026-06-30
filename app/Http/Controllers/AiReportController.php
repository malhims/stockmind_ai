<?php

namespace App\Http\Controllers;

use App\Models\AiReport;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\GeminiService;
use App\Services\InventoryFallbackReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class AiReportController extends Controller
{
    public function __construct(
        private readonly GeminiService $geminiService,
        private readonly InventoryFallbackReportService $fallbackReportService
    ) {}

    public function index()
    {
        $user = $this->authenticatedUser();

        $reports = $user
            ->aiReports()
            ->latest()
            ->get();

        return view(
            'ai_reports.index',
            [
                'title' => 'Analisis AI',
                'reports' => $reports,
            ]
        );
    }

    public function create()
    {
        return view(
            'ai_reports.create',
            [
                'title' => 'Buat Analisis AI',

                'reportTypes' =>
                AiReport::REPORT_TYPES,
            ]
        );
    }

    public function store(
        Request $request
    ) {
        $user = $this->authenticatedUser();

        $validatedData = $request->validate(
            [
                'jenis_laporan' => [
                    'required',

                    Rule::in(
                        array_keys(
                            AiReport::REPORT_TYPES
                        )
                    ),
                ],

                'periode_hari' => [
                    'required',
                    'integer',
                    Rule::in([7, 30, 90]),
                ],
            ],
            [
                'jenis_laporan.required' =>
                'Jenis laporan wajib dipilih.',

                'jenis_laporan.in' =>
                'Jenis laporan tidak valid.',

                'periode_hari.required' =>
                'Periode analisis wajib dipilih.',

                'periode_hari.in' =>
                'Periode analisis tidak valid.',
            ]
        );

        /*
         * Mencegah satu pengguna membuat dua
         * proses laporan pada waktu bersamaan.
         */
        $lock = Cache::lock(
            'stockmind:ai-report:user:'
                . $user->id,
            90
        );

        if (!$lock->get()) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Analisis lain masih sedang diproses. Tunggu hingga proses sebelumnya selesai.'
                );
        }

        $usedFallback = false;

        try {
            $period = (int) $validatedData['periode_hari'];

            $reportType =
                $validatedData['jenis_laporan'];

            $analytics = $this->buildAnalytics(
                $period
            );

            $prompt = $this->buildPrompt(
                reportType: $reportType,
                analytics: $analytics
            );

            $fingerprintData = [
                'report_type' => $reportType,
                'period' => $period,
                'analytics' => $analytics,
            ];

            $fingerprintJson = json_encode(
                $fingerprintData,
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

            if ($fingerprintJson === false) {
                throw new RuntimeException(
                    'Data analisis gagal diproses.'
                );
            }

            $fingerprint = hash(
                'sha256',
                $fingerprintJson
            );

            /*
             * Coba Gemini terlebih dahulu.
             * Jika seluruh model gagal, gunakan
             * laporan deterministik Laravel.
             */
            try {
                $reportResult =
                    $this->geminiService
                    ->generateReport(
                        prompt: $prompt,
                        fingerprint: $fingerprint
                    );
            } catch (Throwable $geminiException) {
                $usedFallback = true;

                Log::warning(
                    'Gemini gagal. Menggunakan laporan lokal.',
                    [
                        'user_id' => $user->id,
                        'report_type' => $reportType,
                        'message' =>
                        $geminiException->getMessage(),
                    ]
                );

                $reportResult = [
                    'text' =>
                    $this->fallbackReportService
                        ->generate(
                            reportType: $reportType,
                            analytics: $analytics
                        ),

                    'model' =>
                    'local-fallback',

                    'source' =>
                    'local-fallback',
                ];
            }

            $report = AiReport::create([
                'user_id' => $user->id,

                'jenis_laporan' =>
                $reportType,

                'periode_hari' =>
                $period,

                'periode_awal' =>
                $analytics['ringkasan']['periode_awal_database'],

                'periode_akhir' =>
                $analytics['ringkasan']['periode_akhir_database'],

                'data_ringkasan' =>
                $analytics,

                'hasil_ai' =>
                $reportResult['text'],

                'model' =>
                $reportResult['model'],
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    $this->friendlyErrorMessage(
                        $exception
                    )
                );
        } finally {
            $lock->release();
        }

        $message = $usedFallback
            ? 'Gemini sedang tidak tersedia. Analisis tetap berhasil dibuat menggunakan perhitungan dan laporan cadangan Laravel.'
            : 'Analisis AI berhasil dibuat dan disimpan.';

        return redirect()
            ->route(
                'ai-reports.show',
                $report
            )
            ->with(
                'success',
                $message
            );
    }

    public function show(
        AiReport $aiReport
    ) {
        $this->ensureOwner(
            $aiReport
        );

        $aiReport->load('user');

        return view(
            'ai_reports.show',
            [
                'title' =>
                $aiReport->jenis_label,

                'report' =>
                $aiReport,
            ]
        );
    }

    public function destroy(
        AiReport $aiReport
    ) {
        $this->ensureOwner(
            $aiReport
        );

        $aiReport->delete();

        return redirect()
            ->route('ai-reports.index')
            ->with(
                'success',
                'Riwayat laporan berhasil dihapus.'
            );
    }

    private function buildAnalytics(
        int $period
    ): array {
        $startDate = now()
            ->subDays($period - 1)
            ->startOfDay();

        $endDate = now()->endOfDay();

        $products = Product::with('category')
            ->where('status', true)
            ->orderBy('nama_barang')
            ->get();

        $salesByProduct = StockMovement::query()
            ->where('jenis', 'keluar')
            ->where('alasan', 'penjualan')
            ->whereBetween(
                'tanggal_transaksi',
                [
                    $startDate,
                    $endDate,
                ]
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

        $analyticalProducts = $products
            ->map(function (
                Product $product
            ) use (
                $salesByProduct,
                $period
            ) {
                $totalTerjual = (int) (
                    $salesByProduct[$product->id] ?? 0
                );

                $stok = (int) $product->stok;

                $stokMinimum =
                    (int) $product->stok_minimum;

                $rataRataHarian =
                    $totalTerjual > 0
                    ? $totalTerjual / $period
                    : 0;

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

                $targetBerdasarkanMinimum =
                    max(
                        1,
                        $stokMinimum * 2
                    );

                $targetBerdasarkanPenjualan =
                    (int) ceil(
                        $rataRataHarian * 14
                    );

                $targetStok = max(
                    $targetBerdasarkanMinimum,
                    $targetBerdasarkanPenjualan
                );

                $jumlahRestock = max(
                    0,
                    $targetStok - $stok
                );

                $perluRestock =
                    $stok === 0
                    || $stok <= $stokMinimum
                    || (
                        $estimasiHariHabis !== null
                        && $estimasiHariHabis <= 7
                    );

                $priorityScore = match (true) {
                    $stok === 0 => 4,

                    $stok <= $stokMinimum => 3,

                    $estimasiHariHabis !== null
                        && $estimasiHariHabis <= 3 => 2,

                    $estimasiHariHabis !== null
                        && $estimasiHariHabis <= 7 => 1,

                    default => 0,
                };

                return [
                    'kode_barang' =>
                    $product->kode_barang,

                    'nama_barang' =>
                    $product->nama_barang,

                    'kategori' =>
                    $product->category
                        ?->nama_kategori
                        ?? '-',

                    'satuan' =>
                    $product->satuan,

                    'stok' =>
                    $stok,

                    'stok_minimum' =>
                    $stokMinimum,

                    'total_terjual' =>
                    $totalTerjual,

                    'rata_rata_penjualan_harian' =>
                    round(
                        $rataRataHarian,
                        2
                    ),

                    'estimasi_hari_habis' =>
                    $estimasiHariHabis,

                    'target_stok' =>
                    $targetStok,

                    'rekomendasi_restock' =>
                    $jumlahRestock,

                    'perlu_restock' =>
                    $perluRestock,

                    'priority_score' =>
                    $priorityScore,
                ];
            });

        $totalBarang =
            $products->count();

        $totalUnitStok = (int) $products
            ->sum('stok');

        $stokKosong = $products
            ->filter(function (
                Product $product
            ) {
                return
                    (int) $product->stok === 0;
            })
            ->count();

        $stokMenipis = $products
            ->filter(function (
                Product $product
            ) {
                return
                    (int) $product->stok > 0
                    && (int) $product->stok
                    <= (int) $product->stok_minimum;
            })
            ->count();

        $nilaiPersediaan = (float) $products
            ->sum(function (
                Product $product
            ) {
                return
                    (float) $product->harga_beli
                    * (int) $product->stok;
            });

        $periodMovements =
            StockMovement::query()
            ->whereBetween(
                'tanggal_transaksi',
                [
                    $startDate,
                    $endDate,
                ]
            );

        $jumlahTransaksi =
            (clone $periodMovements)
            ->count();

        $barangMasuk = (int) (
            clone $periodMovements
        )
            ->where('jenis', 'masuk')
            ->sum('jumlah');

        $barangKeluar = (int) (
            clone $periodMovements
        )
            ->where('jenis', 'keluar')
            ->sum('jumlah');

        $totalPenjualan = (int) (
            clone $periodMovements
        )
            ->where('jenis', 'keluar')
            ->where('alasan', 'penjualan')
            ->sum('jumlah');

        $bestSellers = $analyticalProducts
            ->filter(function (
                array $product
            ) {
                return
                    $product['total_terjual'] > 0;
            })
            ->sortByDesc(
                'total_terjual'
            )
            ->take(10)
            ->values()
            ->all();

        $slowMovers = $analyticalProducts
            ->filter(function (
                array $product
            ) {
                return $product['stok'] > 0;
            })
            ->sort(function (
                array $first,
                array $second
            ) {
                $salesComparison =
                    $first['total_terjual']
                    <=>
                    $second['total_terjual'];

                if ($salesComparison !== 0) {
                    return $salesComparison;
                }

                return
                    $second['stok']
                    <=>
                    $first['stok'];
            })
            ->take(10)
            ->values()
            ->all();

        $restockItems = $analyticalProducts
            ->filter(function (
                array $product
            ) {
                return
                    $product['perlu_restock']
                    === true;
            })
            ->sort(function (
                array $first,
                array $second
            ) {
                if (
                    $first['priority_score']
                    !==
                    $second['priority_score']
                ) {
                    return
                        $second['priority_score']
                        <=>
                        $first['priority_score'];
                }

                $firstDays =
                    $first['estimasi_hari_habis']
                    ?? PHP_INT_MAX;

                $secondDays =
                    $second['estimasi_hari_habis']
                    ?? PHP_INT_MAX;

                return $firstDays <=> $secondDays;
            })
            ->take(15)
            ->values()
            ->all();

        return [
            'ringkasan' => [
                'periode_hari' =>
                $period,

                'periode_awal' =>
                $startDate->format('d-m-Y'),

                'periode_akhir' =>
                $endDate->format('d-m-Y'),

                'periode_awal_database' =>
                $startDate->toDateString(),

                'periode_akhir_database' =>
                $endDate->toDateString(),

                'total_barang' =>
                $totalBarang,

                'total_unit_stok' =>
                $totalUnitStok,

                'stok_menipis' =>
                $stokMenipis,

                'stok_kosong' =>
                $stokKosong,

                'nilai_persediaan' =>
                round(
                    $nilaiPersediaan,
                    2
                ),

                'jumlah_transaksi' =>
                $jumlahTransaksi,

                'barang_masuk' =>
                $barangMasuk,

                'barang_keluar' =>
                $barangKeluar,

                'total_unit_terjual' =>
                $totalPenjualan,
            ],

            'prioritas_restock' =>
            $restockItems,

            'barang_terlaris' =>
            $bestSellers,

            'barang_kurang_laku' =>
            $slowMovers,
        ];
    }

    private function buildPrompt(
        string $reportType,
        array $analytics
    ): string {
        /*
         * Jangan kirim semua data untuk setiap laporan.
         * Kirim hanya bagian yang relevan.
         */
        $promptData = match ($reportType) {
            'rekomendasi_restock' => [
                'ringkasan' =>
                $analytics['ringkasan'],

                'prioritas_restock' =>
                array_slice(
                    $analytics['prioritas_restock'],
                    0,
                    10
                ),
            ],

            'laporan_penjualan' => [
                'ringkasan' =>
                $analytics['ringkasan'],

                'barang_terlaris' =>
                array_slice(
                    $analytics['barang_terlaris'],
                    0,
                    7
                ),

                'barang_kurang_laku' =>
                array_slice(
                    $analytics['barang_kurang_laku'],
                    0,
                    7
                ),
            ],

            default => [
                'ringkasan' =>
                $analytics['ringkasan'],

                'prioritas_restock' =>
                array_slice(
                    $analytics['prioritas_restock'],
                    0,
                    7
                ),

                'barang_terlaris' =>
                array_slice(
                    $analytics['barang_terlaris'],
                    0,
                    5
                ),

                'barang_kurang_laku' =>
                array_slice(
                    $analytics['barang_kurang_laku'],
                    0,
                    5
                ),
            ],
        };

        $instruction = match ($reportType) {
            'rekomendasi_restock' => <<<TEXT
Fokuskan laporan pada urutan prioritas restock.

Gunakan jumlah rekomendasi restock yang sudah dihitung sistem.

Jelaskan alasan berdasarkan stok, batas minimum, penjualan, dan estimasi habis.
TEXT,

            'laporan_penjualan' => <<<TEXT
Fokuskan laporan pada barang terlaris dan barang kurang laku.

Jelaskan dampak pergerakan penjualan terhadap stok.

Berikan saran pengelolaan barang tanpa mengubah angka sistem.
TEXT,

            default => <<<TEXT
Buat analisis menyeluruh mengenai stok kosong, stok menipis, barang terlaris, barang kurang laku, dan kebutuhan restock.
TEXT,
        };

        $jsonData = json_encode(
            $promptData,
            JSON_PRETTY_PRINT
                | JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
        );

        if ($jsonData === false) {
            throw new RuntimeException(
                'Data analitik gagal dikonversi menjadi JSON.'
            );
        }

        return <<<PROMPT
Buat laporan persediaan berdasarkan data faktual berikut.

{$instruction}

ATURAN:

1. Jangan menghitung ulang atau mengubah angka.
2. Jangan menyebut produk di luar data.
3. Jika data tidak tersedia, nyatakan bahwa data belum cukup.
4. Gunakan bahasa Indonesia formal.
5. Jangan menggunakan format Markdown.
6. Gunakan struktur:

A. Ringkasan Eksekutif
B. Temuan Utama
C. Barang yang Membutuhkan Perhatian
D. Rekomendasi Tindakan
E. Kesimpulan

7. Buat laporan ringkas sekitar 250 sampai 450 kata.
8. Hasil analisis merupakan rekomendasi pendukung.

DATA SISTEM:

{$jsonData}
PROMPT;
    }

    private function friendlyErrorMessage(
        Throwable $exception
    ): string {
        if ($exception instanceof RuntimeException) {
            return $exception->getMessage();
        }

        return 'Laporan gagal dibuat. Periksa storage/logs/laravel.log untuk melihat penyebabnya.';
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

    private function ensureOwner(
        AiReport $report
    ): void {
        $user = $this->authenticatedUser();

        abort_unless(
            (int) $report->user_id
                === (int) $user->id,
            403,
            'Anda tidak memiliki akses ke laporan ini.'
        );
    }
}
