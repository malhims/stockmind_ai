<?php

namespace App\Services;

class InventoryFallbackReportService
{
    public function generate(
        string $reportType,
        array $analytics
    ): string {
        return match ($reportType) {
            'rekomendasi_restock' =>
            $this->generateRestockReport(
                $analytics
            ),

            'laporan_penjualan' =>
            $this->generateSalesReport(
                $analytics
            ),

            default =>
            $this->generateStockReport(
                $analytics
            ),
        };
    }

    private function generateStockReport(
        array $analytics
    ): string {
        $summary = $analytics['ringkasan'] ?? [];

        $restockItems =
            $analytics['prioritas_restock'] ?? [];

        $bestSellers =
            $analytics['barang_terlaris'] ?? [];

        $slowMovers =
            $analytics['barang_kurang_laku'] ?? [];

        $emptyItems = array_values(
            array_filter(
                $restockItems,
                fn(array $product) =>
                (int) ($product['stok'] ?? 0) === 0
            )
        );

        $lowItems = array_values(
            array_filter(
                $restockItems,
                function (array $product) {
                    $stock = (int) (
                        $product['stok'] ?? 0
                    );

                    $minimum = (int) (
                        $product['stok_minimum'] ?? 0
                    );

                    return $stock > 0
                        && $stock <= $minimum;
                }
            )
        );

        $bestSellerText = $this->productSalesList(
            $bestSellers,
            5
        );

        $slowMoverText = $this->productSalesList(
            $slowMovers,
            5
        );

        $attentionText = $this->restockList(
            $restockItems,
            7
        );

        return <<<REPORT
Laporan Analisis Persediaan Barang

Periode: {$this->value($summary, 'periode_awal')} sampai {$this->value($summary, 'periode_akhir')}

A. Ringkasan Eksekutif

Sistem mencatat {$this->number($summary, 'total_barang')} barang aktif dengan total stok {$this->number($summary, 'total_unit_stok')} unit. Estimasi nilai persediaan berdasarkan harga beli adalah {$this->rupiah($summary['nilai_persediaan'] ?? 0)}.

Selama periode analisis terdapat {$this->number($summary, 'jumlah_transaksi')} transaksi, dengan total {$this->number($summary, 'barang_masuk')} unit barang masuk dan {$this->number($summary, 'barang_keluar')} unit barang keluar.

B. Temuan Utama

Terdapat {$this->number($summary, 'stok_kosong')} barang dengan stok kosong dan {$this->number($summary, 'stok_menipis')} barang dengan stok menipis.

Produk dengan penjualan tertinggi selama periode analisis:
{$bestSellerText}

Produk dengan penjualan relatif rendah selama periode analisis:
{$slowMoverText}

C. Barang yang Membutuhkan Perhatian

Jumlah barang dengan stok kosong adalah {$this->plainCount($emptyItems)}. Jumlah barang dengan stok menipis adalah {$this->plainCount($lowItems)}.

Prioritas penanganan:
{$attentionText}

D. Rekomendasi Tindakan

1. Lakukan pemesanan ulang terlebih dahulu untuk barang dengan stok kosong.
2. Prioritaskan barang menipis yang memiliki penjualan tinggi atau estimasi waktu habis paling pendek.
3. Hindari penambahan stok berlebihan pada produk dengan penjualan relatif rendah selama periode analisis.
4. Lakukan pemeriksaan fisik persediaan secara berkala agar jumlah stok tetap akurat.
5. Evaluasi batas minimum stok berdasarkan pola penjualan aktual.

E. Kesimpulan

Persediaan masih memerlukan pengawasan karena terdapat barang kosong dan barang menipis. Pemesanan ulang perlu mengikuti prioritas dan jumlah rekomendasi yang telah dihitung sistem.

Laporan ini disusun otomatis dari data persediaan karena layanan Asisten AI sementara tidak tersedia.
REPORT;
    }

