<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    public const REASONS = [
        'pembelian' => 'Pembelian',
        'penjualan' => 'Penjualan',
        'retur_masuk' => 'Retur Masuk',
        'retur_keluar' => 'Retur Keluar',
        'barang_rusak' => 'Barang Rusak',
        'penyesuaian' => 'Penyesuaian Stok',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'product_id',
        'user_id',
        'nomor_transaksi',
        'jenis',
        'alasan',
        'jumlah',
        'stok_sebelum',
        'stok_sesudah',
        'tanggal_transaksi',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'stok_sebelum' => 'integer',
            'stok_sesudah' => 'integer',
            'tanggal_transaksi' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getJenisLabelAttribute(): string
    {
        return $this->jenis === 'masuk'
            ? 'Barang Masuk'
            : 'Barang Keluar';
    }

    public function getAlasanLabelAttribute(): string
    {
        return self::REASONS[$this->alasan]
            ?? ucfirst(str_replace('_', ' ', $this->alasan));
    }
}
