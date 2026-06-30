@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1 class="page-title">
            Analisis Persediaan
        </h1>

        <p class="page-subtitle">
            Riwayat analisis kondisi stok, rekomendasi restock, dan penjualan.
        </p>
    </div>

    <div class="page-action">
        <a
            href="{{ route('ai-reports.create') }}"
            class="btn btn-primary"
        >
            Buat Analisis
        </a>
    </div>

</div>

<div class="card panel-card table-card">
    <div class="card-body">

        <div class="mb-3">

            <h2 class="section-title">
                Riwayat Analisis
            </h2>

            <p class="section-subtitle">
                Total
                {{ number_format(
                    $reports->count(),
                    0,
                    ',',
                    '.'
                ) }}
                laporan tersimpan.
            </p>

        </div>

        <div class="app-table-wrapper">

            <table
                class="table app-table"
                style="min-width: 1050px;"
            >

                <thead>
                    <tr>

                        <th
                            class="table-center"
                            width="55"
                        >
                            No
                        </th>

                        <th>
                            Jenis Analisis
                        </th>

                        <th
                            class="table-center"
                            width="180"
                        >
                            Periode
                        </th>

                        <th
                            class="table-center"
                            width="145"
                        >
                            Sumber Analisis
                        </th>

                        <th
                            class="table-center"
                            width="170"
                        >
                            Waktu Pembuatan
                        </th>

                        <th
                            class="table-center"
                            width="260"
                        >
                            Aksi
                        </th>

                    </tr>
                </thead>

                <tbody>

                    @forelse ($reports as $report)

                        <tr>

                            <td class="table-center">
                                {{ $loop->iteration }}
                            </td>

                            <td>

                                <div class="product-name">
                                    {{ $report->jenis_label }}
                                </div>

                                <div class="secondary-text">
                                    Analisis
                                    {{ $report->periode_hari }}
                                    hari
                                </div>

                            </td>

                            <td class="table-center table-nowrap">

                                {{ $report
                                    ->periode_awal
                                    ->format('d-m-Y') }}

                                <br>

                                <span class="secondary-text">
                                    sampai
                                </span>

                                <br>

                                {{ $report
                                    ->periode_akhir
                                    ->format('d-m-Y') }}

                            </td>

                            <td class="table-center">

                                @if ($report->isFallback())

                                    <span class="app-badge badge-warning-soft">
                                        Analisis Sistem
                                    </span>

                                @else

                                    <span class="app-badge badge-primary-soft">
                                        Asisten AI
                                    </span>

                                @endif

                            </td>

                            <td class="table-center table-nowrap">

                                {{ $report
                                    ->created_at
                                    ->format('d-m-Y H:i') }}

                            </td>

                            <td class="table-actions">

                                <div class="d-flex justify-content-center flex-wrap gap-2">

                                    <a
                                        href="{{ route(
                                            'ai-reports.show',
                                            $report
                                        ) }}"
                                        class="btn btn-primary btn-action"
                                    >
                                        Buka
                                    </a>

                                    <a
                                        href="{{ route(
                                            'ai-reports.pdf',
                                            $report
                                        ) }}"
                                        class="btn btn-danger btn-action"
                                    >
                                        PDF
                                    </a>

                                    <form
                                        action="{{ route(
                                            'ai-reports.destroy',
                                            $report
                                        ) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus laporan ini?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-outline-danger btn-action"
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
                                colspan="6"
                                class="empty-state"
                            >

                                <div class="empty-state-title">
                                    Belum ada laporan
                                </div>

                                Buat analisis pertama berdasarkan data persediaan yang tersedia.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>
</div>

@endsection
