<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StockMovementController extends Controller
{
    private const REASONS_BY_TYPE = [
        'masuk' => [
            [
                'value' => 'pembelian',
                'label' => 'Pembelian',
            ],
            [
                'value' => 'retur_penjualan',
                'label' => 'Retur Penjualan',
            ],
            [
                'value' => 'penyesuaian_stok',
                'label' => 'Penyesuaian Stok',
            ],
            [
                'value' => 'lainnya',
                'label' => 'Lainnya',
            ],
        ],

        'keluar' => [
            [
                'value' => 'penjualan',
                'label' => 'Penjualan',
            ],
            [
                'value' => 'barang_rusak',
                'label' => 'Barang Rusak',
            ],
            [
                'value' => 'retur_pembelian',
                'label' => 'Retur Pembelian',
            ],
            [
                'value' => 'penyesuaian_stok',
                'label' => 'Penyesuaian Stok',
            ],
            [
                'value' => 'lainnya',
                'label' => 'Lainnya',
            ],
        ],
    ];

    public function index(Request $request)
    {
        $search = trim(
            (string) $request->query('search', '')
        );

        $jenis = trim(
            (string) $request->query('jenis', '')
        );

        $tanggalAwal = trim(
            (string) $request->query('tanggal_awal', '')
        );

        $tanggalAkhir = trim(
            (string) $request->query('tanggal_akhir', '')
        );

        $query = StockMovement::query()
            ->with([
                'product.category',
                'user',
            ]);

        if ($search !== '') {
            $query->where(
                function (Builder $movementQuery) use ($search) {
                    $movementQuery
                        ->where(
                            'nomor_transaksi',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhereHas(
                            'product',
                            function (Builder $productQuery) use ($search) {
                                $productQuery
                                    ->where(
                                        'kode_barang',
                                        'like',
                                        "%{$search}%"
                                    )
                                    ->orWhere(
                                        'nama_barang',
                                        'like',
                                        "%{$search}%"
                                    );
                            }
                        )
                        ->orWhereHas(
                            'user',
                            function (Builder $userQuery) use ($search) {
                                $userQuery->where(
                                    'name',
                                    'like',
                                    "%{$search}%"
                                );
                            }
                        );
                }
            );
        }

        if (
            in_array(
                $jenis,
                [
                    'masuk',
                    'keluar',
                ],
                true
            )
        ) {
            $query->where(
                'jenis',
                $jenis
            );
        }

        if ($tanggalAwal !== '') {
            $query->whereDate(
                'tanggal_transaksi',
                '>=',
                $tanggalAwal
            );
        }

        if ($tanggalAkhir !== '') {
            $query->whereDate(
                'tanggal_transaksi',
                '<=',
                $tanggalAkhir
            );
        }

        $movements = $query
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->get();

        return view(
            'stock_movements.index',
            [
                'title' => 'Transaksi Stok',
                'movements' => $movements,
                'search' => $search,
                'jenis' => $jenis,
                'tanggalAwal' => $tanggalAwal,
                'tanggalAkhir' => $tanggalAkhir,
            ]
        );
    }

    public function create()
    {
        $products = Product::query()
            ->with('category')
            ->where('status', true)
            ->orderBy('nama_barang')
            ->get();

        return view(
            'stock_movements.create',
            [
                'title' => 'Tambah Transaksi Stok',
                'products' => $products,
                'reasonsByType' => self::REASONS_BY_TYPE,
            ]
        );
    }

    public function store(Request $request)
    {
        $allReasons = array_unique(
            array_merge(
                $this->reasonValues('masuk'),
                $this->reasonValues('keluar')
            )
        );

        $validatedData = $request->validate(
            [
                'product_id' => [
                    'required',
                    'integer',
                    Rule::exists('products', 'id'),
                ],

                'jenis' => [
                    'required',
                    Rule::in([
                        'masuk',
                        'keluar',
                    ]),
                ],

                'alasan' => [
                    'required',
                    Rule::in($allReasons),
                ],

                'jumlah' => [
                    'required',
                    'integer',
                    'min:1',
                ],

                'keterangan' => [
                    'nullable',
                    'string',
                    'max:500',
                ],
            ],
            [
                'product_id.required' =>
                'Barang wajib dipilih.',

                'product_id.exists' =>
                'Barang yang dipilih tidak ditemukan.',

                'jenis.required' =>
                'Jenis transaksi wajib dipilih.',

                'jenis.in' =>
                'Jenis transaksi tidak valid.',

                'alasan.required' =>
                'Alasan transaksi wajib dipilih.',

                'alasan.in' =>
                'Alasan transaksi tidak valid.',

                'jumlah.required' =>
                'Jumlah transaksi wajib diisi.',

                'jumlah.integer' =>
                'Jumlah transaksi harus berupa bilangan bulat.',

                'jumlah.min' =>
                'Jumlah transaksi minimal satu.',

                'keterangan.max' =>
                'Keterangan maksimal 500 karakter.',
            ]
        );

        $allowedReasons = $this->reasonValues(
            $validatedData['jenis']
        );

        if (
            !in_array(
                $validatedData['alasan'],
                $allowedReasons,
                true
            )
        ) {
            throw ValidationException::withMessages([
                'alasan' =>
                'Alasan tidak sesuai dengan jenis transaksi yang dipilih.',
            ]);
        }

        $user = $request->user();

        abort_unless(
            $user instanceof User,
            401,
            'Silakan login terlebih dahulu.'
        );

        try {
            DB::transaction(
                function () use (
                    $validatedData,
                    $user
                ) {
                    $product = Product::query()
                        ->where(
                            'id',
                            $validatedData['product_id']
                        )
                        ->where(
                            'status',
                            true
                        )
                        ->lockForUpdate()
                        ->first();

                    if (!$product) {
                        throw ValidationException::withMessages([
                            'product_id' =>
                            'Barang tidak ditemukan atau sedang nonaktif.',
                        ]);
                    }

                    $stockBefore =
                        (int) $product->stok;

                    $quantity =
                        (int) $validatedData['jumlah'];

                    if (
                        $validatedData['jenis']
                        ===
                        'masuk'
                    ) {
                        $stockAfter =
                            $stockBefore + $quantity;
                    } else {
                        $stockAfter =
                            $stockBefore - $quantity;
                    }

                    if ($stockAfter < 0) {
                        throw ValidationException::withMessages([
                            'jumlah' =>
                            "Stok tidak mencukupi. Stok tersedia hanya {$stockBefore} {$product->satuan}.",
                        ]);
                    }

                    $transactionNumber =
                        'STK-'
                        . now()->format('YmdHis')
                        . '-'
                        . Str::upper(
                            Str::random(4)
                        );

                    StockMovement::create([
                        'product_id' =>
                        $product->id,

                        'user_id' =>
                        $user->id,

                        'nomor_transaksi' =>
                        $transactionNumber,

                        /*
                         * Tanggal dan waktu transaksi dibuat
                         * otomatis oleh server.
                         */
                        'tanggal_transaksi' =>
                        now(),

                        'jenis' =>
                        $validatedData['jenis'],

                        'alasan' =>
                        $validatedData['alasan'],

                        'jumlah' =>
                        $quantity,

                        'stok_sebelum' =>
                        $stockBefore,

                        'stok_sesudah' =>
                        $stockAfter,

                        'keterangan' =>
                        isset(
                            $validatedData['keterangan']
                        )
                            ? trim(
                                $validatedData['keterangan']
                            )
                            : null,
                    ]);

                    $product->update([
                        'stok' => $stockAfter,
                    ]);
                }
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Transaksi stok gagal disimpan. Silakan periksa kembali data transaksi.'
                );
        }

        return redirect()
            ->route(
                'stock-movements.index'
            )
            ->with(
                'success',
                'Transaksi stok berhasil ditambahkan.'
            );
    }

    public function exportCsv(
        Request $request
    ): StreamedResponse {
        $search = trim(
            (string) $request->query('search', '')
        );

        $jenis = trim(
            (string) $request->query('jenis', '')
        );

        $tanggalAwal = trim(
            (string) $request->query('tanggal_awal', '')
        );

        $tanggalAkhir = trim(
            (string) $request->query('tanggal_akhir', '')
        );

        $query = StockMovement::query()
            ->with([
                'product.category',
                'user',
            ]);

        if ($search !== '') {
            $query->where(
                function (Builder $movementQuery) use ($search) {
                    $movementQuery
                        ->where(
                            'nomor_transaksi',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhereHas(
                            'product',
                            function (Builder $productQuery) use ($search) {
                                $productQuery
                                    ->where(
                                        'kode_barang',
                                        'like',
                                        "%{$search}%"
                                    )
                                    ->orWhere(
                                        'nama_barang',
                                        'like',
                                        "%{$search}%"
                                    );
                            }
                        )
                        ->orWhereHas(
                            'user',
                            function (Builder $userQuery) use ($search) {
                                $userQuery->where(
                                    'name',
                                    'like',
                                    "%{$search}%"
                                );
                            }
                        );
                }
            );
        }

        if (
            in_array(
                $jenis,
                [
                    'masuk',
                    'keluar',
                ],
                true
            )
        ) {
            $query->where(
                'jenis',
                $jenis
            );
        }

        if ($tanggalAwal !== '') {
            $query->whereDate(
                'tanggal_transaksi',
                '>=',
                $tanggalAwal
            );
        }

        if ($tanggalAkhir !== '') {
            $query->whereDate(
                'tanggal_transaksi',
                '<=',
                $tanggalAkhir
            );
        }

        $movements = $query
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->get();

        $fileName =
            'transaksi-stok-'
            . now()->format('Ymd-His')
            . '.csv';

        return response()->streamDownload(
            function () use ($movements) {
                $handle = fopen(
                    'php://output',
                    'w'
                );

                if ($handle === false) {
                    return;
                }

                fwrite(
                    $handle,
                    "\xEF\xBB\xBF"
                );

                fputcsv(
                    $handle,
                    [
                        'No',
                        'Nomor Transaksi',
                        'Tanggal',
                        'Kode Barang',
                        'Nama Barang',
                        'Kategori',
                        'Jenis',
                        'Alasan',
                        'Jumlah',
                        'Satuan',
                        'Stok Sebelum',
                        'Stok Sesudah',
                        'Petugas',
                        'Keterangan',
                    ],
                    ';'
                );

                foreach (
                    $movements as $index => $movement
                ) {
                    fputcsv(
                        $handle,
                        [
                            $index + 1,

                            $movement->nomor_transaksi,

                            $movement
                                ->tanggal_transaksi
                                ?->format('d-m-Y H:i')
                                ?? '-',

                            $movement
                                ->product
                                ?->kode_barang
                                ?? '-',

                            $movement
                                ->product
                                ?->nama_barang
                                ?? '-',

                            $movement
                                ->product
                                ?->category
                                ?->nama_kategori
                                ?? '-',

                            $movement->jenis
                                === 'masuk'
                                ? 'Barang Masuk'
                                : 'Barang Keluar',

                            $this->reasonLabel(
                                $movement->jenis,
                                $movement->alasan
                            ),

                            $movement->jumlah,

                            $movement
                                ->product
                                ?->satuan
                                ?? '-',

                            $movement->stok_sebelum,

                            $movement->stok_sesudah,

                            $movement
                                ->user
                                ?->name
                                ?? '-',

                            $movement->keterangan
                                ?? '-',
                        ],
                        ';'
                    );
                }

                fclose($handle);
            },
            $fileName,
            [
                'Content-Type' =>
                'text/csv; charset=UTF-8',
            ]
        );
    }

    private function reasonValues(
        string $type
    ): array {
        return array_column(
            self::REASONS_BY_TYPE[$type] ?? [],
            'value'
        );
    }

    private function reasonLabel(
        string $type,
        string $reason
    ): string {
        foreach (
            self::REASONS_BY_TYPE[$type] ?? []
            as $reasonItem
        ) {
            if (
                $reasonItem['value']
                ===
                $reason
            ) {
                return $reasonItem['label'];
            }
        }

        return ucwords(
            str_replace(
                '_',
                ' ',
                $reason
            )
        );
    }
}
