@extends('layouts.app')

@section('content')

<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <h2 class="fw-bold mb-1">
                    Tambah Stock Opname
                </h2>

                <p class="text-muted mb-4">
                    Masukkan hasil perhitungan fisik barang.
                </p>

                <div class="alert alert-warning">
                    Jika stok fisik berbeda dari stok sistem, sistem akan langsung melakukan penyesuaian stok dan membuat riwayat transaksi.
                </div>

                <form
                    action="{{ route('stock-opnames.store') }}"
                    method="POST"
                >
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">
                            Barang
                        </label>

                        <select
                            id="product_id"
                            name="product_id"
                            class="form-select @error('product_id') is-invalid @enderror"
                            required
                        >
                            <option
                                value=""
                                data-stock="0"
                                data-unit=""
                            >
                                Pilih Barang
                            </option>

                            @foreach ($products as $product)
                                <option
                                    value="{{ $product->id }}"
                                    data-stock="{{ $product->stok }}"
                                    data-unit="{{ $product->satuan }}"
                                    @selected(old('product_id') == $product->id)
                                >
                                    {{ $product->kode_barang }}
                                    -
                                    {{ $product->nama_barang }}
                                    |
                                    Stok Sistem:
                                    {{ $product->stok }}
                                    {{ $product->satuan }}
                                </option>
                            @endforeach
                        </select>

                        @error('product_id')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                Stok Sistem
                            </label>

                            <input
                                id="stok_sistem_display"
                                type="text"
                                class="form-control"
                                value="-"
                                readonly
                            >
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                Stok Fisik
                            </label>

                            <input
                                id="stok_fisik"
                                type="number"
                                name="stok_fisik"
                                value="{{ old('stok_fisik') }}"
                                class="form-control @error('stok_fisik') is-invalid @enderror"
                                min="0"
                                required
                            >

                            @error('stok_fisik')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Perkiraan Selisih
                        </label>

                        <input
                            id="selisih_display"
                            type="text"
                            class="form-control"
                            value="-"
                            readonly
                        >

                        <div class="form-text">
                            Selisih = stok fisik dikurangi stok sistem.
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">
                            Keterangan
                        </label>

                        <textarea
                            name="keterangan"
                            rows="4"
                            class="form-control @error('keterangan') is-invalid @enderror"
                            placeholder="Contoh: Ditemukan selisih setelah pemeriksaan fisik gudang"
                        >{{ old('keterangan') }}</textarea>

                        @error('keterangan')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="d-flex gap-2">

                        <button
                            type="submit"
                            class="btn btn-primary"
                            onclick="return confirm('Yakin ingin menyimpan stock opname dan menyesuaikan stok?')"
                        >
                            Simpan Stock Opname
                        </button>

                        <a
                            href="{{ route('stock-opnames.index') }}"
                            class="btn btn-secondary"
                        >
                            Kembali
                        </a>

                    </div>

                </form>

            </div>
        </div>

    </div>
</div>

@endsection

@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const productSelect = document.getElementById('product_id');
    const physicalInput = document.getElementById('stok_fisik');

    const systemDisplay = document.getElementById(
        'stok_sistem_display'
    );

    const differenceDisplay = document.getElementById(
        'selisih_display'
    );

    function updateStockInformation() {
        const selectedOption =
            productSelect.options[productSelect.selectedIndex];

        const systemStock = parseInt(
            selectedOption?.dataset.stock ?? 0,
            10
        );

        const unit = selectedOption?.dataset.unit ?? '';

        if (!productSelect.value) {
            systemDisplay.value = '-';
            differenceDisplay.value = '-';
            return;
        }

        systemDisplay.value =
            `${systemStock} ${unit}`;

        if (physicalInput.value === '') {
            differenceDisplay.value = '-';
            return;
        }

        const physicalStock = parseInt(
            physicalInput.value,
            10
        );

        const difference =
            physicalStock - systemStock;

        let label = 'Sesuai';

        if (difference > 0) {
            label = `Lebih ${difference} ${unit}`;
        }

        if (difference < 0) {
            label = `Kurang ${Math.abs(difference)} ${unit}`;
        }

        differenceDisplay.value = label;
    }

    productSelect.addEventListener(
        'change',
        updateStockInformation
    );

    physicalInput.addEventListener(
        'input',
        updateStockInformation
    );

    updateStockInformation();
});
</script>

@endpush
