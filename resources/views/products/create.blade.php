@extends('layouts.app')

@section('content')

<div class="row justify-content-center">
    <div class="col-lg-9">

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <h2 class="fw-bold mb-1">
                    Tambah Barang
                </h2>

                <p class="text-muted mb-4">
                    Masukkan informasi master barang.
                </p>

                <div class="alert alert-info">
                    Kode barang dibuat otomatis. Stok awal bernilai 0 dan nantinya ditambahkan melalui transaksi barang masuk.
                </div>

                <form
                    action="{{ route('products.store') }}"
                    method="POST"
                >
                    @csrf

                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                Kategori
                            </label>

                            <select
                                name="category_id"
                                class="form-select @error('category_id') is-invalid @enderror"
                                required
                            >
                                <option value="">
                                    Pilih Kategori
                                </option>

                                @foreach ($categories as $category)
                                    <option
                                        value="{{ $category->id }}"
                                        @selected(old('category_id') == $category->id)
                                    >
                                        {{ $category->nama_kategori }}
                                    </option>
                                @endforeach
                            </select>

                            @error('category_id')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                Nama Barang
                            </label>

                            <input
                                type="text"
                                name="nama_barang"
                                value="{{ old('nama_barang') }}"
                                class="form-control @error('nama_barang') is-invalid @enderror"
                                placeholder="Contoh: Kopi Sachet"
                                required
                            >

                            @error('nama_barang')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-4 mb-3">
                            <label class="form-label">
                                Satuan
                            </label>

                            <select
                                name="satuan"
                                class="form-select @error('satuan') is-invalid @enderror"
                                required
                            >
                                <option value="">
                                    Pilih Satuan
                                </option>

                                @foreach ($units as $unit)
                                    <option
                                        value="{{ $unit }}"
                                        @selected(old('satuan') === $unit)
                                    >
                                        {{ $unit }}
                                    </option>
                                @endforeach
                            </select>

                            @error('satuan')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">
                                Harga Beli
                            </label>

                            <input
                                type="number"
                                name="harga_beli"
                                value="{{ old('harga_beli', 0) }}"
                                class="form-control @error('harga_beli') is-invalid @enderror"
                                min="0"
                                step="0.01"
                                required
                            >

                            @error('harga_beli')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">
                                Harga Jual
                            </label>

                            <input
                                type="number"
                                name="harga_jual"
                                value="{{ old('harga_jual', 0) }}"
                                class="form-control @error('harga_jual') is-invalid @enderror"
                                min="0"
                                step="0.01"
                                required
                            >

                            @error('harga_jual')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Batas Minimum Stok
                            </label>

                            <input
                                type="number"
                                name="stok_minimum"
                                value="{{ old('stok_minimum', 5) }}"
                                class="form-control @error('stok_minimum') is-invalid @enderror"
                                min="0"
                                required
                            >

                            @error('stok_minimum')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-4">
                            <label class="form-label">
                                Status
                            </label>

                            <select
                                name="status"
                                class="form-select @error('status') is-invalid @enderror"
                                required
                            >
                                <option
                                    value="1"
                                    @selected(old('status', '1') == '1')
                                >
                                    Aktif
                                </option>

                                <option
                                    value="0"
                                    @selected(old('status') == '0')
                                >
                                    Nonaktif
                                </option>
                            </select>

                            @error('status')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                    </div>

                    <div class="d-flex gap-2">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Simpan
                        </button>

                        <a
                            href="{{ route('products.index') }}"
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
