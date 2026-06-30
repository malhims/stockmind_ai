@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1 class="page-title">
            Stock Opname
        </h1>

        <p class="page-subtitle">
            Bandingkan jumlah stok sistem dengan hasil pemeriksaan fisik barang.
        </p>
    </div>

    <div class="page-action d-flex flex-wrap gap-2">

        <a
            href="{{ route(
                'stock-opnames.export.csv',
                request()->query()
            ) }}"
            class="btn btn-outline-success"
        >
            Export CSV
        </a>

        <a
            href="{{ route('stock-opnames.create') }}"
            class="btn btn-primary"
        >
            Tambah Stock Opname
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
            action="{{ route('stock-opnames.index') }}"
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
                    placeholder="Nomor opname, kode, barang, petugas, atau transaksi..."
                >

            </div>

            <div class="col-xl-2 col-lg-3 col-md-6">

                <label class="form-label">
                    Hasil Opname
                </label>

                <select
                    name="status_selisih"
                    class="form-select"
                >

                    <option value="">
                        Semua Hasil
                    </option>

                    <option
                        value="sesuai"
                        @selected($statusSelisih === 'sesuai')
                    >
                        Sesuai
                    </option>

                    <option
                        value="lebih"
                        @selected($statusSelisih === 'lebih')
                    >
                        Stok Lebih
                    </option>

                    <option
                        value="kurang"
                        @selected($statusSelisih === 'kurang')
                    >
                        Stok Kurang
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
                        || $statusSelisih !== ''
                        || $tanggalAwal !== ''
                        || $tanggalAkhir !== ''
                    )

                        <a
                            href="{{ route('stock-opnames.index') }}"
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
                    Riwayat Stock Opname
                </h2>

                <p class="section-subtitle">
                    Menampilkan
                    {{ number_format(
                        $opnames->count(),
                        0,
                        ',',
                        '.'
                    ) }}
                    hasil pemeriksaan.
                </p>

            </div>

            @if (
                $search !== ''
                || $statusSelisih !== ''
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
                style="min-width: 1180px;"
            >

                <thead>
                    <tr>

                        <th
                            class="table-center"
                            width="55"
                        >
                            No
                        </th>

                        <th width="210">
                            Stock Opname
                        </th>

                        <th width="185">
                            Barang
                        </th>

                        <th
                            class="table-center"
                            width="170"
                        >
                            Perbandingan Stok
                        </th>

                        <th
                            class="table-center"
                            width="135"
                        >
                            Selisih
                        </th>

                        <th width="145">
                            Petugas
                        </th>

                        <th width="210">
                            Transaksi Penyesuaian
                        </th>

                        <th>
                            Keterangan
                        </th>

                    </tr>
                </thead>

                <tbody>

                    @forelse ($opnames as $opname)

                        <tr>

                            <td class="table-center">
                                {{ $loop->iteration }}
                            </td>

                            <td>

                                <div class="transaction-code">
                                    {{ $opname->nomor_opname }}
                                </div>

                                <div class="secondary-text mt-2">

                                    {{ $opname
                                        ->tanggal_opname
                                        ?->format('d-m-Y') ?? '-' }}

                                    pukul

                                    {{ $opname
                                        ->tanggal_opname
                                        ?->format('H:i') ?? '-' }}

                                </div>

                            </td>

                            <td>

                                <div class="product-name">

                                    {{ $opname
                                        ->product
                                        ?->nama_barang ?? '-' }}

                                </div>

                                <div class="secondary-text">

                                    {{ $opname
                                        ->product
                                        ?->kode_barang ?? '-' }}

                                    ·

                                    {{ $opname
                                        ->product
                                        ?->category
                                        ?->nama_kategori ?? '-' }}

                                </div>

                            </td>

                            <td class="table-center">

                                <div class="stock-flow">

                                    <span>
                                        {{ number_format(
                                            $opname->stok_sistem,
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
                                            $opname->stok_fisik,
                                            0,
                                            ',',
                                            '.'
                                        ) }}
                                    </strong>

                                    <span class="secondary-text">
                                        {{ $opname
                                            ->product
                                            ?->satuan ?? '' }}
                                    </span>

                                </div>

                                <div class="secondary-text mt-2">
                                    Sistem → Fisik
                                </div>

                            </td>

                            <td class="table-center">

                                @if ($opname->status_selisih === 'lebih')

                                    <span class="app-badge badge-success-soft">

                                        +{{ number_format(
                                            abs($opname->selisih),
                                            0,
                                            ',',
                                            '.'
                                        ) }}

                                        Lebih

                                    </span>

                                @elseif ($opname->status_selisih === 'kurang')

                                    <span class="app-badge badge-danger-soft">

                                        -{{ number_format(
                                            abs($opname->selisih),
                                            0,
                                            ',',
                                            '.'
                                        ) }}

                                        Kurang

                                    </span>

                                @else

                                    <span class="app-badge badge-secondary-soft">
                                        Sesuai
                                    </span>

                                @endif

                            </td>

                            <td>

                                {{ $opname
                                    ->user
                                    ?->name ?? '-' }}

                            </td>

                            <td>

                                @if ($opname->stockMovement)

                                    <div class="transaction-code">

                                        {{ $opname
                                            ->stockMovement
                                            ->nomor_transaksi }}

                                    </div>

                                    <div class="secondary-text mt-2">

                                        @if (
                                            $opname
                                                ->stockMovement
                                                ->jenis
                                            === 'masuk'
                                        )

                                            Penyesuaian barang masuk

                                        @else

                                            Penyesuaian barang keluar

                                        @endif

                                    </div>

                                @else

                                    <span class="app-badge badge-secondary-soft">
                                        Tidak Ada Penyesuaian
                                    </span>

                                @endif

                            </td>

                            <td
                                class="table-notes"
                                title="{{ $opname->keterangan }}"
                            >
                                {{ $opname->keterangan ?: '-' }}
                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="8"
                                class="empty-state"
                            >

                                <div class="empty-state-title">
                                    Data stock opname tidak ditemukan
                                </div>

                                @if (
                                    $search !== ''
                                    || $statusSelisih !== ''
                                    || $tanggalAwal !== ''
                                    || $tanggalAkhir !== ''
                                )

                                    Ubah atau reset filter untuk melihat data lainnya.

                                @else

                                    Lakukan pemeriksaan fisik barang untuk memulai.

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
