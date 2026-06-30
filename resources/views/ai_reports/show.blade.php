@extends('layouts.app')

@section('content')

@php
    $summary =
        $report->data_ringkasan['ringkasan']
        ?? [];

    $isFallback =
        $report->isFallback();
@endphp

<div class="page-header">

    <div>
        <h1 class="page-title">
            {{ $report->jenis_label }}
        </h1>

        <p class="page-subtitle">
            Periode
            {{ $report->periode_awal->format('d-m-Y') }}
            sampai
            {{ $report->periode_akhir->format('d-m-Y') }}.
        </p>
    </div>

    <div class="page-action">
        <a
            href="{{ route('ai-reports.index') }}"
            class="btn btn-outline-secondary"
        >
            Riwayat Analisis
        </a>
    </div>

</div>

<div class="row g-3 mb-4">

    <div class="col-6 col-lg-3">
        <div class="stat-card primary">
            <div class="card-body">

                <div class="stat-label">
                    Total Barang
                </div>

                <h2 class="stat-value text-primary">
                    {{ $summary['total_barang'] ?? 0 }}
                </h2>

            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="stat-card warning">
            <div class="card-body">

                <div class="stat-label">
                    Stok Menipis
                </div>

                <h2 class="stat-value text-warning">
                    {{ $summary['stok_menipis'] ?? 0 }}
                </h2>

            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="stat-card danger">
            <div class="card-body">

                <div class="stat-label">
                    Stok Kosong
                </div>

                <h2 class="stat-value text-danger">
                    {{ $summary['stok_kosong'] ?? 0 }}
                </h2>

            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="stat-card success">
            <div class="card-body">

                <div class="stat-label">
                    Unit Terjual
                </div>

                <h2 class="stat-value text-success">
                    {{ $summary['total_unit_terjual'] ?? 0 }}
                </h2>

                <p class="stat-note">
                    Transaksi penjualan
                </p>

            </div>
        </div>
    </div>

</div>

<div class="card panel-card mb-4">
    <div class="card-body p-4">

        <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">

            <div>
                <h2 class="section-title">
                    Hasil Analisis Persediaan
                </h2>

                <p class="section-subtitle">
                    Disusun pada
                    {{ $report->created_at->format('d-m-Y H:i') }}
                    menggunakan
                    {{ $report->sumber_label }}.
                </p>
            </div>

            <span class="app-badge badge-primary-soft">
                {{ $report->periode_hari }}
                Hari
            </span>

        </div>

        @if ($isFallback)

            <div class="alert alert-warning">
                Asisten AI sedang tidak tersedia ketika laporan dibuat. Analisis tetap disusun otomatis berdasarkan data persediaan dan aturan perhitungan sistem.
            </div>

        @else

            <div class="alert alert-info">
                Analisis disusun oleh Asisten AI berdasarkan data stok dan transaksi yang tersedia pada periode pilihan.
            </div>

        @endif

        <div
            class="border rounded-3 bg-light p-4"
            style="
                white-space: pre-wrap;
                line-height: 1.8;
                font-size: 0.95rem;
            "
        >{{ $report->hasil_tampilan }}</div>

        <div class="alert alert-warning mt-4 mb-0">
            Hasil analisis merupakan rekomendasi pendukung. Keputusan pembelian dan pengelolaan persediaan tetap perlu diverifikasi oleh pengguna.
        </div>

    </div>
</div>

<div class="card panel-card">
    <div class="card-body">

        <h2 class="section-title">
            Ringkasan Data Persediaan
        </h2>

        <p class="section-subtitle mb-4">
            Data berikut menjadi dasar penyusunan analisis.
        </p>

        <div class="row g-3">

            <div class="col-md-4">
                <div class="border rounded-3 p-3 h-100">

                    <div class="secondary-text">
                        Total Unit Stok
                    </div>

                    <div class="fs-4 fw-bold mt-2">
                        {{ number_format(
                            $summary['total_unit_stok'] ?? 0,
                            0,
                            ',',
                            '.'
                        ) }}
                    </div>

                    <div class="secondary-text mt-2">
                        Seluruh persediaan saat ini
                    </div>

                </div>
            </div>

            <div class="col-md-4">
                <div class="border rounded-3 p-3 h-100">

                    <div class="secondary-text">
                        Total Barang Masuk
                    </div>

                    <div class="fs-4 fw-bold text-success mt-2">
                        {{ number_format(
                            $summary['barang_masuk'] ?? 0,
                            0,
                            ',',
                            '.'
                        ) }}
                    </div>

                    <div class="secondary-text mt-2">
                        Seluruh transaksi masuk
                    </div>

                </div>
            </div>

            <div class="col-md-4">
                <div class="border rounded-3 p-3 h-100">

                    <div class="secondary-text">
                        Total Barang Keluar
                    </div>

                    <div class="fs-4 fw-bold text-danger mt-2">
                        {{ number_format(
                            $summary['barang_keluar'] ?? 0,
                            0,
                            ',',
                            '.'
                        ) }}
                    </div>

                    <div class="secondary-text mt-2">
                        Termasuk penjualan dan penyesuaian
                    </div>

                </div>
            </div>

            <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100">

                    <div class="secondary-text">
                        Jumlah Transaksi
                    </div>

                    <div class="fs-4 fw-bold text-primary mt-2">
                        {{ number_format(
                            $summary['jumlah_transaksi'] ?? 0,
                            0,
                            ',',
                            '.'
                        ) }}
                    </div>

                    <div class="secondary-text mt-2">
                        Selama periode analisis
                    </div>

                </div>
            </div>

            <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100">

                    <div class="secondary-text">
                        Estimasi Nilai Persediaan
                    </div>

                    <div class="fs-4 fw-bold text-success mt-2">
                        Rp{{ number_format(
                            $summary['nilai_persediaan'] ?? 0,
                            0,
                            ',',
                            '.'
                        ) }}
                    </div>

                    <div class="secondary-text mt-2">
                        Berdasarkan harga beli
                    </div>

                </div>
            </div>

        </div>

    </div>
</div>

@endsection
