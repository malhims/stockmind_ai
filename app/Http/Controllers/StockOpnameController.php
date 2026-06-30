<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockOpnameController extends Controller
{
    public function index(Request $request)
    {
        $this->validateFilters($request);

        $opnames = $this->filteredQuery($request)
            ->orderByDesc('tanggal_opname')
            ->orderByDesc('id')
            ->get();

        return view('stock_opnames.index', [
            'title' => 'Stock Opname',

            'opnames' => $opnames,

            'search' => trim(
                (string) $request->query('search')
            ),

            'statusSelisih' => trim(
                (string) $request->query('status_selisih')
            ),

            'tanggalAwal' => trim(
                (string) $request->query('tanggal_awal')
            ),

            'tanggalAkhir' => trim(
                (string) $request->query('tanggal_akhir')
            ),
        ]);
    }

    public function create()
    {
        $products = Product::with('category')
            ->where('status', true)
            ->orderBy('nama_barang')
            ->get();

        if ($products->isEmpty()) {
            return redirect()
                ->route('products.create')
                ->with(
                    'error',
                    'Tambahkan barang aktif terlebih dahulu sebelum melakukan stock opname.'
                );
        }

        return view('stock_opnames.create', [
            'title' => 'Tambah Stock Opname',
            'products' => $products,
        ]);
    }

    public function store(Request $request)
    {
        $user = $this->authenticatedUser();

        $validatedData = $request->validate(
            [
                'product_id' => [
                    'required',
                    'integer',

                    Rule::exists(
                        'products',
                        'id'
                    )->where(function ($query) {
                        $query->where(
                            'status',
                            true
                        );
                    }),
                ],

                'stok_fisik' => [
                    'required',
                    'integer',
                    'min:0',
                    'max:999999999',
                ],

                'keterangan' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ],
            [
                'product_id.required' =>
                'Barang wajib dipilih.',

                'product_id.exists' =>
                'Barang tidak ditemukan atau sedang nonaktif.',

                'stok_fisik.required' =>
                'Stok fisik wajib diisi.',

                'stok_fisik.integer' =>
                'Stok fisik harus berupa angka bulat.',

                'stok_fisik.min' =>
                'Stok fisik tidak boleh negatif.',

                'keterangan.max' =>
                'Keterangan maksimal 2000 karakter.',
            ]
        );

        DB::transaction(function () use (
            $validatedData,
            $user
        ) {
            $product = Product::query()
                ->whereKey(
                    $validatedData['product_id']
                )
                ->lockForUpdate()
                ->firstOrFail();

            if (!$product->status) {
                throw ValidationException::withMessages([
                    'product_id' =>
                    'Barang sedang nonaktif dan tidak dapat digunakan.',
                ]);
            }

            $nomorOpname =
                $this->generateOpnameNumber();

            $stokSistem = (int) $product->stok;

            $stokFisik =
                (int) $validatedData['stok_fisik'];

            /*
             * Selisih positif berarti stok fisik lebih.
             * Selisih negatif berarti stok fisik kurang.
             */
            $selisih =
                $stokFisik - $stokSistem;

            $statusSelisih = match (true) {
                $selisih > 0 => 'lebih',
                $selisih < 0 => 'kurang',
                default => 'sesuai',
            };

            $stockMovementId = null;

            /*
             * Jika terdapat selisih, sistem membuat
             * transaksi penyesuaian stok otomatis.
             */
            if ($selisih !== 0) {
                $jenisTransaksi =
                    $selisih > 0
                    ? 'masuk'
                    : 'keluar';

                $jumlahPenyesuaian =
                    abs($selisih);

                $movement =
                    StockMovement::create([
                        'product_id' =>
                        $product->id,

                        'user_id' =>
                        $user->id,

                        'nomor_transaksi' =>
                        $this->generateTransactionNumber(),

                        'jenis' =>
                        $jenisTransaksi,

                        'alasan' =>
                        'penyesuaian',

                        'jumlah' =>
                        $jumlahPenyesuaian,

                        'stok_sebelum' =>
                        $stokSistem,

                        'stok_sesudah' =>
                        $stokFisik,

                        'tanggal_transaksi' =>
                        now(),

                        'keterangan' =>
                        'Penyesuaian otomatis berdasarkan stock opname '
                            . $nomorOpname
                            . '.',
                    ]);

                $stockMovementId =
                    $movement->id;
            }

            /*
             * Stok barang disamakan dengan hasil
             * pemeriksaan fisik.
             */
            $product->update([
                'stok' => $stokFisik,
            ]);

            StockOpname::create([
                'product_id' =>
                $product->id,

                'user_id' =>
                $user->id,

                'stock_movement_id' =>
                $stockMovementId,

                'nomor_opname' =>
                $nomorOpname,

                'tanggal_opname' =>
                now(),

                'stok_sistem' =>
                $stokSistem,

                'stok_fisik' =>
                $stokFisik,

                'selisih' =>
                $selisih,

                'status_selisih' =>
                $statusSelisih,

                'keterangan' =>
                $validatedData['keterangan']
                    ?? null,
            ]);
        });

        return redirect()
            ->route('stock-opnames.index')
            ->with(
                'success',
                'Stock opname berhasil disimpan dan stok barang telah disesuaikan.'
            );
    }

    public function exportCsv(Request $request)
    {
        $this->validateFilters($request);

        $query = $this->filteredQuery($request)
            ->orderByDesc('tanggal_opname')
            ->orderByDesc('id');

        $fileName =
            $this->generateExportFileName(
                $request
            );

        return response()->streamDownload(
            function () use ($query) {
                $handle = fopen(
                    'php://output',
                    'w'
                );

                if ($handle === false) {
                    return;
                }

                /*
                 * UTF-8 BOM agar karakter Indonesia
                 * tampil benar di Microsoft Excel.
                 */
                fwrite(
                    $handle,
                    "\xEF\xBB\xBF"
                );

                $this->writeCsvRow(
                    $handle,
                    [
                        'No',
                        'Nomor Stock Opname',
                        'Tanggal Pemeriksaan',
                        'Kode Barang',
                        'Nama Barang',
                        'Kategori',
                        'Satuan',
                        'Stok Sistem',
                        'Stok Fisik',
                        'Selisih',
                        'Status Hasil',
                        'Petugas',
                        'Nomor Transaksi Penyesuaian',
                        'Keterangan',
                    ]
                );

                $number = 1;

                foreach (
                    $query->lazy(500)
                    as $opname
                ) {
                    $this->writeCsvRow(
                        $handle,
                        [
                            $number,

                            $opname->nomor_opname,

                            $opname
                                ->tanggal_opname
                                ?->format(
                                    'd-m-Y H:i'
                                )
                                ?? '-',

                            $opname
                                ->product
                                ?->kode_barang
                                ?? '-',

                            $opname
                                ->product
                                ?->nama_barang
                                ?? '-',

                            $opname
                                ->product
                                ?->category
                                ?->nama_kategori
                                ?? '-',

                            $opname
                                ->product
                                ?->satuan
                                ?? '-',

                            $opname->stok_sistem,

                            $opname->stok_fisik,

                            $this->formatDifference(
                                (int) $opname->selisih
                            ),

                            $this->getDifferenceStatusLabel(
                                $opname->status_selisih
                            ),

                            $opname
                                ->user
                                ?->name
                                ?? '-',

                            $opname
                                ->stockMovement
                                ?->nomor_transaksi
                                ?? '-',

                            $opname
                                ->keterangan
                                ?: '-',
                        ]
                    );

                    $number++;
                }

                fclose($handle);
            },
            $fileName,
            [
                'Content-Type' =>
                'text/csv; charset=UTF-8',

                'Cache-Control' =>
                'no-store, no-cache, must-revalidate',
            ]
        );
    }

    private function filteredQuery(
        Request $request
    ): Builder {
        $search = trim(
            (string) $request->query('search')
        );

        $statusSelisih = trim(
            (string) $request->query(
                'status_selisih'
            )
        );

        $tanggalAwal = trim(
            (string) $request->query(
                'tanggal_awal'
            )
        );

        $tanggalAkhir = trim(
            (string) $request->query(
                'tanggal_akhir'
            )
        );

        return StockOpname::query()
            ->with([
                'product.category',
                'user',
                'stockMovement',
            ])
            ->when(
                $search !== '',
                function (
                    Builder $query
                ) use ($search) {
                    $query->where(
                        function (
                            Builder $subQuery
                        ) use ($search) {
                            $subQuery
                                ->where(
                                    'nomor_opname',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhereHas(
                                    'product',
                                    function (
                                        Builder $productQuery
                                    ) use ($search) {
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
                                    function (
                                        Builder $userQuery
                                    ) use ($search) {
                                        $userQuery->where(
                                            'name',
                                            'like',
                                            "%{$search}%"
                                        );
                                    }
                                )
                                ->orWhereHas(
                                    'stockMovement',
                                    function (
                                        Builder $movementQuery
                                    ) use ($search) {
                                        $movementQuery->where(
                                            'nomor_transaksi',
                                            'like',
                                            "%{$search}%"
                                        );
                                    }
                                );
                        }
                    );
                }
            )
            ->when(
                in_array(
                    $statusSelisih,
                    [
                        'sesuai',
                        'lebih',
                        'kurang',
                    ],
                    true
                ),
                function (
                    Builder $query
                ) use ($statusSelisih) {
                    $query->where(
                        'status_selisih',
                        $statusSelisih
                    );
                }
            )
            ->when(
                $tanggalAwal !== '',
                function (
                    Builder $query
                ) use ($tanggalAwal) {
                    $query->whereDate(
                        'tanggal_opname',
                        '>=',
                        $tanggalAwal
                    );
                }
            )
            ->when(
                $tanggalAkhir !== '',
                function (
                    Builder $query
                ) use ($tanggalAkhir) {
                    $query->whereDate(
                        'tanggal_opname',
                        '<=',
                        $tanggalAkhir
                    );
                }
            );
    }

    private function validateFilters(
        Request $request
    ): void {
        $request->validate(
            [
                'search' => [
                    'nullable',
                    'string',
                    'max:150',
                ],

                'status_selisih' => [
                    'nullable',

                    Rule::in([
                        'sesuai',
                        'lebih',
                        'kurang',
                    ]),
                ],

                'tanggal_awal' => [
                    'nullable',
                    'date',
                ],

                'tanggal_akhir' => [
                    'nullable',
                    'date',
                    'after_or_equal:tanggal_awal',
                ],
            ],
            [
                'status_selisih.in' =>
                'Filter status stock opname tidak valid.',

                'tanggal_awal.date' =>
                'Tanggal awal tidak valid.',

                'tanggal_akhir.date' =>
                'Tanggal akhir tidak valid.',

                'tanggal_akhir.after_or_equal' =>
                'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.',
            ]
        );
    }

    private function generateOpnameNumber(): string
    {
        do {
            $number = 'OPN-'
                . now()->format(
                    'YmdHis'
                )
                . '-'
                . Str::upper(
                    Str::random(4)
                );
        } while (
            StockOpname::where(
                'nomor_opname',
                $number
            )->exists()
        );

        return $number;
    }

    private function generateTransactionNumber(): string
    {
        do {
            $number = 'STK-'
                . now()->format(
                    'YmdHis'
                )
                . '-'
                . Str::upper(
                    Str::random(4)
                );
        } while (
            StockMovement::where(
                'nomor_transaksi',
                $number
            )->exists()
        );

        return $number;
    }

    private function generateExportFileName(
        Request $request
    ): string {
        $tanggalAwal = trim(
            (string) $request->query(
                'tanggal_awal'
            )
        );

        $tanggalAkhir = trim(
            (string) $request->query(
                'tanggal_akhir'
            )
        );

        if (
            $tanggalAwal !== ''
            && $tanggalAkhir !== ''
        ) {
            return 'stock-opname-'
                . $tanggalAwal
                . '-sampai-'
                . $tanggalAkhir
                . '.csv';
        }

        return 'stock-opname-'
            . now()->format('Y-m-d-His')
            . '.csv';
    }

    private function getDifferenceStatusLabel(
        string $status
    ): string {
        return match ($status) {
            'lebih' => 'Stok Lebih',
            'kurang' => 'Stok Kurang',
            default => 'Sesuai',
        };
    }

    private function formatDifference(
        int $difference
    ): string {
        if ($difference > 0) {
            return '+' . $difference;
        }

        return (string) $difference;
    }

    private function writeCsvRow(
        $handle,
        array $values
    ): void {
        $safeValues = array_map(
            function ($value) {
                return $this->sanitizeCsvValue(
                    $value
                );
            },
            $values
        );

        fputcsv(
            $handle,
            $safeValues,
            ';'
        );
    }

    private function sanitizeCsvValue(
        mixed $value
    ): string {
        $text = (string) $value;

        $text = str_replace(
            ["\r\n", "\r"],
            "\n",
            $text
        );

        /*
         * Mencegah spreadsheet mengeksekusi
         * isi sel sebagai formula.
         */
        if (
            preg_match(
                '/^[=+\-@]/',
                ltrim($text)
            ) === 1
        ) {
            return "'" . $text;
        }

        return $text;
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
