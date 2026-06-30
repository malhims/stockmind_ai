@extends('layouts.app')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">
            Dashboard Administrator
        </h1>

        <p class="page-subtitle">
            Pantau kondisi, nilai, dan pergerakan persediaan.
        </p>
    </div>

    <div class="page-action">
        <a
            href="{{ route('stock-movements.create') }}"
            class="btn btn-primary"
        >
            Tambah Transaksi
        </a>
    </div>
</div>

<div class="row g-3">

    <div class="col-6 col-xl-3">
        <div class="stat-card primary">
            <div class="card-body">
                <div class="stat-label">
                    Total Petugas
                </div>

                <h2 class="stat-value text-primary">
                    {{ $totalPetugas }}
                </h2>

                <p class="stat-note">
                    Akun petugas aktif
                </p>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card success">
            <div class="card-body">
                <div class="stat-label">
                    Total Barang
                </div>

                <h2 class="stat-value text-success">
                    {{ $totalBarang }}
                </h2>

                <p class="stat-note">
                    Barang aktif terdaftar
                </p>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card info">
            <div class="card-body">
                <div class="stat-label">
                    Total Unit Stok
                </div>

                <h2 class="stat-value text-info">
                    {{ number_format(
                        $totalUnitStok,
                        0,
                        ',',
                        '.'
                    ) }}
                </h2>

                <p class="stat-note">
                    Seluruh satuan persediaan
                </p>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card primary">
            <div class="card-body">
                <div class="stat-label">
                    Nilai Persediaan
                </div>

                <h2 class="fs-4 fw-bold text-primary mb-0">
                    Rp{{ number_format(
                        $nilaiPersediaan,
                        0,
                        ',',
                        '.'
                    ) }}
                </h2>

                <p class="stat-note">
                    Berdasarkan harga beli
                </p>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card warning">
            <div class="card-body">
                <div class="stat-label">
                    Stok Menipis
                </div>

                <h2 class="stat-value text-warning">
                    {{ $stokMenipis }}
                </h2>

                <p class="stat-note">
                    Di bawah batas minimum
                </p>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card danger">
            <div class="card-body">
                <div class="stat-label">
                    Stok Kosong
                </div>

                <h2 class="stat-value text-danger">
                    {{ $stokKosong }}
                </h2>

                <p class="stat-note">
                    Perlu segera ditangani
                </p>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card success">
            <div class="card-body">
                <div class="stat-label">
                    Barang Masuk
                </div>

                <h2 class="stat-value text-success">
                    {{ $barangMasukPeriode }}
                </h2>

                <p class="stat-note">
                    {{ $period }} hari terakhir
                </p>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card danger">
            <div class="card-body">
                <div class="stat-label">
                    Barang Keluar
                </div>

                <h2 class="stat-value text-danger">
                    {{ $barangKeluarPeriode }}
                </h2>

                <p class="stat-note">
                    {{ $period }} hari terakhir
                </p>
            </div>
        </div>
    </div>

</div>

@include('dashboard.partials.analytics')

@endsection