    private function generateRestockReport(
        array $analytics
    ): string {
        $summary = $analytics['ringkasan'] ?? [];

        $restockItems =
            $analytics['prioritas_restock'] ?? [];

        $priorityText = $this->restockList(
            $restockItems,
            10
        );

        return <<<REPORT
Laporan Rekomendasi Restock

Periode: {$this->value($summary, 'periode_awal')} sampai {$this->value($summary, 'periode_akhir')}

A. Ringkasan Eksekutif

Terdapat {$this->number($summary, 'stok_kosong')} barang dengan stok kosong dan {$this->number($summary, 'stok_menipis')} barang dengan stok menipis.

Sistem menggunakan stok saat ini, batas minimum, jumlah penjualan, rata-rata penjualan harian, dan estimasi waktu habis untuk menentukan kebutuhan pemesanan ulang.

B. Temuan Utama

Total persediaan saat ini adalah {$this->number($summary, 'total_unit_stok')} unit. Estimasi nilai persediaan berdasarkan harga beli adalah {$this->rupiah($summary['nilai_persediaan'] ?? 0)}.

Total unit yang terjual selama periode analisis adalah {$this->number($summary, 'total_unit_terjual')} unit.

C. Barang yang Membutuhkan Perhatian

{$priorityText}

D. Rekomendasi Tindakan

1. Barang dengan stok kosong harus masuk dalam pemesanan paling awal.
2. Barang yang berada di bawah batas minimum perlu dipesan sesuai jumlah restock yang direkomendasikan sistem.
3. Barang dengan estimasi habis kurang dari tujuh hari perlu dipantau secara rutin.
4. Jumlah pemesanan tetap perlu mempertimbangkan kemampuan modal dan kapasitas penyimpanan.
5. Setelah barang diterima, catat sebagai transaksi barang masuk agar riwayat persediaan tetap konsisten.

E. Kesimpulan

Restock perlu difokuskan pada barang kosong dan barang menipis dengan tingkat penjualan tinggi. Jumlah rekomendasi telah dihitung berdasarkan data persediaan dan transaksi pada periode analisis.

Laporan ini disusun otomatis dari data persediaan karena layanan Asisten AI sementara tidak tersedia.
REPORT;
    }

    private function generateSalesReport(
        array $analytics
    ): string {
        $summary = $analytics['ringkasan'] ?? [];

        $bestSellers =
            $analytics['barang_terlaris'] ?? [];

        $slowMovers =
            $analytics['barang_kurang_laku'] ?? [];

        $bestSellerText = $this->productSalesList(
            $bestSellers,
            10
        );

        $slowMoverText = $this->productSalesList(
            $slowMovers,
            10
        );

        return <<<REPORT
Laporan Analisis Penjualan

Periode: {$this->value($summary, 'periode_awal')} sampai {$this->value($summary, 'periode_akhir')}

A. Ringkasan Eksekutif

Selama periode analisis tercatat {$this->number($summary, 'total_unit_terjual')} unit terjual.

Total barang keluar adalah {$this->number($summary, 'barang_keluar')} unit. Barang keluar dapat mencakup transaksi penjualan, penyesuaian stok, barang rusak, retur keluar, atau transaksi lainnya.

B. Temuan Utama

Produk dengan penjualan tertinggi selama periode analisis:
{$bestSellerText}

Produk dengan penjualan relatif rendah selama periode analisis:
{$slowMoverText}

C. Barang yang Membutuhkan Perhatian

Produk dengan penjualan tinggi perlu dijaga ketersediaannya agar tidak kehilangan peluang penjualan.

Produk dengan penjualan relatif rendah perlu dievaluasi sebelum dilakukan penambahan stok dalam jumlah besar. Kondisi ini hanya menggambarkan periode analisis yang dipilih dan bukan kesimpulan permanen mengenai performa produk.

D. Rekomendasi Tindakan

1. Pertahankan stok pengaman untuk produk dengan penjualan tertinggi.
2. Sesuaikan batas minimum berdasarkan rata-rata penjualan harian.
3. Hindari restock berlebihan untuk produk dengan penjualan rendah dan stok yang masih tinggi.
4. Pertimbangkan promosi, penataan ulang produk, atau evaluasi harga untuk meningkatkan penjualan.
5. Pisahkan transaksi penjualan dari barang rusak dan penyesuaian agar laporan penjualan tetap akurat.

E. Kesimpulan

Data menunjukkan adanya perbedaan tingkat pergerakan antarproduk. Produk dengan penjualan tinggi memerlukan pengadaan yang lebih disiplin, sedangkan produk dengan penjualan relatif rendah memerlukan pengendalian pembelian.

Laporan ini disusun otomatis dari data persediaan karena layanan Asisten AI sementara tidak tersedia.
REPORT;
    }

