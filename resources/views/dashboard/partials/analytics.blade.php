<div class="card panel-card filter-card mt-4">
    <div class="card-body">

        <form
            action="{{ route('dashboard') }}"
            method="GET"
            class="row align-items-center g-3"
        >
            <div class="col-md">
                <h2 class="section-title">
                    Periode Analisis
                </h2>

                <p class="section-subtitle">
                    Data penjualan dihitung dari
                    {{ $startDate->format('d-m-Y') }}
                    sampai
                    {{ $endDate->format('d-m-Y') }}.
                </p>
            </div>

            <div class="col-md-auto">
                <select
                    name="period"
                    class="form-select"
                    onchange="this.form.submit()"
                >
                    <option
                        value="7"
                        @selected($period === 7)
                    >
                        7 Hari Terakhir
                    </option>

                    <option
                        value="30"
                        @selected($period === 30)
                    >
                        30 Hari Terakhir
                    </option>

                    <option
                        value="90"
                        @selected($period === 90)
                    >
                        90 Hari Terakhir
                    </option>
                </select>
            </div>
        </form>

    </div>
</div>

<div class="row g-4 mt-1">

    <div class="col-xl-7">
        <div class="card panel-card table-card h-100">
            <div class="card-body">

                <div class="mb-3">
                    <h2 class="section-title">
                        Prioritas Restock
                    </h2>

                    <p class="section-subtitle">
                        Barang yang stoknya kosong, menipis,
                        atau diperkirakan segera habis.
                    </p>
                </div>

                <div class="app-table-wrapper">
                    <table
                        class="table app-table"
                        style="min-width: 760px;"
                    >
                        <thead>
                            <tr>
                                <th>
                                    Barang
                                </th>

                                <th class="table-center">
                                    Stok
                                </th>

                                <th class="table-center">
                                    Terjual
                                </th>

                                <th class="table-center">
                                    Estimasi Habis
                                </th>

                                <th class="table-center">
                                    Rekomendasi
                                </th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse ($restockItems as $product)

                                <tr>
                                    <td>
                                        <div class="product-name">
                                            {{ $product->nama_barang }}
                                        </div>

                                        <div class="secondary-text">
                                            {{ $product->kode_barang }}
                                            ·
                                            {{ $product->category->nama_kategori ?? '-' }}
                                        </div>
                                    </td>

                                    <td class="table-center">
                                        <div class="fw-semibold">
                                            {{ $product->stok }}
                                            {{ $product->satuan }}
                                        </div>

                                        <div class="secondary-text">
                                            Minimum:
                                            {{ $product->stok_minimum }}
                                        </div>
                                    </td>

                                    <td class="table-center">
                                        <strong>
                                            {{ $product->total_terjual }}
                                        </strong>

                                        <div class="secondary-text">
                                            {{ $period }} hari
                                        </div>
                                    </td>

                                    <td class="table-center">
                                        @if ($product->estimasi_hari_habis === 0)

                                            <span class="app-badge badge-danger-soft">
                                                Sudah Habis
                                            </span>

                                        @elseif ($product->estimasi_hari_habis !== null)

                                            @if ($product->estimasi_hari_habis <= 3)
                                                <span class="app-badge badge-danger-soft">
                                                    ±{{ $product->estimasi_hari_habis }} hari
                                                </span>
                                            @else
                                                <span class="app-badge badge-warning-soft">
                                                    ±{{ $product->estimasi_hari_habis }} hari
                                                </span>
                                            @endif

                                        @else

                                            <span class="app-badge badge-secondary-soft">
                                                Data Belum Cukup
                                            </span>

                                        @endif
                                    </td>

                                    <td class="table-center">
                                        <div class="fw-semibold text-primary">
                                            +{{ $product->jumlah_restock }}
                                            {{ $product->satuan }}
                                        </div>

                                        <div class="secondary-text">
                                            Target:
                                            {{ $product->target_stok }}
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
                                            Tidak ada prioritas restock
                                        </div>

                                        Kondisi stok saat ini masih aman.
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card panel-card h-100">
            <div class="card-body">

                <h2 class="section-title">
                    Ringkasan Periode
                </h2>

                <p class="section-subtitle mb-4">
                    Aktivitas stok selama
                    {{ $period }} hari terakhir.
                </p>

                <div class="row g-3">

                    <div class="col-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="secondary-text mb-2">
                                Transaksi
                            </div>

                            <div class="fs-4 fw-bold text-primary">
                                {{ $transaksiPeriode }}
                            </div>
                        </div>
                    </div>

                    <div class="col-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="secondary-text mb-2">
                                Barang Masuk
                            </div>

                            <div class="fs-4 fw-bold text-success">
                                {{ $barangMasukPeriode }}
                            </div>
                        </div>
                    </div>

                    <div class="col-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="secondary-text mb-2">
                                Barang Keluar
                            </div>

                            <div class="fs-4 fw-bold text-danger">
                                {{ $barangKeluarPeriode }}
                            </div>
                        </div>
                    </div>

                    <div class="col-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="secondary-text mb-2">
                                Produk Terjual
                            </div>

                            <div class="fs-4 fw-bold">
                                {{ $bestSellers->count() }}
                            </div>
                        </div>
                    </div>

                </div>

                <div class="alert alert-info mt-4 mb-0">
                    Estimasi stok habis merupakan perkiraan
                    berdasarkan rata-rata transaksi penjualan
                    selama periode yang dipilih.
                </div>

            </div>
        </div>
    </div>

