@extends('layouts.app')

@section('content')

    <div class="page-header">
        <div>
            <h1 class="page-title">
                Tambah Transaksi Stok
            </h1>

            <p class="page-subtitle">
                Catat barang masuk atau barang keluar.
            </p>
        </div>
    </div>

    <div
        class="panel-card"
        style="max-width: 980px; margin-inline: auto;"
    >
        <div class="card-body">

            <div class="alert alert-info mb-4">
                Tanggal dan waktu transaksi dicatat otomatis oleh sistem.
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>
                        Data belum dapat disimpan.
                    </strong>

                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>
                                {{ $error }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                id="stockMovementForm"
                action="{{ route('stock-movements.store') }}"
                method="POST"
                novalidate
            >
                @csrf

                <div class="mb-3">
                    <label
                        for="product_id"
                        class="form-label"
                    >
                        Barang
                    </label>

                    <select
                        id="product_id"
                        name="product_id"
                        class="form-select @error('product_id') is-invalid @enderror"
                        required
                    >
                        <option value="">
                            Pilih Barang
                        </option>

                        @foreach ($products as $product)
                            <option
                                value="{{ $product->id }}"
                                data-stock="{{ $product->stok }}"
                                data-unit="{{ $product->satuan }}"
                                @selected(
                                    (string) old('product_id')
                                    ===
                                    (string) $product->id
                                )
                            >
                                {{ $product->kode_barang }}
                                -
                                {{ $product->nama_barang }}
                                |
                                Stok:
                                {{ number_format(
                                    $product->stok,
                                    0,
                                    ',',
                                    '.'
                                ) }}
                                {{ $product->satuan }}
                            </option>
                        @endforeach
                    </select>

                    @error('product_id')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <div
                        id="stockInformation"
                        class="form-text mt-2"
                    ></div>
                </div>

                <div class="row g-3 mb-3">

                    <div class="col-md-6">
                        <label
                            for="jenis"
                            class="form-label"
                        >
                            Jenis Transaksi
                        </label>

                        <select
                            id="jenis"
                            name="jenis"
                            class="form-select @error('jenis') is-invalid @enderror"
                            required
                        >
                            <option value="">
                                Pilih Jenis
                            </option>

                            <option
                                value="masuk"
                                @selected(old('jenis') === 'masuk')
                            >
                                Barang Masuk
                            </option>

                            <option
                                value="keluar"
                                @selected(old('jenis') === 'keluar')
                            >
                                Barang Keluar
                            </option>
                        </select>

                        @error('jenis')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label
                            for="alasan"
                            class="form-label"
                        >
                            Alasan
                        </label>

                        <select
                            id="alasan"
                            name="alasan"
                            class="form-select @error('alasan') is-invalid @enderror"
                            required
                            disabled
                        >
                            <option value="">
                                Pilih Alasan
                            </option>
                        </select>

                        @error('alasan')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                </div>

                <div class="mb-3">
                    <label
                        for="jumlah"
                        class="form-label"
                    >
                        Jumlah
                    </label>

                    <div class="input-group">
                        <input
                            id="jumlah"
                            type="number"
                            name="jumlah"
                            value="{{ old('jumlah', 1) }}"
                            min="1"
                            step="1"
                            class="form-control @error('jumlah') is-invalid @enderror"
                            required
                        >

                        <span
                            id="unitLabel"
                            class="input-group-text"
                        >
                            Unit
                        </span>

                        @error('jumlah')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div
                        id="quantityWarning"
                        class="form-text text-danger mt-2 d-none"
                    ></div>
                </div>

                <div class="mb-4">
                    <label
                        for="keterangan"
                        class="form-label"
                    >
                        Keterangan
                    </label>

                    <textarea
                        id="keterangan"
                        name="keterangan"
                        rows="4"
                        maxlength="500"
                        class="form-control @error('keterangan') is-invalid @enderror"
                        placeholder="Masukkan keterangan tambahan jika diperlukan"
                    >{{ old('keterangan') }}</textarea>

                    @error('keterangan')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <div class="form-text">
                        Maksimal 500 karakter.
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button
                        id="submitButton"
                        type="submit"
                        class="btn btn-primary"
                    >
                        Simpan Transaksi
                    </button>

                    <a
                        href="{{ route('stock-movements.index') }}"
                        class="btn btn-secondary"
                    >
                        Kembali
                    </a>
                </div>

            </form>

        </div>
    </div>

@endsection

@push('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const reasonsByType = @json($reasonsByType);

            const oldReason = @json(old('alasan'));

            const productSelect = document.getElementById(
                'product_id'
            );

            const typeSelect = document.getElementById(
                'jenis'
            );

            const reasonSelect = document.getElementById(
                'alasan'
            );

            const quantityInput = document.getElementById(
                'jumlah'
            );

            const unitLabel = document.getElementById(
                'unitLabel'
            );

            const stockInformation = document.getElementById(
                'stockInformation'
            );

            const quantityWarning = document.getElementById(
                'quantityWarning'
            );

            const form = document.getElementById(
                'stockMovementForm'
            );

            const submitButton = document.getElementById(
                'submitButton'
            );

            function updateReasons() {
                const selectedType = typeSelect.value;

                reasonSelect.innerHTML = '';

                const placeholderOption =
                    document.createElement('option');

                placeholderOption.value = '';
                placeholderOption.textContent =
                    'Pilih Alasan';

                reasonSelect.appendChild(
                    placeholderOption
                );

                if (
                    !selectedType
                    ||
                    !Array.isArray(
                        reasonsByType[selectedType]
                    )
                ) {
                    reasonSelect.disabled = true;
                    return;
                }

                reasonsByType[selectedType].forEach(
                    function (reason) {
                        const option =
                            document.createElement('option');

                        /*
                         * reason merupakan object:
                         * {
                         *     value: 'pembelian',
                         *     label: 'Pembelian'
                         * }
                         */
                        option.value =
                            reason.value ?? '';

                        option.textContent =
                            reason.label ?? reason.value ?? '';

                        if (
                            oldReason
                            &&
                            option.value === oldReason
                        ) {
                            option.selected = true;
                        }

                        reasonSelect.appendChild(option);
                    }
                );

                reasonSelect.disabled = false;
            }

            function updateProductInformation() {
                const selectedOption =
                    productSelect.options[
                        productSelect.selectedIndex
                    ];

                if (
                    !selectedOption
                    ||
                    !selectedOption.value
                ) {
                    unitLabel.textContent = 'Unit';
                    stockInformation.textContent = '';
                    quantityWarning.classList.add(
                        'd-none'
                    );

                    return;
                }

                const stock = Number(
                    selectedOption.dataset.stock ?? 0
                );

                const unit =
                    selectedOption.dataset.unit ?? 'Unit';

                unitLabel.textContent = unit;

                stockInformation.textContent =
                    'Stok tersedia: '
                    +
                    stock.toLocaleString('id-ID')
                    +
                    ' '
                    +
                    unit;

                validateOutgoingQuantity();
            }

            function validateOutgoingQuantity() {
                const selectedOption =
                    productSelect.options[
                        productSelect.selectedIndex
                    ];

                const selectedType = typeSelect.value;

                const quantity = Number(
                    quantityInput.value ?? 0
                );

                const stock = Number(
                    selectedOption?.dataset.stock ?? 0
                );

                const unit =
                    selectedOption?.dataset.unit ?? 'Unit';

                if (
                    selectedType === 'keluar'
                    &&
                    quantity > stock
                ) {
                    quantityWarning.textContent =
                        'Jumlah barang keluar melebihi stok tersedia. '
                        +
                        'Stok saat ini hanya '
                        +
                        stock.toLocaleString('id-ID')
                        +
                        ' '
                        +
                        unit
                        +
                        '.';

                    quantityWarning.classList.remove(
                        'd-none'
                    );

                    return false;
                }

                quantityWarning.textContent = '';

                quantityWarning.classList.add(
                    'd-none'
                );

                return true;
            }

            productSelect.addEventListener(
                'change',
                updateProductInformation
            );

            typeSelect.addEventListener(
                'change',
                function () {
                    updateReasons();
                    validateOutgoingQuantity();
                }
            );

            quantityInput.addEventListener(
                'input',
                validateOutgoingQuantity
            );

            form.addEventListener(
                'submit',
                function (event) {
                    if (!validateOutgoingQuantity()) {
                        event.preventDefault();
                        quantityInput.focus();

                        return;
                    }

                    submitButton.disabled = true;

                    submitButton.textContent =
                        'Menyimpan...';
                }
            );

            updateReasons();
            updateProductInformation();
        });
    </script>

@endpush
