<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProductController extends Controller
{
    private const UNITS = [
        'Pcs',
        'Pack',
        'Botol',
        'Dus',
        'Box',
        'Roll',
        'Rim',
        'Unit',
        'Kg',
        'Gram',
        'Liter',
        'Sachet',
    ];

    private const STOCK_STATUSES = [
        'aman',
        'menipis',
        'kosong',
    ];

    private const PRODUCT_STATUSES = [
        'aktif',
        'nonaktif',
    ];

    public function index(Request $request)
    {
        $filters = $this->getFilters($request);

        $categories = Category::query()
            ->orderBy('nama_kategori')
            ->get();

        $query = Product::query()
            ->with('category');

        $this->applyFilters(
            $query,
            $filters
        );

        $products = $query
            ->orderBy('nama_barang')
            ->get();

        return view(
            'products.index',
            [
                'title' =>
                'Data Barang',

                'products' =>
                $products,

                'categories' =>
                $categories,

                'search' =>
                $filters['search'],

                'categoryId' =>
                $filters['category_id'],

                'stockStatus' =>
                $filters['stock_status'],

                'productStatus' =>
                $filters['product_status'],
            ]
        );
    }

    public function create()
    {
        $categories = Category::query()
            ->where('status', true)
            ->orderBy('nama_kategori')
            ->get();

        return view(
            'products.create',
            [
                'title' =>
                'Tambah Barang',

                'categories' =>
                $categories,

                'units' =>
                self::UNITS,
            ]
        );
    }

    public function store(Request $request)
    {
        $validatedData = $this->validateProduct(
            $request
        );

        try {
            DB::transaction(
                function () use ($validatedData) {
                    /*
                     * Kode sementara dibuat pendek agar
                     * aman terhadap batas panjang kolom.
                     */
                    $temporaryCode =
                        'TMP-'
                        . Str::upper(
                            Str::random(5)
                        );

                    $product = Product::create([
                        'category_id' =>
                        $validatedData['category_id'],

                        'kode_barang' =>
                        $temporaryCode,

                        'nama_barang' =>
                        trim(
                            $validatedData['nama_barang']
                        ),

                        'satuan' =>
                        $validatedData['satuan'],

                        'harga_beli' =>
                        $validatedData['harga_beli'],

                        'harga_jual' =>
                        $validatedData['harga_jual'],

                        /*
                         * Stok awal selalu nol.
                         * Stok ditambahkan melalui transaksi stok.
                         */
                        'stok' =>
                        0,

                        'stok_minimum' =>
                        $validatedData['stok_minimum'],

                        'status' =>
                        (bool) $validatedData['status'],
                    ]);

                    $product->update([
                        'kode_barang' =>
                        'BRG-'
                            . str_pad(
                                (string) $product->id,
                                5,
                                '0',
                                STR_PAD_LEFT
                            ),
                    ]);
                }
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Barang gagal ditambahkan. Silakan periksa kembali data yang dimasukkan.'
                );
        }

        return redirect()
            ->route('products.index')
            ->with(
                'success',
                'Barang berhasil ditambahkan.'
            );
    }

    public function edit(Product $product)
    {
        $categories = Category::query()
            ->where(
                function (Builder $query) use ($product) {
                    $query
                        ->where('status', true)
                        ->orWhere(
                            'id',
                            $product->category_id
                        );
                }
            )
            ->orderBy('nama_kategori')
            ->get();

        return view(
            'products.edit',
            [
                'title' =>
                'Edit Barang',

                'product' =>
                $product,

                'categories' =>
                $categories,

                'units' =>
                self::UNITS,
            ]
        );
    }

    public function update(
        Request $request,
        Product $product
    ) {
        $validatedData = $this->validateProduct(
            $request
        );

        try {
            $product->update([
                'category_id' =>
                $validatedData['category_id'],

                'nama_barang' =>
                trim(
                    $validatedData['nama_barang']
                ),

                'satuan' =>
                $validatedData['satuan'],

                'harga_beli' =>
                $validatedData['harga_beli'],

                'harga_jual' =>
                $validatedData['harga_jual'],

                'stok_minimum' =>
                $validatedData['stok_minimum'],

                'status' =>
                (bool) $validatedData['status'],
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Data barang gagal diperbarui.'
                );
        }

        return redirect()
            ->route('products.index')
            ->with(
                'success',
                'Data barang berhasil diperbarui.'
            );
    }

    public function destroy(Product $product)
    {
        $hasMovements = DB::table(
            'stock_movements'
        )
            ->where(
                'product_id',
                $product->id
            )
            ->exists();

        $hasOpnames = DB::table(
            'stock_opnames'
        )
            ->where(
                'product_id',
                $product->id
            )
            ->exists();

        if ($hasMovements || $hasOpnames) {
            return back()->with(
                'error',
                'Barang tidak dapat dihapus karena sudah memiliki histori transaksi atau stock opname. Nonaktifkan barang sebagai gantinya.'
            );
        }

        try {
            $product->delete();
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Barang gagal dihapus.'
            );
        }

        return back()->with(
            'success',
            'Barang berhasil dihapus.'
        );
    }

    public function exportCsv(
        Request $request
    ): StreamedResponse {
        $filters = $this->getFilters(
            $request
        );

        $query = Product::query()
            ->with('category');

        /*
         * Export CSV memakai filter yang sama
         * dengan halaman daftar barang.
         */
        $this->applyFilters(
            $query,
            $filters
        );

        $products = $query
            ->orderBy('nama_barang')
            ->get();

        $fileName =
            'data-barang-'
            . now()->format('Ymd-His')
            . '.csv';

        return response()->streamDownload(
            function () use ($products) {
                $handle = fopen(
                    'php://output',
                    'w'
                );

                if ($handle === false) {
                    return;
                }

                /*
                 * BOM UTF-8 agar karakter terbaca
                 * dengan baik saat dibuka di Excel.
                 */
                fwrite(
                    $handle,
                    "\xEF\xBB\xBF"
                );

                fputcsv(
                    $handle,
                    [
                        'No',
                        'Kode Barang',
                        'Nama Barang',
                        'Kategori',
                        'Satuan',
                        'Harga Beli',
                        'Harga Jual',
                        'Stok',
                        'Stok Minimum',
                        'Status Stok',
                        'Status Barang',
                    ],
                    ';'
                );

                foreach (
                    $products as $index => $product
                ) {
                    $stockStatusLabel = match ($product->status_stok) {
                        'kosong' =>
                        'Kosong',

                        'menipis' =>
                        'Menipis',

                        default =>
                        'Aman',
                    };

                    fputcsv(
                        $handle,
                        [
                            $index + 1,

                            $product->kode_barang,

                            $product->nama_barang,

                            $product
                                ->category
                                ?->nama_kategori
                                ?? '-',

                            $product->satuan,

                            $product->harga_beli,

                            $product->harga_jual,

                            $product->stok,

                            $product->stok_minimum,

                            $stockStatusLabel,

                            $product->status
                                ? 'Aktif'
                                : 'Nonaktif',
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

    private function getFilters(
        Request $request
    ): array {
        $search = trim(
            (string) $request->query(
                'search',
                ''
            )
        );

        $categoryId = trim(
            (string) $request->query(
                'category_id',
                ''
            )
        );

        $stockStatus = trim(
            (string) $request->query(
                'stock_status',
                ''
            )
        );

        $productStatus = trim(
            (string) $request->query(
                'product_status',
                ''
            )
        );

        /*
         * Nilai filter yang tidak dikenal
         * diubah menjadi kosong agar tidak
         * menimbulkan hasil query yang salah.
         */
        if (
            !in_array(
                $stockStatus,
                self::STOCK_STATUSES,
                true
            )
        ) {
            $stockStatus = '';
        }

        if (
            !in_array(
                $productStatus,
                self::PRODUCT_STATUSES,
                true
            )
        ) {
            $productStatus = '';
        }

        if (
            $categoryId !== ''
            && !ctype_digit($categoryId)
        ) {
            $categoryId = '';
        }

        return [
            'search' =>
            $search,

            'category_id' =>
            $categoryId,

            'stock_status' =>
            $stockStatus,

            'product_status' =>
            $productStatus,
        ];
    }

    private function applyFilters(
        Builder $query,
        array $filters
    ): void {
        if ($filters['search'] !== '') {
            $search = $filters['search'];

            $query->where(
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
                        )
                        ->orWhere(
                            'satuan',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhereHas(
                            'category',
                            function (Builder $categoryQuery) use ($search) {
                                $categoryQuery->where(
                                    'nama_kategori',
                                    'like',
                                    "%{$search}%"
                                );
                            }
                        );
                }
            );
        }

        if ($filters['category_id'] !== '') {
            $query->where(
                'category_id',
                (int) $filters['category_id']
            );
        }

        /*
         * Kondisi stok:
         *
         * kosong   = stok <= 0
         * menipis  = stok > 0 dan stok <= stok minimum
         * aman     = stok > stok minimum
         */
        match ($filters['stock_status']) {
            'kosong' =>
            $query->where(
                'stok',
                '<=',
                0
            ),

            'menipis' =>
            $query
                ->where(
                    'stok',
                    '>',
                    0
                )
                ->whereColumn(
                    'stok',
                    '<=',
                    'stok_minimum'
                ),

            'aman' =>
            $query->whereColumn(
                'stok',
                '>',
                'stok_minimum'
            ),

            default =>
            null,
        };

        match ($filters['product_status']) {
            'aktif' =>
            $query->where(
                'status',
                true
            ),

            'nonaktif' =>
            $query->where(
                'status',
                false
            ),

            default =>
            null,
        };
    }

    private function validateProduct(
        Request $request
    ): array {
        return $request->validate(
            [
                'category_id' => [
                    'required',
                    'integer',

                    Rule::exists(
                        'categories',
                        'id'
                    ),
                ],

                'nama_barang' => [
                    'required',
                    'string',
                    'max:150',
                ],

                'satuan' => [
                    'required',
                    'string',

                    Rule::in(
                        self::UNITS
                    ),
                ],

                'harga_beli' => [
                    'required',
                    'numeric',
                    'min:0',
                ],

                'harga_jual' => [
                    'required',
                    'numeric',
                    'min:0',
                ],

                'stok_minimum' => [
                    'required',
                    'integer',
                    'min:0',
                ],

                'status' => [
                    'required',
                    'boolean',
                ],
            ],
            [
                'category_id.required' =>
                'Kategori wajib dipilih.',

                'category_id.exists' =>
                'Kategori yang dipilih tidak ditemukan.',

                'nama_barang.required' =>
                'Nama barang wajib diisi.',

                'nama_barang.max' =>
                'Nama barang maksimal 150 karakter.',

                'satuan.required' =>
                'Satuan barang wajib dipilih.',

                'satuan.in' =>
                'Satuan barang tidak valid.',

                'harga_beli.required' =>
                'Harga beli wajib diisi.',

                'harga_beli.numeric' =>
                'Harga beli harus berupa angka.',

                'harga_beli.min' =>
                'Harga beli tidak boleh bernilai negatif.',

                'harga_jual.required' =>
                'Harga jual wajib diisi.',

                'harga_jual.numeric' =>
                'Harga jual harus berupa angka.',

                'harga_jual.min' =>
                'Harga jual tidak boleh bernilai negatif.',

                'stok_minimum.required' =>
                'Stok minimum wajib diisi.',

                'stok_minimum.integer' =>
                'Stok minimum harus berupa bilangan bulat.',

                'stok_minimum.min' =>
                'Stok minimum tidak boleh bernilai negatif.',

                'status.required' =>
                'Status barang wajib ditentukan.',

                'status.boolean' =>
                'Status barang tidak valid.',
            ]
        );
    }
}
