<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiReport extends Model
{
    use HasFactory;

    public const REPORT_TYPES = [
        'analisis_stok' =>
        'Analisis Kondisi Stok',

        'rekomendasi_restock' =>
        'Rekomendasi Restock',

        'laporan_penjualan' =>
        'Analisis Penjualan',
    ];

    protected $fillable = [
        'user_id',
        'jenis_laporan',
        'periode_hari',
        'periode_awal',
        'periode_akhir',
        'data_ringkasan',
        'hasil_ai',
        'model',
    ];

    protected function casts(): array
    {
        return [
            'periode_hari' => 'integer',
            'periode_awal' => 'date',
            'periode_akhir' => 'date',
            'data_ringkasan' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getJenisLabelAttribute(): string
    {
        return self::REPORT_TYPES[$this->jenis_laporan] ?? 'Laporan Analisis';
    }

    public function isFallback(): bool
    {
        return $this->model === 'local-fallback';
    }

    public function getSumberLabelAttribute(): string
    {
        return $this->isFallback()
            ? 'Analisis Sistem Otomatis'
            : 'Asisten AI';
    }

    /**
     * Membersihkan istilah teknis dan beberapa
     * pernyataan yang kurang tepat dari laporan lama.
     */
    public function getHasilTampilanAttribute(): string
    {
        $text = (string) $this->hasil_ai;

        $patterns = [
            '/\bsistem Laravel\b/iu',
            '/\bLaravel\b/iu',
            '/\bGemini\b/iu',
            '/\bAPI\b/u',
            '/\bJSON\b/u',

            '/\bscore prioritas(?: tertinggi)?\s*\(?\d+\)?/iu',
            '/\bskor prioritas(?: tertinggi)?\s*\(?\d+\)?/iu',

            '/\bstoknya sudah habis terjual\b/iu',
            '/\bstok sudah habis terjual\b/iu',
            '/\btelah habis terjual\b/iu',

            '/\bbarang kurang laku\b/iu',
        ];

        $replacements = [
            'sistem persediaan',
            'sistem persediaan',
            'asisten AI',
            'layanan analisis',
            'data sistem',

            'tingkat prioritas utama',
            'tingkat prioritas utama',

            'stoknya saat ini kosong',
            'stok saat ini kosong',
            'memiliki stok kosong',

            'produk dengan penjualan relatif rendah',
        ];

        $cleanedText = preg_replace(
            $patterns,
            $replacements,
            $text
        );

        return trim(
            $cleanedText ?? $text
        );
    }
}