    private function productSalesList(
        array $products,
        int $limit
    ): string {
        $products = array_slice(
            $products,
            0,
            $limit
        );

        if ($products === []) {
            return 'Data penjualan belum tersedia.';
        }

        $lines = [];

        foreach ($products as $index => $product) {
            $number = $index + 1;

            $name = $product['nama_barang']
                ?? 'Barang tidak diketahui';

            $sold = number_format(
                (int) (
                    $product['total_terjual']
                    ?? 0
                ),
                0,
                ',',
                '.'
            );

            $unit = $product['satuan']
                ?? 'unit';

            $lines[] =
                "{$number}. {$name}: {$sold} {$unit} terjual selama periode analisis.";
        }

        return implode("\n", $lines);
    }

    private function restockList(
        array $products,
        int $limit
    ): string {
        $products = array_slice(
            $products,
            0,
            $limit
        );

        if ($products === []) {
            return 'Tidak ada barang yang membutuhkan restock.';
        }

        $lines = [];

        foreach ($products as $index => $product) {
            $number = $index + 1;

            $name = $product['nama_barang']
                ?? 'Barang tidak diketahui';

            $stock = number_format(
                (int) ($product['stok'] ?? 0),
                0,
                ',',
                '.'
            );

            $minimum = number_format(
                (int) (
                    $product['stok_minimum']
                    ?? 0
                ),
                0,
                ',',
                '.'
            );

            $restock = number_format(
                (int) (
                    $product['rekomendasi_restock']
                    ?? 0
                ),
                0,
                ',',
                '.'
            );

            $unit = $product['satuan']
                ?? 'unit';

            $estimate =
                $product['estimasi_hari_habis']
                ?? null;

            if ((int) ($product['stok'] ?? 0) === 0) {
                $estimateText =
                    'stok saat ini kosong';
            } elseif ($estimate === null) {
                $estimateText =
                    'estimasi waktu habis belum dapat ditentukan';
            } elseif ((float) $estimate <= 0) {
                $estimateText =
                    'stok saat ini kosong';
            } else {
                $estimateText =
                    "estimasi stok tersedia sekitar {$estimate} hari";
            }

            $lines[] =
                "{$number}. {$name}: stok {$stock} {$unit}, batas minimum {$minimum} {$unit}, rekomendasi restock {$restock} {$unit}, {$estimateText}.";
        }

        return implode("\n", $lines);
    }

    private function number(
        array $summary,
        string $key
    ): string {
        return number_format(
            (int) ($summary[$key] ?? 0),
            0,
            ',',
            '.'
        );
    }

    private function rupiah(
        mixed $value
    ): string {
        return 'Rp'
            . number_format(
                (float) $value,
                0,
                ',',
                '.'
            );
    }

    private function value(
        array $summary,
        string $key
    ): string {
        return (string) (
            $summary[$key] ?? '-'
        );
    }

    private function plainCount(
        array $items
    ): string {
        return number_format(
            count($items),
            0,
            ',',
            '.'
        );
    }
}
