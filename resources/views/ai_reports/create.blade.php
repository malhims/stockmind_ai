@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1 class="page-title">
            Buat Analisis Persediaan
        </h1>

        <p class="page-subtitle">
            Sistem akan menyusun analisis berdasarkan data persediaan dan transaksi terkini.
        </p>
    </div>

</div>

<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="card panel-card">
            <div class="card-body p-4">

                <div class="alert alert-info">
                    Data stok, penjualan, estimasi ketersediaan, dan rekomendasi restock diproses otomatis oleh sistem. Asisten AI digunakan untuk menyusun penjelasan dan rekomendasi yang mudah dipahami.
                </div>

                <form
                    action="{{ route('ai-reports.store') }}"
                    method="POST"
                    id="aiReportForm"
                >
                    @csrf

                    <div class="mb-4">
                        <label class="form-label">
                            Jenis Analisis
                        </label>

                        <select
                            name="jenis_laporan"
                            class="form-select @error('jenis_laporan') is-invalid @enderror"
                            required
                        >
                            <option value="">
                                Pilih Jenis Analisis
                            </option>

                            @foreach ($reportTypes as $value => $label)

                                <option
                                    value="{{ $value }}"
                                    @selected(old('jenis_laporan') === $value)
                                >
                                    {{ $label }}
                                </option>

                            @endforeach
                        </select>

                        @error('jenis_laporan')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label">
                            Periode Analisis
                        </label>

                        <select
                            name="periode_hari"
                            class="form-select @error('periode_hari') is-invalid @enderror"
                            required
                        >
                            <option
                                value="7"
                                @selected(old('periode_hari') == 7)
                            >
                                7 Hari Terakhir
                            </option>

                            <option
                                value="30"
                                @selected(old('periode_hari', 30) == 30)
                            >
                                30 Hari Terakhir
                            </option>

                            <option
                                value="90"
                                @selected(old('periode_hari') == 90)
                            >
                                90 Hari Terakhir
                            </option>
                        </select>

                        @error('periode_hari')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="card border mb-4">
                        <div class="card-body">

                            <h2 class="section-title">
                                Pilihan Analisis
                            </h2>

                            <div class="mt-3">

                                <p>
                                    <strong>
                                        Analisis Kondisi Stok
                                    </strong>

                                    <br>

                                    <span class="text-muted">
                                        Ringkasan kondisi persediaan, risiko stok kosong, stok menipis, dan kebutuhan penanganan.
                                    </span>
                                </p>

                                <p>
                                    <strong>
                                        Rekomendasi Restock
                                    </strong>

                                    <br>

                                    <span class="text-muted">
                                        Prioritas barang yang perlu dipesan kembali beserta jumlah yang disarankan.
                                    </span>
                                </p>

                                <p class="mb-0">
                                    <strong>
                                        Analisis Penjualan
                                    </strong>

                                    <br>

                                    <span class="text-muted">
                                        Perbandingan produk dengan penjualan tertinggi dan terendah selama periode yang dipilih.
                                    </span>
                                </p>

                            </div>

                        </div>
                    </div>

                    <div class="d-flex gap-2">

                        <button
                            type="submit"
                            id="submitButton"
                            class="btn btn-primary"
                        >
                            Buat Analisis
                        </button>

                        <a
                            href="{{ route('ai-reports.index') }}"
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
    const form =
        document.getElementById('aiReportForm');

    const button =
        document.getElementById('submitButton');

    form.addEventListener('submit', function () {
        button.disabled = true;

        button.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>Menyusun Analisis...';
    });
});
</script>

@endpush
