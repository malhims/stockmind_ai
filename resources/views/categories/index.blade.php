@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1 class="page-title">
            Kategori Barang
        </h1>

        <p class="page-subtitle">
            Kelola kelompok barang yang digunakan dalam sistem persediaan.
        </p>
    </div>

    <div class="page-action">
        <a
            href="{{ route('categories.create') }}"
            class="btn btn-primary"
        >
            Tambah Kategori
        </a>
    </div>

</div>

<div class="card panel-card table-card">
    <div class="card-body">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="section-title">
                    Daftar Kategori
                </h2>

                <p class="section-subtitle">
                    Total {{ $categories->count() }} kategori terdaftar.
                </p>
            </div>
        </div>

        <div class="app-table-wrapper">
            <table class="table app-table">

                <thead>
                    <tr>
                        <th class="table-center" width="65">
                            No
                        </th>

                        <th>
                            Nama Kategori
                        </th>

                        <th>
                            Deskripsi
                        </th>

                        <th class="table-center" width="115">
                            Status
                        </th>

                        <th class="table-center" width="150">
                            Aksi
                        </th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($categories as $category)

                        <tr>
                            <td class="table-center">
                                {{ $loop->iteration }}
                            </td>

                            <td>
                                <div class="product-name">
                                    {{ $category->nama_kategori }}
                                </div>
                            </td>

                            <td class="table-description">
                                {{ $category->deskripsi ?: '-' }}
                            </td>

                            <td class="table-center">
                                @if ($category->status)
                                    <span class="app-badge badge-success-soft">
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
                                        href="{{ route('categories.edit', $category) }}"
                                        class="btn btn-warning btn-action"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="{{ route('categories.destroy', $category) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus kategori ini?')"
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
                                colspan="5"
                                class="empty-state"
                            >
                                <div class="empty-state-title">
                                    Belum ada kategori
                                </div>

                                Tambahkan kategori pertama untuk memulai.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

    </div>
</div>

@endsection
