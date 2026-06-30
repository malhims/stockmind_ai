<?php

namespace App\Http\Controllers;

use App\Models\AiReport;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AiReportPdfController extends Controller
{
    public function download(
        AiReport $aiReport
    ) {
        $this->ensureOwner($aiReport);

        $aiReport->load('user');

        $reportData = $this->normalizeReportData(
            $aiReport->data_ringkasan
        );

        $summary = $reportData['ringkasan'] ?? [];

        $restockItems = $this->prepareRestockItems(
            $reportData['prioritas_restock'] ?? []
        );

        $bestSellers = $this->prepareBestSellers(
            $reportData['barang_terlaris'] ?? []
        );

        $bestSellerKeys = array_column(
            $bestSellers,
            '_key'
        );

        $slowMovers = $this->prepareSlowMovers(
            $reportData['barang_kurang_laku'] ?? [],
            $bestSellerKeys
        );

        $analysisSections = $this->extractAnalysisSections(
            (string) $aiReport->hasil_tampilan
        );

        /*
         * Dua bagian awal ditempatkan pada
         * halaman ringkasan eksekutif.
         */
        $firstAnalysisSections = array_slice(
            $analysisSections,
            0,
            2
        );

        /*
         * Bagian berikutnya ditempatkan pada
         * halaman analisis dan rencana tindakan.
         */
        $remainingAnalysisSections = array_slice(
            $analysisSections,
            2
        );

        $inventoryStatus = $this->buildInventoryStatus(
            $summary
        );

        $topPriorities = array_slice(
            $restockItems,
            0,
            3
        );

        $reportNumber = $this->generateReportNumber(
            $aiReport
        );

        $totalSold = (int) (
            $summary['total_unit_terjual']
            ?? 0
        );

        $totalOutgoing = (int) (
            $summary['barang_keluar']
            ?? 0
        );

        /*
         * Selisih barang keluar dengan unit penjualan
         * dianggap sebagai barang keluar non-penjualan,
         * misalnya penyesuaian stok atau barang rusak.
         */
        $nonSalesOutgoing = max(
            0,
            $totalOutgoing - $totalSold
        );

        $maxSales = 0;

        foreach ($bestSellers as $item) {
            $maxSales = max(
                $maxSales,
                (int) (
                    $item['total_terjual']
                    ?? 0
                )
            );
        }

        $exportedAt = now();

        $pdf = Pdf::loadView(
            'ai_reports.pdf',
            [
                'report' =>
                $aiReport,

                'summary' =>
                $summary,

                'restockItems' =>
                $restockItems,

                'bestSellers' =>
                $bestSellers,

                'slowMovers' =>
                $slowMovers,

                'firstAnalysisSections' =>
                $firstAnalysisSections,

                'remainingAnalysisSections' =>
                $remainingAnalysisSections,

                'inventoryStatus' =>
                $inventoryStatus,

                'topPriorities' =>
                $topPriorities,

                'reportNumber' =>
                $reportNumber,

                'exportedAt' =>
                $exportedAt,

                'nonSalesOutgoing' =>
                $nonSalesOutgoing,

                'maxSales' =>
                $maxSales,
            ]
        )->setPaper(
            'a4',
            'portrait'
        );

        /*
         * PDF dirender terlebih dahulu agar
         * nomor halaman dapat ditambahkan.
         */
        $pdf->render();

        $domPdf = $pdf->getDomPDF();

        $canvas = $domPdf->getCanvas();

        $font = $domPdf
            ->getFontMetrics()
            ->getFont(
                'DejaVu Sans',
                'normal'
            );

        /*
         * Nomor halaman hanya diletakkan di kanan.
         * Footer HTML hanya menggunakan area kiri,
         * sehingga tidak terjadi tabrakan.
         */
        $canvas->page_text(
            455,
            817,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font,
            7.5,
            [
                0.40,
                0.45,
                0.52,
            ]
        );

        return $pdf->download(
            $this->generateFileName(
                $aiReport,
                $reportNumber
            )
        );
    }

    private function normalizeReportData(
        mixed $data
    ): array {
        if (is_array($data)) {
            return $data;
        }

        if ($data instanceof Collection) {
            return $data->toArray();
        }

        if (is_string($data)) {
            $decodedData = json_decode(
                $data,
                true
            );

            return is_array($decodedData)
                ? $decodedData
                : [];
        }

        return [];
    }

    private function prepareRestockItems(
        mixed $items
    ): array {
        $items = $this->normalizeItems(
            $items
        );

        foreach ($items as &$item) {
            $item['_key'] = $this->itemKey(
                $item
            );

            $item['stok'] = (int) (
                $item['stok']
                ?? 0
            );

            $item['stok_minimum'] = (int) (
                $item['stok_minimum']
                ?? 0
            );

            $item['total_terjual'] = (int) (
                $item['total_terjual']
                ?? 0
            );

            $item['rekomendasi_restock'] =
                (int) (
                    $item['rekomendasi_restock']
                    ?? 0
                );

            $estimate =
                $item['estimasi_hari_habis']
                ?? null;

            $item['estimasi_hari_habis'] =
                is_numeric($estimate)
                ? round(
                    (float) $estimate,
                    1
                )
                : null;

            $priority = $this->determinePriority(
                $item
            );

            $item['_priority_rank'] =
                $priority['rank'];

            $item['_priority_label'] =
                $priority['label'];

            $item['_priority_class'] =
                $priority['class'];
        }

        unset($item);

        usort(
            $items,
            function (
                array $first,
                array $second
            ): int {
                $priorityComparison =
                    (
                        $first['_priority_rank']
                        ?? 99
                    )
                    <=>
                    (
                        $second['_priority_rank']
                        ?? 99
                    );

                if ($priorityComparison !== 0) {
                    return $priorityComparison;
                }

                $firstEstimate =
                    $first['estimasi_hari_habis']
                    ?? PHP_FLOAT_MAX;

                $secondEstimate =
                    $second['estimasi_hari_habis']
                    ?? PHP_FLOAT_MAX;

                $estimateComparison =
                    $firstEstimate
                    <=>
                    $secondEstimate;

                if ($estimateComparison !== 0) {
                    return $estimateComparison;
                }

                return (
                    $second['total_terjual']
                    ?? 0
                )
                    <=>
                    (
                        $first['total_terjual']
                        ?? 0
                    );
            }
        );

        return array_slice(
            $items,
            0,
            8
        );
    }

    private function prepareBestSellers(
        mixed $items
    ): array {
        $items = $this->normalizeItems(
            $items
        );

        $uniqueItems = [];

        foreach ($items as $item) {
            $key = $this->itemKey(
                $item
            );

            $item['_key'] = $key;

            $item['total_terjual'] =
                (int) (
                    $item['total_terjual']
                    ?? 0
                );

            $item['stok'] =
                (int) (
                    $item['stok']
                    ?? 0
                );

            if (
                !isset($uniqueItems[$key])
                ||
                $item['total_terjual']
                >
                $uniqueItems[$key]['total_terjual']
            ) {
                $uniqueItems[$key] = $item;
            }
        }

        $items = array_values(
            $uniqueItems
        );

        usort(
            $items,
            fn(
                array $first,
                array $second
            ): int => (
                $second['total_terjual']
                ?? 0
            )
                <=>
                (
                    $first['total_terjual']
                    ?? 0
                )
        );

        return array_slice(
            $items,
            0,
            5
        );
    }

    private function prepareSlowMovers(
        mixed $items,
        array $excludedKeys
    ): array {
        $items = $this->normalizeItems(
            $items
        );

        $uniqueItems = [];

        foreach ($items as $item) {
            if (
                array_key_exists(
                    'status',
                    $item
                )
                && !$item['status']
            ) {
                continue;
            }

            $key = $this->itemKey(
                $item
            );

            /*
             * Barang yang sudah masuk Top 5
             * tidak ditampilkan kembali sebagai
             * produk dengan pergerakan lambat.
             */
            if (
                in_array(
                    $key,
                    $excludedKeys,
                    true
                )
            ) {
                continue;
            }

            $item['_key'] = $key;

            $item['total_terjual'] =
                (int) (
                    $item['total_terjual']
                    ?? 0
                );

            $item['stok'] =
                (int) (
                    $item['stok']
                    ?? 0
                );

            if (
                !isset($uniqueItems[$key])
                ||
                $item['total_terjual']
                <
                $uniqueItems[$key]['total_terjual']
            ) {
                $uniqueItems[$key] = $item;
            }
        }

        $items = array_values(
            $uniqueItems
        );

        usort(
            $items,
            function (
                array $first,
                array $second
            ): int {
                $salesComparison =
                    (
                        $first['total_terjual']
                        ?? 0
                    )
                    <=>
                    (
                        $second['total_terjual']
                        ?? 0
                    );

                if ($salesComparison !== 0) {
                    return $salesComparison;
                }

                return (
                    $second['stok']
                    ?? 0
                )
                    <=>
                    (
                        $first['stok']
                        ?? 0
                    );
            }
        );

        return array_slice(
            $items,
            0,
            5
        );
    }

    private function normalizeItems(
        mixed $items
    ): array {
        if ($items instanceof Collection) {
            $items = $items->toArray();
        }

        if (!is_array($items)) {
            return [];
        }

        return array_values(
            array_filter(
                $items,
                fn($item): bool =>
                is_array($item)
                    && $item !== []
            )
        );
    }

    private function determinePriority(
        array $item
    ): array {
        $stock = (int) (
            $item['stok']
            ?? 0
        );

        $minimum = (int) (
            $item['stok_minimum']
            ?? 0
        );

        $estimate =
            $item['estimasi_hari_habis']
            ?? null;

        if (
            $stock <= 0
            ||
            (
                $estimate !== null
                && $estimate <= 3
            )
        ) {
            return [
                'rank' =>
                1,

                'label' =>
                'P1 Kritis',

                'class' =>
                'danger',
            ];
        }

        if (
            $stock <= $minimum
            ||
            (
                $estimate !== null
                && $estimate <= 7
            )
        ) {
            return [
                'rank' =>
                2,

                'label' =>
                'P2 Tinggi',

                'class' =>
                'warning',
            ];
        }

        return [
            'rank' =>
            3,

            'label' =>
            'P3 Sedang',

            'class' =>
            'primary',
        ];
    }

    private function itemKey(
        array $item
    ): string {
        $key =
            $item['product_id']
            ?? $item['id']
            ?? $item['kode_barang']
            ?? $item['nama_barang']
            ?? null;

        if ($key !== null) {
            return mb_strtolower(
                trim(
                    (string) $key
                )
            );
        }

        return md5(
            json_encode($item)
                ?: Str::random(12)
        );
    }

    private function buildInventoryStatus(
        array $summary
    ): array {
        $emptyStock = (int) (
            $summary['stok_kosong']
            ?? 0
        );

        $lowStock = (int) (
            $summary['stok_menipis']
            ?? 0
        );

        if ($emptyStock > 0) {
            return [
                'label' =>
                'Perlu Tindakan Segera',

                'tone' =>
                'danger',

                'description' =>
                "{$emptyStock} barang berada dalam kondisi kosong dan perlu segera ditangani.",

                'recommendation' =>
                'Prioritaskan pengisian ulang barang kosong sebelum memproses kebutuhan stok lainnya.',
            ];
        }

        if ($lowStock > 0) {
            return [
                'label' =>
                'Perlu Perhatian',

                'tone' =>
                'warning',

                'description' =>
                "{$lowStock} barang telah mencapai atau berada di bawah batas minimum.",

                'recommendation' =>
                'Lakukan evaluasi kebutuhan pengisian ulang untuk mencegah kekosongan stok.',
            ];
        }

        return [
            'label' =>
            'Terkendali',

            'tone' =>
            'success',

            'description' =>
            'Tidak terdapat barang kosong atau berada di bawah batas minimum.',

            'recommendation' =>
            'Pertahankan pemantauan transaksi dan pemeriksaan stok secara berkala.',
        ];
    }

    private function extractAnalysisSections(
        string $text
    ): array {
        $text = str_replace(
            [
                "\r\n",
                "\r",
            ],
            "\n",
            trim($text)
        );

        /*
         * Menghapus judul yang sudah tersedia
         * di bagian header PDF.
         */
        $text = preg_replace(
            '/^Laporan Analisis[^\n]*\n*/i',
            '',
            $text
        ) ?? $text;

        $text = preg_replace(
            '/^Periode\s*:[^\n]*\n*/mi',
            '',
            $text
        ) ?? $text;

        $blocks = preg_split(
            '/(?=^[A-E]\.\s+)/m',
            $text,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        if (!$blocks) {
            return [
                [
                    'title' =>
                    'Ringkasan Analisis',

                    'body' =>
                    $text,
                ],
            ];
        }

        $sections = [];

        foreach ($blocks as $block) {
            $block = trim($block);

            if ($block === '') {
                continue;
            }

            if (
                preg_match(
                    '/^[A-E]\.\s*([^\n]+)\n?(.*)$/s',
                    $block,
                    $matches
                )
            ) {
                $sections[] = [
                    'title' =>
                    trim($matches[1]),

                    'body' =>
                    trim($matches[2]),
                ];

                continue;
            }

            $sections[] = [
                'title' =>
                'Ikhtisar',

                'body' =>
                $block,
            ];
        }

        return $sections ?: [
            [
                'title' =>
                'Ringkasan Analisis',

                'body' =>
                $text,
            ],
        ];
    }

    private function generateReportNumber(
        AiReport $report
    ): string {
        $reportCode = match ($report->jenis_laporan) {
            'rekomendasi_restock' =>
            'RESTOCK',

            'laporan_penjualan' =>
            'PENJUALAN',

            default =>
            'STOK',
        };

        $reportDate = $report
            ->created_at
            ?->format('Ymd')
            ?? now()->format('Ymd');

        return sprintf(
            'AI-%s-%s-%04d',
            $reportCode,
            $reportDate,
            $report->id
        );
    }

    private function generateFileName(
        AiReport $report,
        string $reportNumber
    ): string {
        return sprintf(
            '%s-%s.pdf',
            Str::slug(
                $report->jenis_label
            ),
            strtolower(
                $reportNumber
            )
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

    private function ensureOwner(
        AiReport $report
    ): void {
        $user = $this->authenticatedUser();

        abort_unless(
            (int) $report->user_id
                ===
                (int) $user->id,
            403,
            'Anda tidak memiliki akses ke laporan ini.'
        );
    }
}
