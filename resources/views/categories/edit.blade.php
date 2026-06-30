@extends('layouts.app')

@section('content')

<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <h2 class="fw-bold mb-1">
                    Edit Kategori
                </h2>

                <p class="text-muted mb-4">
                    Perbarui informasi kategori barang.
                </p>

                <form
                    action="{{ route('categories.update', $category) }}"
                    method="POST"
                >
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">
                            Nama Kategori
                        </label>

                        <input
                            type="text"
                            name="nama_kategori"
                            value="{{ old('nama_kategori', $category->nama_kategori) }}"
                            class="form-control @error('nama_kategori') is-invalid @enderror"
                            required
                            autofocus
                        >

                        @error('nama_kategori')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Deskripsi
                        </label>

                        <textarea
                            name="deskripsi"
                            rows="4"
                            class="form-control @error('deskripsi') is-invalid @enderror"
                        >{{ old('deskripsi', $category->deskripsi) }}</textarea>

                        @error('deskripsi')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="mb-4">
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
                                @selected(
                                    old('status', $category->status ? '1' : '0') == '1'
                                )
                            >
                                Aktif
                            </option>

                            <option
                                value="0"
                                @selected(
                                    old('status', $category->status ? '1' : '0') == '0'
                                )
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

                    <div class="d-flex gap-2">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Update
                        </button>

                        <a
                            href="{{ route('categories.index') }}"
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
