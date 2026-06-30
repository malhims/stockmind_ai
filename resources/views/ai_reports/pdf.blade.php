<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <title>
        {{ $report->jenis_label }}
    </title>

    <style>
        @page {
            margin:
                28px
                34px
                54px
                34px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;

            color: #253047;

            font-family:
                DejaVu Sans,
                sans-serif;

            font-size: 9px;
            line-height: 1.55;
        }

        /*
         * Footer hanya memakai area kiri.
         * Area kanan dikosongkan untuk nomor halaman
         * yang dibuat melalui DomPDF Canvas.
         */
        .footer {
            position: fixed;
            right: 0;
            bottom: -37px;
            left: 0;

            padding-top: 6px;

            border-top:
                1px solid #d9e1ec;

            color: #6b7587;

            font-size: 7.5px;
        }

        .footer-table {
            width: 100%;

            table-layout: fixed;
            border-collapse: collapse;
        }

        .footer-table td {
            padding: 0;

            border: 0;

            vertical-align: middle;
        }

        .footer-left {
            width: 100%;

            padding-right: 150px !important;

            overflow: hidden;

            text-align: left;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .header-table {
            width: 100%;

            border-collapse: collapse;
        }

        .header-table td {
            padding: 0;

            border: 0;

            vertical-align: top;
        }

        .brand {
            margin: 0;

            color: #1769e0;

            font-size: 22px;
            font-weight: bold;
            letter-spacing: -0.5px;
        }

        .brand-subtitle {
            margin-top: 3px;

            color: #6b7587;

            font-size: 8px;
        }

        .document-label {
            color: #1769e0;

            font-size: 8px;
            font-weight: bold;
            letter-spacing: 0.7px;
            text-align: right;
            text-transform: uppercase;
        }

        .document-number {
            margin-top: 5px;

            color: #253047;

            font-size: 9px;
            font-weight: bold;
            text-align: right;
        }

        .final-badge {
            display: inline-block;

            margin-top: 7px;

            padding:
                3px
                8px;

            border-radius: 10px;

            background: #e4f5ed;
            color: #126a4c;

            font-size: 7px;
            font-weight: bold;
        }

        .header-line {
            height: 3px;

            margin:
                12px
                0
                15px;

            border-radius: 3px;

            background: #1769e0;
        }

        .report-title {
            margin: 0;

            color: #1f293b;

            font-size: 18px;
            font-weight: bold;
            letter-spacing: -0.4px;
        }

        .report-period {
            margin-top: 4px;

            color: #6b7587;

            font-size: 8px;
        }

        .meta-table {
            width: 100%;

            margin-top: 13px;

            border-collapse: collapse;
        }

        .meta-table td {
            padding:
                5px
                7px;

            border:
                1px solid #dbe3ee;

            vertical-align: top;
        }

        .meta-label {
            width: 18%;

            background: #f4f7fb;
            color: #647086;

            font-size: 7.5px;
            font-weight: bold;
        }

        .meta-value {
            width: 32%;

            color: #253047;

            font-size: 8px;
        }

        .kpi-table {
            width: 100%;

            margin-top: 14px;

            border-spacing: 6px;
            border-collapse: separate;
        }

        .kpi-table td {
            width: 25%;

            padding:
                10px
                10px
                9px;

            border:
                1px solid #dbe3ee;

            border-top-width: 3px;

            border-radius: 5px;

            background: #ffffff;

            vertical-align: top;
        }

        .kpi-primary {
            border-top-color:
                #1769e0 !important;
        }

        .kpi-warning {
            border-top-color:
                #e3a500 !important;
        }

        .kpi-danger {
            border-top-color:
                #d9364a !important;
        }

        .kpi-success {
            border-top-color:
                #16875f !important;
        }

        .kpi-label {
            color: #6b7587;

            font-size: 7px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .kpi-value {
            margin-top: 5px;

            font-size: 18px;
            font-weight: bold;
            line-height: 1.1;
        }

        .value-primary {
            color: #1769e0;
        }

        .value-warning {
            color: #ba8100;
        }

        .value-danger {
            color: #d9364a;
        }

        .value-success {
            color: #16875f;
        }

        .kpi-note {
            margin-top: 4px;

            color: #7b8596;

            font-size: 6.8px;
        }

        .status-panel {
            width: 100%;

            margin-top: 14px;

            border-collapse: collapse;
        }

        .status-panel td {
            padding:
                10px
                12px;

            border:
                1px solid #dbe3ee;

            vertical-align: middle;
        }

        .status-label-cell {
            width: 25%;

            color: #ffffff;

            font-size: 10px;
            font-weight: bold;
            text-align: center;
        }

        .status-danger {
            background: #d9364a;
        }

        .status-warning {
            background: #d99b00;
        }

        .status-success {
            background: #16875f;
        }

        .status-description {
            background: #f8fafc;
        }

        .status-description strong {
            display: block;

            margin-bottom: 3px;

            color: #253047;
        }

        .section {
            margin-top: 17px;
        }

        .section-title {
            margin:
                0
                0
                8px;

            padding-bottom: 5px;

            border-bottom:
                2px solid #e3e8f0;

            color: #202a3d;

            font-size: 12px;
            font-weight: bold;

            page-break-after: avoid;
        }

        .section-description {
            margin:
                -3px
                0
                9px;

            color: #6b7587;

            font-size: 7.5px;
        }

        .analysis-block {
            margin-bottom: 10px;

            padding: 11px;

            border:
                1px solid #dce4ee;

            border-radius: 5px;

            background: #fafbfd;

            page-break-inside: avoid;
        }

        .analysis-title {
            margin-bottom: 6px;

            color: #1769e0;

            font-size: 9px;
            font-weight: bold;
        }

        .analysis-body {
            color: #344054;

            font-size: 8.4px;
            line-height: 1.7;
        }

        .data-table {
            width: 100%;

            margin-top: 7px;

            border-collapse: collapse;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .data-table th {
            padding:
                7px
                6px;

            border:
                1px solid #cfd8e5;

            background: #edf2f8;
            color: #344054;

            font-size: 7.4px;
            font-weight: bold;
            text-align: left;
            vertical-align: middle;
        }

        .data-table td {
            padding:
                7px
                6px;

            border:
                1px solid #dce4ee;

            color: #344054;

            font-size: 7.5px;
            vertical-align: middle;
        }

        .table-center {
            text-align: center !important;
        }

        .table-right {
            text-align: right !important;
        }

        .nowrap {
            white-space: nowrap;
        }

        .product-name {
            color: #202a3d;

            font-size: 8px;
            font-weight: bold;
        }

        .secondary {
            margin-top: 2px;

            color: #7a8597;

            font-size: 6.5px;
        }

        .badge {
            display: inline-block;

            padding:
                3px
                7px;

            border-radius: 10px;

            font-size: 6.5px;
            font-weight: bold;
            white-space: nowrap;
        }

        .badge-danger {
            background: #fde6e9;
            color: #b9283b;
        }

        .badge-warning {
            background: #fff1c7;
            color: #886000;
        }

        .badge-primary {
            background: #e4efff;
            color: #1558b5;
        }

        .badge-success {
            background: #def4e9;
            color: #116a4b;
        }

        .priority-list {
            width: 100%;

            margin-top: 9px;

            border-collapse: collapse;
        }

        .priority-list td {
            padding:
                7px
                8px;

            border-bottom:
                1px solid #e3e8f0;

            vertical-align: middle;
        }

        .priority-number {
            width: 8%;

            color: #1769e0;

            font-size: 13px;
            font-weight: bold;
            text-align: center;
        }

        .priority-product {
            width: 44%;
        }

        .priority-condition {
            width: 24%;

            text-align: center;
        }

        .priority-action {
            width: 24%;

            color: #1769e0;

            font-weight: bold;
            text-align: right;
        }

        .information-box {
            margin:
                9px
                0;

            padding:
                8px
                10px;

            border:
                1px solid #9edcef;

            border-radius: 4px;

            background: #e8f7fc;
            color: #155e75;

            font-size: 7.4px;
        }

        .warning-box {
            margin-top: 12px;

            padding:
                8px
                10px;

            border:
                1px solid #f0d476;

            border-radius: 4px;

            background: #fff6d8;
            color: #715400;

            font-size: 7.3px;
        }

        .bar-container {
            width: 100%;
            height: 7px;

            margin-top: 4px;

            overflow: hidden;

            border-radius: 5px;

            background: #e8edf4;
        }

        .bar-fill {
            height: 7px;

            border-radius: 5px;

            background: #1769e0;
        }

        .fact-table {
            width: 100%;

            border-spacing: 6px;
            border-collapse: separate;
        }

        .fact-table td {
            width: 33.33%;

            padding:
                9px
                10px;

            border:
                1px solid #dbe3ee;

            border-radius: 4px;

            background: #f9fbfd;
        }

        .fact-label {
            color: #6b7587;

            font-size: 6.8px;
        }

        .fact-value {
            margin-top: 5px;

            color: #253047;

            font-size: 13px;
            font-weight: bold;
        }

        .page-break {
            page-break-before: always;
        }

        .avoid-break {
            page-break-inside: avoid;
        }
    </style>
</head>

<body>

    <div class="footer">

        <table class="footer-table">

            <tr>

                <td class="footer-left">

                    StockMind AI

                    &nbsp;|&nbsp;

                    {{ $reportNumber }}

                    &nbsp;|&nbsp;

                    Dicetak
                    {{ $exportedAt->format('d-m-Y H:i') }}

                </td>

            </tr>

        </table>

    </div>

    {{-- =====================================================
         HALAMAN 1 — RINGKASAN EKSEKUTIF
         ===================================================== --}}

    <table class="header-table">

        <tr>

            <td style="width: 55%;">

                <h1 class="brand">
                    StockMind AI
                </h1>

                <div class="brand-subtitle">
                    Sistem Informasi dan Analisis Persediaan Barang
                </div>

            </td>

            <td style="width: 45%;">

                <div class="document-label">
                    Laporan Persediaan
                </div>

                <div class="document-number">
                    {{ $reportNumber }}
                </div>

                <div style="text-align: right;">

                    <span class="final-badge">
                        STATUS FINAL
                    </span>

                </div>

            </td>

        </tr>

    </table>

    <div class="header-line"></div>

    <h2 class="report-title">
        {{ $report->jenis_label }}
    </h2>

    <div class="report-period">

        Periode

        {{ $report->periode_awal->format('d-m-Y') }}

        sampai

        {{ $report->periode_akhir->format('d-m-Y') }}

    </div>

    <table class="meta-table">

        <tr>

            <td class="meta-label">
                Nomor Laporan
            </td>

            <td class="meta-value">
                {{ $reportNumber }}
            </td>

            <td class="meta-label">
                Periode Analisis
            </td>

            <td class="meta-value">

                {{ $report->periode_hari }}

                hari

            </td>

        </tr>

        <tr>

            <td class="meta-label">
                Dibuat Oleh
            </td>

            <td class="meta-value">
                {{ $report->user?->name ?? '-' }}
            </td>

            <td class="meta-label">
                Waktu Pembuatan
            </td>

            <td class="meta-value">
                {{ $report->created_at->format('d-m-Y H:i') }}
            </td>

        </tr>

        <tr>

            <td class="meta-label">
                Jenis Analisis
            </td>

            <td class="meta-value">
                {{ $report->jenis_label }}
            </td>

            <td class="meta-label">
                Metode Penyusunan
            </td>

            <td class="meta-value">

                @if ($report->isFallback())

                    Analisis Otomatis Sistem

                @else

                    Analisis Berbantuan AI

                @endif

            </td>

        </tr>

    </table>

    <table class="kpi-table">

        <tr>

            <td class="kpi-primary">

                <div class="kpi-label">
                    Total Barang
                </div>

                <div class="kpi-value value-primary">

                    {{ number_format(
                        $summary['total_barang'] ?? 0,
                        0,
                        ',',
                        '.'
                    ) }}

                </div>

                <div class="kpi-note">
                    Barang aktif
                </div>

            </td>

            <td class="kpi-warning">

                <div class="kpi-label">
                    Stok Menipis
                </div>

                <div class="kpi-value value-warning">

                    {{ number_format(
                        $summary['stok_menipis'] ?? 0,
                        0,
                        ',',
                        '.'
                    ) }}

                </div>

                <div class="kpi-note">
                    Perlu dipantau
                </div>

            </td>

            <td class="kpi-danger">

                <div class="kpi-label">
                    Stok Kosong
                </div>

                <div class="kpi-value value-danger">

                    {{ number_format(
                        $summary['stok_kosong'] ?? 0,
                        0,
                        ',',
                        '.'
                    ) }}

                </div>

                <div class="kpi-note">
                    Perlu ditangani
                </div>

            </td>

            <td class="kpi-success">

                <div class="kpi-label">
                    Unit Penjualan
                </div>

                <div class="kpi-value value-success">

                    {{ number_format(
                        $summary['total_unit_terjual'] ?? 0,
                        0,
                        ',',
                        '.'
                    ) }}

                </div>

                <div class="kpi-note">
                    Selama periode
                </div>

            </td>

        </tr>

    </table>

    <table class="status-panel">

        <tr>

            <td class="status-label-cell status-{{ $inventoryStatus['tone'] }}">

                STATUS PERSEDIAAN

                <div style="margin-top: 5px; font-size: 11px;">

                    {{ $inventoryStatus['label'] }}

                </div>

            </td>

            <td class="status-description">

                <strong>
                    {{ $inventoryStatus['description'] }}
                </strong>

                {{ $inventoryStatus['recommendation'] }}

            </td>

        </tr>

    </table>

    @if (count($topPriorities) > 0)

        <div class="section">

            <h3 class="section-title">
                Tiga Prioritas Utama
            </h3>

            <table class="priority-list">

                @foreach ($topPriorities as $index => $item)

                    <tr>

                        <td class="priority-number">
                            {{ $index + 1 }}
                        </td>

                        <td class="priority-product">

                            <div class="product-name">
                                {{ $item['nama_barang'] ?? '-' }}
                            </div>

                            <div class="secondary">

                                {{ $item['kode_barang'] ?? '-' }}

                                · Stok

                                {{ number_format(
                                    $item['stok'] ?? 0,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                                {{ $item['satuan'] ?? '' }}

                            </div>

                        </td>

                        <td class="priority-condition">

                            <span class="badge badge-{{ $item['_priority_class'] }}">

                                {{ $item['_priority_label'] }}

                            </span>

                        </td>

                        <td class="priority-action">

                            Isi ulang

                            {{ number_format(
                                $item['rekomendasi_restock'] ?? 0,
                                0,
                                ',',
                                '.'
                            ) }}

                            {{ $item['satuan'] ?? '' }}

                        </td>

                    </tr>

                @endforeach

            </table>

        </div>

    @endif

    @if (count($firstAnalysisSections) > 0)

        <div class="section">

            <h3 class="section-title">
                Ringkasan dan Temuan Utama
            </h3>

            @foreach ($firstAnalysisSections as $section)

                <div class="analysis-block">

                    <div class="analysis-title">
                        {{ $section['title'] }}
                    </div>

                    <div class="analysis-body">{!! nl2br(
                        e($section['body'])
                    ) !!}</div>

                </div>

            @endforeach

        </div>

    @endif

    {{-- =====================================================
         HALAMAN 2 — ANALISIS DAN RENCANA TINDAKAN
         ===================================================== --}}

    <div class="page-break"></div>

    <h3 class="section-title">
        Analisis dan Rencana Tindakan
    </h3>

    <div class="information-box">

        Data angka pada laporan berasal dari catatan persediaan dan transaksi yang tersimpan ketika analisis dibuat. AI digunakan untuk membantu menyusun interpretasi dan rekomendasi, bukan untuk mengubah angka faktual.

    </div>

    @foreach ($remainingAnalysisSections as $section)

        <div class="analysis-block">

            <div class="analysis-title">
                {{ $section['title'] }}
            </div>

            <div class="analysis-body">{!! nl2br(
                e($section['body'])
            ) !!}</div>

        </div>

    @endforeach

    <div class="section">

        <h3 class="section-title">
            Rekomendasi Pengisian Ulang
        </h3>

        <div class="section-description">

            Prioritas ditentukan berdasarkan stok tersedia, batas minimum, penjualan selama periode, dan estimasi waktu ketersediaan barang.

        </div>

        @if (count($restockItems) > 0)

            <table class="data-table">

                <thead>

                    <tr>

                        <th
                            class="table-center"
                            style="width: 6%;"
                        >
                            No
                        </th>

                        <th style="width: 23%;">
                            Barang
                        </th>

                        <th
                            class="table-center"
                            style="width: 13%;"
                        >
                            Prioritas
                        </th>

                        <th
                            class="table-center"
                            style="width: 10%;"
                        >
                            Stok
                        </th>

                        <th
                            class="table-center"
                            style="width: 10%;"
                        >
                            Min.
                        </th>

                        <th
                            class="table-center"
                            style="width: 11%;"
                        >
                            Terjual
                        </th>

                        <th
                            class="table-center"
                            style="width: 13%;"
                        >
                            Estimasi
                        </th>

                        <th
                            class="table-center"
                            style="width: 14%;"
                        >
                            Saran
                        </th>

                    </tr>

                </thead>

                <tbody>

                    @foreach ($restockItems as $index => $item)

                        <tr>

                            <td class="table-center">
                                {{ $index + 1 }}
                            </td>

                            <td>

                                <div class="product-name">
                                    {{ $item['nama_barang'] ?? '-' }}
                                </div>

                                <div class="secondary">

                                    {{ $item['kode_barang'] ?? '-' }}

                                    ·

                                    {{ $item['kategori'] ?? '-' }}

                                </div>

                            </td>

                            <td class="table-center">

                                <span class="badge badge-{{ $item['_priority_class'] }}">

                                    {{ $item['_priority_label'] }}

                                </span>

                            </td>

                            <td class="table-center">

                                {{ number_format(
                                    $item['stok'] ?? 0,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                                {{ $item['satuan'] ?? '' }}

                            </td>

                            <td class="table-center">

                                {{ number_format(
                                    $item['stok_minimum'] ?? 0,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                            </td>

                            <td class="table-center">

                                {{ number_format(
                                    $item['total_terjual'] ?? 0,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                            </td>

                            <td class="table-center">

                                @if (($item['stok'] ?? 0) <= 0)

                                    <span class="badge badge-danger">
                                        Stok kosong
                                    </span>

                                @elseif (
                                    $item['estimasi_hari_habis']
                                    !== null
                                )

                                    {{ number_format(
                                        $item['estimasi_hari_habis'],
                                        1,
                                        ',',
                                        '.'
                                    ) }}

                                    hari

                                @else

                                    Belum tersedia

                                @endif

                            </td>

                            <td class="table-center">

                                <span class="badge badge-primary">

                                    +{{ number_format(
                                        $item['rekomendasi_restock'] ?? 0,
                                        0,
                                        ',',
                                        '.'
                                    ) }}

                                    {{ $item['satuan'] ?? '' }}

                                </span>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        @else

            <div class="information-box">

                Tidak terdapat barang yang memerlukan pengisian ulang berdasarkan data laporan.

            </div>

        @endif

        <div class="warning-box">

            Jumlah pengisian ulang merupakan rekomendasi pendukung berdasarkan data yang tersedia saat laporan dibuat. Jumlah pembelian tetap perlu disesuaikan dengan anggaran, kapasitas penyimpanan, dan kondisi operasional.

        </div>

    </div>

    <div class="section avoid-break">

        <h3 class="section-title">
            Ringkasan Data Operasional
        </h3>

        <table class="fact-table">

            <tr>

                <td>

                    <div class="fact-label">
                        Total Unit Stok
                    </div>

                    <div class="fact-value">

                        {{ number_format(
                            $summary['total_unit_stok'] ?? 0,
                            0,
                            ',',
                            '.'
                        ) }}

                    </div>

                </td>

                <td>

                    <div class="fact-label">
                        Barang Masuk
                    </div>

                    <div
                        class="fact-value"
                        style="color: #16875f;"
                    >

                        {{ number_format(
                            $summary['barang_masuk'] ?? 0,
                            0,
                            ',',
                            '.'
                        ) }}

                    </div>

                </td>

                <td>

                    <div class="fact-label">
                        Unit Penjualan
                    </div>

                    <div
                        class="fact-value"
                        style="color: #1769e0;"
                    >

                        {{ number_format(
                            $summary['total_unit_terjual'] ?? 0,
                            0,
                            ',',
                            '.'
                        ) }}

                    </div>

                </td>

            </tr>

            <tr>

                <td>

                    <div class="fact-label">
                        Barang Keluar Non-Penjualan
                    </div>

                    <div
                        class="fact-value"
                        style="color: #d9364a;"
                    >

                        {{ number_format(
                            $nonSalesOutgoing,
                            0,
                            ',',
                            '.'
                        ) }}

                    </div>

                </td>

                <td>

                    <div class="fact-label">
                        Jumlah Transaksi
                    </div>

                    <div class="fact-value">

                        {{ number_format(
                            $summary['jumlah_transaksi'] ?? 0,
                            0,
                            ',',
                            '.'
                        ) }}

                    </div>

                </td>

                <td>

                    <div class="fact-label">
                        Estimasi Nilai Persediaan
                    </div>

                    <div
                        class="fact-value"
                        style="color: #16875f;"
                    >

                        Rp{{ number_format(
                            $summary['nilai_persediaan'] ?? 0,
                            0,
                            ',',
                            '.'
                        ) }}

                    </div>

                </td>

            </tr>

        </table>

    </div>

    {{-- =====================================================
         HALAMAN 3 — PERFORMA PENJUALAN
         ===================================================== --}}

    @if (
        count($bestSellers) > 0
        || count($slowMovers) > 0
    )

        <div class="page-break"></div>

        <h3 class="section-title">
            Performa Penjualan Barang
        </h3>

        <div class="section-description">

            Perbandingan lima barang dengan penjualan tertinggi dan lima barang dengan pergerakan paling lambat selama periode laporan.

        </div>

        @if (count($bestSellers) > 0)

            <div class="section">

                <h3 class="section-title">
                    Top 5 Penjualan Tertinggi
                </h3>

                <table class="data-table">

                    <thead>

                        <tr>

                            <th
                                class="table-center"
                                style="width: 8%;"
                            >
                                Peringkat
                            </th>

                            <th style="width: 32%;">
                                Barang
                            </th>

                            <th style="width: 35%;">
                                Perbandingan Penjualan
                            </th>

                            <th
                                class="table-center"
                                style="width: 12%;"
                            >
                                Terjual
                            </th>

                            <th
                                class="table-center"
                                style="width: 13%;"
                            >
                                Stok
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($bestSellers as $index => $item)

                            @php
                                $barWidth = $maxSales > 0
                                    ? max(
                                        4,
                                        round(
                                            (
                                                ($item['total_terjual'] ?? 0)
                                                /
                                                $maxSales
                                            )
                                            * 100,
                                            1
                                        )
                                    )
                                    : 0;
                            @endphp

                            <tr>

                                <td class="table-center">
                                    {{ $index + 1 }}
                                </td>

                                <td>

                                    <div class="product-name">
                                        {{ $item['nama_barang'] ?? '-' }}
                                    </div>

                                    <div class="secondary">

                                        {{ $item['kode_barang'] ?? '-' }}

                                        ·

                                        {{ $item['kategori'] ?? '-' }}

                                    </div>

                                </td>

                                <td>

                                    <div class="bar-container">

                                        <div
                                            class="bar-fill"
                                            style="width: {{ $barWidth }}%;"
                                        ></div>

                                    </div>

                                </td>

                                <td class="table-center">

                                    {{ number_format(
                                        $item['total_terjual'] ?? 0,
                                        0,
                                        ',',
                                        '.'
                                    ) }}

                                    {{ $item['satuan'] ?? '' }}

                                </td>

                                <td class="table-center">

                                    {{ number_format(
                                        $item['stok'] ?? 0,
                                        0,
                                        ',',
                                        '.'
                                    ) }}

                                    {{ $item['satuan'] ?? '' }}

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

        @if (count($slowMovers) > 0)

            <div class="section">

                <h3 class="section-title">
                    Produk dengan Pergerakan Lambat
                </h3>

                <div class="section-description">

                    Produk berikut memiliki penjualan paling rendah dan tidak termasuk dalam Top 5 penjualan tertinggi.

                </div>

                <table class="data-table">

                    <thead>

                        <tr>

                            <th
                                class="table-center"
                                style="width: 8%;"
                            >
                                No
                            </th>

                            <th style="width: 38%;">
                                Barang
                            </th>

                            <th
                                class="table-center"
                                style="width: 18%;"
                            >
                                Terjual
                            </th>

                            <th
                                class="table-center"
                                style="width: 18%;"
                            >
                                Stok Saat Ini
                            </th>

                            <th
                                class="table-center"
                                style="width: 18%;"
                            >
                                Tindakan
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($slowMovers as $index => $item)

                            <tr>

                                <td class="table-center">
                                    {{ $index + 1 }}
                                </td>

                                <td>

                                    <div class="product-name">
                                        {{ $item['nama_barang'] ?? '-' }}
                                    </div>

                                    <div class="secondary">

                                        {{ $item['kode_barang'] ?? '-' }}

                                        ·

                                        {{ $item['kategori'] ?? '-' }}

                                    </div>

                                </td>

                                <td class="table-center">

                                    {{ number_format(
                                        $item['total_terjual'] ?? 0,
                                        0,
                                        ',',
                                        '.'
                                    ) }}

                                    {{ $item['satuan'] ?? '' }}

                                </td>

                                <td class="table-center">

                                    {{ number_format(
                                        $item['stok'] ?? 0,
                                        0,
                                        ',',
                                        '.'
                                    ) }}

                                    {{ $item['satuan'] ?? '' }}

                                </td>

                                <td class="table-center">

                                    @if (
                                        ($item['total_terjual'] ?? 0)
                                        <= 0
                                    )

                                        <span class="badge badge-danger">
                                            Evaluasi segera
                                        </span>

                                    @else

                                        <span class="badge badge-warning">
                                            Pantau penjualan
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

        <div class="warning-box">

            Produk dengan pergerakan lambat perlu dievaluasi sebelum melakukan penambahan stok. Pertimbangkan promosi, perubahan penempatan barang, penyesuaian harga, atau pengurangan jumlah pembelian berikutnya.

        </div>

    @endif

    <div
        class="information-box"
        style="margin-top: 18px;"
    >

        Laporan ini dibuat berdasarkan snapshot data saat analisis disimpan. Perubahan transaksi setelah waktu tersebut tidak otomatis mengubah isi laporan yang telah diterbitkan.

    </div>

</body>

</html>
