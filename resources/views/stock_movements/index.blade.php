@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1 class="page-title">
            Transaksi Stok
        </h1>

        <p class="page-subtitle">
            Riwayat barang masuk, barang keluar, dan penyesuaian persediaan.
        </p>
    </div>

    <div class="page-action d-flex flex-wrap gap-2">

        <a
            href="{{ route(
                'stock-movements.export.csv',
                request()->query()
            ) }}"
            class="btn btn-outline-success"
        >
            Export CSV
        </a>

        <a
            href="{{ route('stock-movements.create') }}"
            class="btn btn-primary"
        >
            Tambah Transaksi
        </a>

    </div>

</div>

@if ($errors->any())

    <div class="alert alert-danger">

        <div class="fw-semibold mb-2">
            Filter tidak dapat diproses.
        </div>

        <ul class="mb-0 ps-3">

            @foreach ($errors->all() as $error)

                <li>
                    {{ $error }}
                </li>

            @endforeach

        </ul>

    </div>

@endif

<div class="card panel-card filter-card">
    <div class="card-body">

        <form
            action="{{ route('stock-movements.index') }}"
            method="GET"
            class="row g-3 align-items-end"
        >

            <div class="col-xl-4 col-lg-6">

                <label class="form-label">
                    Pencarian
                </label>

                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Nomor transaksi, kode, barang, atau petugas..."
                >

            </div>

            <div class="col-xl-2 col-lg-3 col-md-6">

                <label class="form-label">
                    Jenis Transaksi
                </label>

                <select
                    name="jenis"
                    class="form-select"
                >
                    <option value="">
                        Semua Jenis
                    </option>

                    <option
                        value="masuk"
                        @selected($jenis === 'masuk')
                    >
                        Barang Masuk
                    </option>

                    <option
                        value="keluar"
                        @selected($jenis === 'keluar')
                    >
                        Barang Keluar
                    </option>

                </select>

            </div>

            <div class="col-xl-2 col-lg-3 col-md-6">

                <label class="form-label">
                    Tanggal Awal
                </label>

                <input
                    type="date"
                    name="tanggal_awal"
                    value="{{ $tanggalAwal }}"
                    class="form-control"
                >

            </div>

            <div class="col-xl-2 col-lg-3 col-md-6">

                <label class="form-label">
                    Tanggal Akhir
                </label>

                <input
                    type="date"
                    name="tanggal_akhir"
                    value="{{ $tanggalAkhir }}"
                    class="form-control"
                >

            </div>

            <div class="col-xl-2 col-lg-3 col-md-6">

                <div class="d-grid gap-2">

                    <button
                        type="submit"
                        class="btn btn-outline-primary"
                    >
                        Terapkan Filter
                    </button>

                    @if (
                        $search !== ''
                        || $jenis !== ''
                        || $tanggalAwal !== ''
                        || $tanggalAkhir !== ''
                    )

                        <a
                            href="{{ route('stock-movements.index') }}"
                            class="btn btn-outline-secondary"
                        >
                            Reset Filter
                        </a>

                    @endif

                </div>

            </div>

        </form>

    </div>
</div>

<div class="card panel-card table-card">
    <div class="card-body">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

            <div>

                <h2 class="section-title">
                    Daftar Transaksi
                </h2>

                <p class="section-subtitle">
                    Menampilkan
                    {{ number_format(
                        $movements->count(),
                        0,
                        ',',
                        '.'
                    ) }}
                    transaksi.
                </p>

            </div>

            @if (
                $search !== ''
                || $jenis !== ''
                || $tanggalAwal !== ''
                || $tanggalAkhir !== ''
            )

                <span class="app-badge badge-primary-soft">
                    Filter Aktif
                </span>

            @endif

        </div>

        <div class="app-table-wrapper">

            <table
                class="table app-table"
                style="min-width: 1120px;"
            >

                <thead>
                    <tr>

                        <th
                            class="table-center"
                            width="55"
                        >
                            No
                        </th>

                        <th width="205">
                            Transaksi
                        </th>

                        <th width="175">
                            Barang
                        </th>

                        <th
                            class="table-center"
                            width="150"
                        >
                            Jenis dan Alasan
                        </th>

                        <th
                            class="table-center"
                            width="100"
                        >
                            Jumlah
                        </th>

                        <th
                            class="table-center"
                            width="155"
                        >
                            Perubahan Stok
                        </th>

                        <th width="145">
                            Petugas
                        </th>

                        <th>
                            Keterangan
                        </th>

                    </tr>
                </thead>

                <tbody>

                    @forelse ($movements as $movement)

                        <tr>

                            <td class="table-center">
                                {{ $loop->iteration }}
                            </td>

                            <td>

                                <div class="transaction-code">
                                    {{ $movement->nomor_transaksi }}
                                </div>

                                <div class="secondary-text mt-2">

                                    {{ $movement
                                        ->tanggal_transaksi
                                        ?->format('d-m-Y') ?? '-' }}

                                    pukul

                                    {{ $movement
                                        ->tanggal_transaksi
                                        ?->format('H:i') ?? '-' }}

                                </div>

                            </td>

                            <td>

                                <div class="product-name">

                                    {{ $movement
                                        ->product
                                        ?->nama_barang ?? '-' }}

                                </div>

                                <div class="secondary-text">

                                    {{ $movement
                                        ->product
                                        ?->kode_barang ?? '-' }}

                                    ·

                                    {{ $movement
                                        ->product
                                        ?->category
                                        ?->nama_kategori ?? '-' }}

                                </div>

                            </td>

                            <td class="table-center">

                                <div class="mb-2">

                                    @if ($movement->jenis === 'masuk')

                                        <span class="app-badge badge-success-soft">
                                            Barang Masuk
                                        </span>

                                    @else

                                        <span class="app-badge badge-danger-soft">
                                            Barang Keluar
                                        </span>

                                    @endif

                                </div>

                                <div class="secondary-text">
                                    {{ $movement->alasan_label }}
                                </div>

                            </td>

                            <td class="table-center table-nowrap">

                                <strong>
                                    {{ number_format(
                                        $movement->jumlah,
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </strong>

                                {{ $movement
                                    ->product
                                    ?->satuan ?? '' }}

                            </td>

                            <td class="table-center">

                                <div class="stock-flow">

                                    <span>
                                        {{ number_format(
                                            $movement->stok_sebelum,
                                            0,
                                            ',',
                                            '.'
                                        ) }}
                                    </span>

                                    <span class="stock-arrow">
                                        →
                                    </span>

                                    <strong>
                                        {{ number_format(
                                            $movement->stok_sesudah,
                                            0,
                                            ',',
                                            '.'
                                        ) }}
                                    </strong>

                                </div>

                            </td>

                            <td>
                                {{ $movement
                                    ->user
                                    ?->name ?? '-' }}
                            </td>

                            <td
                                class="table-notes"
                                title="{{ $movement->keterangan }}"
                            >
                                {{ $movement->keterangan ?: '-' }}
                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="8"
                                class="empty-state"
                            >

                                <div class="empty-state-title">
                                    Data transaksi tidak ditemukan
                                </div>

                                @if (
                                    $search !== ''
                                    || $jenis !== ''
                                    || $tanggalAwal !== ''
                                    || $tanggalAkhir !== ''
                                )

                                    Ubah atau reset filter untuk melihat data lainnya.

                                @else

                                    Tambahkan transaksi barang masuk atau barang keluar untuk memulai.

                                @endif

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>
</div>

@endsection
