@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1 class="page-title">
            Data Barang
        </h1>

        <p class="page-subtitle">
            Kelola master barang, harga, stok, dan batas minimum persediaan.
        </p>
    </div>

    <div class="page-action d-flex flex-wrap gap-2">

        <a
            href="{{ route(
                'products.export.csv',
                request()->query()
            ) }}"
            class="btn btn-outline-success"
        >
            Export CSV
        </a>

        <a
            href="{{ route('products.create') }}"
            class="btn btn-primary"
        >
            Tambah Barang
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
            action="{{ route('products.index') }}"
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
                    placeholder="Kode, nama barang, kategori, atau satuan..."
                >

            </div>

            <div class="col-xl-2 col-lg-3 col-md-6">

                <label class="form-label">
                    Kategori
                </label>

                <select
                    name="category_id"
                    class="form-select"
                >
                    <option value="">
                        Semua Kategori
                    </option>

                    @foreach ($categories as $category)

                        <option
                            value="{{ $category->id }}"
                            @selected(
                                (string) $categoryId
                                ===
                                (string) $category->id
                            )
                        >
                            {{ $category->nama_kategori }}
                        </option>

                    @endforeach
                </select>

            </div>

            <div class="col-xl-2 col-lg-3 col-md-6">

                <label class="form-label">
                    Kondisi Stok
                </label>

                <select
                    name="stock_status"
                    class="form-select"
                >
                    <option value="">
                        Semua Kondisi
                    </option>

                    <option
                        value="aman"
                        @selected(
                            $stockStatus === 'aman'
                        )
                    >
                        Aman
                    </option>

                    <option
                        value="menipis"
                        @selected(
                            $stockStatus === 'menipis'
                        )
                    >
                        Menipis
                    </option>

                    <option
                        value="kosong"
                        @selected(
                            $stockStatus === 'kosong'
                        )
                    >
                        Kosong
                    </option>
                </select>

            </div>

            <div class="col-xl-2 col-lg-3 col-md-6">

                <label class="form-label">
                    Status Barang
                </label>

                <select
                    name="product_status"
                    class="form-select"
                >
                    <option value="">
                        Semua Status
                    </option>

                    <option
                        value="aktif"
                        @selected(
                            $productStatus === 'aktif'
                        )
                    >
                        Aktif
                    </option>

                    <option
                        value="nonaktif"
                        @selected(
                            $productStatus === 'nonaktif'
                        )
                    >
                        Nonaktif
                    </option>
                </select>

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
                        || $categoryId !== ''
                        || $stockStatus !== ''
                        || $productStatus !== ''
                    )

                        <a
                            href="{{ route('products.index') }}"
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
                    Daftar Barang
                </h2>

                <p class="section-subtitle">
                    Menampilkan
                    {{ number_format(
                        $products->count(),
                        0,
                        ',',
                        '.'
                    ) }}
                    barang.
                </p>
            </div>

            @if (
                $search !== ''
                || $categoryId !== ''
                || $stockStatus !== ''
                || $productStatus !== ''
            )

                <span class="app-badge badge-primary-soft">
                    Filter Aktif
                </span>

            @endif

        </div>

        <div class="app-table-wrapper">

            <table
                class="table app-table"
                style="min-width: 1100px;"
            >

                <thead>
                    <tr>
                        <th
                            class="table-center"
                            width="55"
                        >
                            No
                        </th>

                        <th width="120">
                            Kode
                        </th>

                        <th>
                            Barang
                        </th>

                        <th
                            class="table-center"
                            width="90"
                        >
                            Satuan
                        </th>

                        <th
                            class="table-right"
                            width="130"
                        >
                            Harga Beli
                        </th>

                        <th
                            class="table-right"
                            width="130"
                        >
                            Harga Jual
                        </th>

                        <th
                            class="table-center"
                            width="135"
                        >
                            Stok
                        </th>

                        <th
                            class="table-right"
                            width="150"
                        >
                            Nilai Stok
                        </th>

                        <th
                            class="table-center"
                            width="125"
                        >
                            Kondisi
                        </th>

                        <th
                            class="table-center"
                            width="145"
                        >
                            Aksi
                        </th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($products as $product)

                        @php
                            $stockValue =
                                (float) $product->harga_beli
                                *
                                (int) $product->stok;
                        @endphp

                        <tr>

                            <td class="table-center">
                                {{ $loop->iteration }}
                            </td>

                            <td class="table-nowrap">

                                <span class="transaction-code">
                                    {{ $product->kode_barang }}
                                </span>

                            </td>

                            <td>

                                <div class="product-name">
                                    {{ $product->nama_barang }}
                                </div>

                                <div class="secondary-text">
                                    {{ $product
                                        ->category
                                        ?->nama_kategori ?? '-' }}
                                </div>

                            </td>

                            <td class="table-center">
                                {{ $product->satuan }}
                            </td>

                            <td class="table-right table-nowrap">

                                Rp{{ number_format(
                                    $product->harga_beli,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                            </td>

                            <td class="table-right table-nowrap">

                                Rp{{ number_format(
                                    $product->harga_jual,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                            </td>

                            <td class="table-center">

                                <div class="fw-semibold">
                                    {{ number_format(
                                        $product->stok,
                                        0,
                                        ',',
                                        '.'
                                    ) }}

                                    {{ $product->satuan }}
                                </div>

                                <div class="secondary-text">
                                    Minimum:
                                    {{ number_format(
                                        $product->stok_minimum,
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </div>

                            </td>

                            <td class="table-right table-nowrap">

                                <div class="fw-semibold">
                                    Rp{{ number_format(
                                        $stockValue,
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </div>

                                <div class="secondary-text">
                                    Berdasarkan harga beli
                                </div>

                            </td>

                            <td class="table-center">

                                <div class="mb-2">

                                    @if ((int) $product->stok <= 0)

                                        <span class="app-badge badge-danger-soft">
                                            Kosong
                                        </span>

                                    @elseif (
                                        (int) $product->stok
                                        <=
                                        (int) $product->stok_minimum
                                    )

                                        <span class="app-badge badge-warning-soft">
                                            Menipis
                                        </span>

                                    @else

                                        <span class="app-badge badge-success-soft">
                                            Aman
                                        </span>

                                    @endif

                                </div>

                                @if ($product->status)

                                    <span class="app-badge badge-primary-soft">
                                        Aktif
                                    </span>

                                @else

                                    <span class="app-badge badge-secondary-soft">
                                        Nonaktif
                                    </span>

                                @endif

                            </td>

                            <td class="table-actions">

                                <div class="d-inline-flex gap-2">

                                    <a
                                        href="{{ route(
                                            'products.edit',
                                            $product
                                        ) }}"
                                        class="btn btn-warning btn-action"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="{{ route(
                                            'products.destroy',
                                            $product
                                        ) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus barang ini?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-danger btn-action"
                                        >
                                            Hapus
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td
                                colspan="10"
                                class="empty-state"
                            >
                                <div class="empty-state-title">
                                    Data barang tidak ditemukan
                                </div>

                                @if (
                                    $search !== ''
                                    || $categoryId !== ''
                                    || $stockStatus !== ''
                                    || $productStatus !== ''
                                )

                                    Ubah atau reset filter untuk melihat data lainnya.

                                @else

                                    Tambahkan barang agar transaksi stok dapat dilakukan.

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