</div>

<div class="row g-4 mt-1">

    <div class="col-lg-6">
        <div class="card panel-card h-100">
            <div class="card-body">

                <h2 class="section-title">
                    Barang Terlaris
                </h2>

                <p class="section-subtitle mb-4">
                    Berdasarkan transaksi penjualan.
                </p>

                @forelse ($bestSellers as $product)

                    @php
                        $percentage = min(
                            100,
                            (int) round(
                                (
                                    $product->total_terjual
                                    / $maxBestSeller
                                ) * 100
                            )
                        );
                    @endphp

                    <div class="mb-4">

                        <div class="d-flex justify-content-between gap-3 mb-2">

                            <div>
                                <div class="product-name">
                                    {{ $loop->iteration }}.
                                    {{ $product->nama_barang }}
                                </div>

                                <div class="secondary-text">
                                    {{ $product->kode_barang }}
                                </div>
                            </div>

                            <div class="text-end table-nowrap">
                                <strong>
                                    {{ $product->total_terjual }}
                                </strong>

                                {{ $product->satuan }}
                            </div>

                        </div>

                        <div
                            class="progress"
                            style="height: 8px;"
                        >
                            <div
                                class="progress-bar"
                                style="width: {{ $percentage }}%;"
                            ></div>
                        </div>

                    </div>

                @empty

                    <div class="empty-state">
                        <div class="empty-state-title">
                            Belum ada data penjualan
                        </div>

                        Catat transaksi keluar dengan alasan
                        penjualan untuk melihat peringkat.
                    </div>

                @endforelse

            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card panel-card h-100">
            <div class="card-body">

                <h2 class="section-title">
                    Barang Kurang Laku
                </h2>

                <p class="section-subtitle mb-4">
                    Barang aktif dengan penjualan paling rendah.
                </p>

                <div class="list-group list-group-flush">

                    @forelse ($slowMovers as $product)

                        <div class="list-group-item px-0 py-3">

                            <div class="d-flex justify-content-between gap-3">

                                <div>
                                    <div class="product-name">
                                        {{ $loop->iteration }}.
                                        {{ $product->nama_barang }}
                                    </div>

                                    <div class="secondary-text">
                                        Stok tersedia:
                                        {{ $product->stok }}
                                        {{ $product->satuan }}
                                    </div>
                                </div>

                                <div class="text-end">

                                    @if ($product->total_terjual === 0)

                                        <span class="app-badge badge-danger-soft">
                                            Belum Terjual
                                        </span>

                                    @else

                                        <span class="app-badge badge-warning-soft">
                                            {{ $product->total_terjual }}
                                            Terjual
                                        </span>

                                    @endif

                                </div>

                            </div>

                        </div>

                    @empty

                        <div class="empty-state">
                            <div class="empty-state-title">
                                Belum ada data barang
                            </div>

                            Data akan muncul setelah barang tersedia.
                        </div>

                    @endforelse

                </div>

            </div>
        </div>
    </div>

</div>

<div class="card panel-card table-card mt-4">
    <div class="card-body">

        <div class="mb-3">
            <h2 class="section-title">
                Aktivitas Stok Terbaru
            </h2>

            <p class="section-subtitle">
                Enam transaksi persediaan terakhir.
            </p>
        </div>

        <div class="app-table-wrapper">
            <table
                class="table app-table"
                style="min-width: 850px;"
            >
                <thead>
                    <tr>
                        <th>
                            Transaksi
                        </th>

                        <th>
                            Barang
                        </th>

                        <th class="table-center">
                            Jenis
                        </th>

                        <th class="table-center">
                            Jumlah
                        </th>

                        <th class="table-center">
                            Perubahan Stok
                        </th>

                        <th>
                            Petugas
                        </th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($recentMovements as $movement)

                        <tr>
                            <td>
                                <div class="transaction-code">
                                    {{ $movement->nomor_transaksi }}
                                </div>

                                <div class="secondary-text">
                                    {{ $movement->tanggal_transaksi->format('d-m-Y H:i') }}
                                </div>
                            </td>

                            <td>
                                <div class="product-name">
                                    {{ $movement->product->nama_barang ?? '-' }}
                                </div>

                                <div class="secondary-text">
                                    {{ $movement->alasan_label }}
                                </div>
                            </td>

                            <td class="table-center">
                                @if ($movement->jenis === 'masuk')
                                    <span class="app-badge badge-success-soft">
                                        Masuk
                                    </span>
                                @else
                                    <span class="app-badge badge-danger-soft">
                                        Keluar
                                    </span>
                                @endif
                            </td>

                            <td class="table-center">
                                <strong>
                                    {{ $movement->jumlah }}
                                </strong>

                                {{ $movement->product->satuan ?? '' }}
                            </td>

                            <td class="table-center">
                                <div class="stock-flow">
                                    <span>
                                        {{ $movement->stok_sebelum }}
                                    </span>

                                    <span class="stock-arrow">
                                        →
                                    </span>

                                    <strong>
                                        {{ $movement->stok_sesudah }}
                                    </strong>
                                </div>
                            </td>

                            <td>
                                {{ $movement->user->name ?? '-' }}
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td
                                colspan="6"
                                class="empty-state"
                            >
                                <div class="empty-state-title">
                                    Belum ada aktivitas stok
                                </div>

                                Transaksi terbaru akan tampil di sini.
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

    </div>
</div>
