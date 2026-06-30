@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1 class="page-title">
            Tambah Pengguna
        </h1>

        <p class="page-subtitle">
            Buat akun baru untuk Administrator atau Petugas.
        </p>
    </div>

</div>

<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="card panel-card">
            <div class="card-body p-4">

                <form
                    action="{{ route('users.store') }}"
                    method="POST"
                >
                    @csrf

                    <div class="mb-3">

                        <label class="form-label">
                            Nama Pengguna
                        </label>

                        <input
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            class="form-control @error('name') is-invalid @enderror"
                            maxlength="100"
                            required
                        >

                        @error('name')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Email
                        </label>

                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            maxlength="150"
                            required
                        >

                        @error('email')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Role
                            </label>

                            <select
                                name="role"
                                class="form-select @error('role') is-invalid @enderror"
                                required
                            >

                                @foreach ($roles as $value => $label)

                                    <option
                                        value="{{ $value }}"
                                        @selected(old('role', 'petugas') === $value)
                                    >
                                        {{ $label }}
                                    </option>

                                @endforeach

                            </select>

                            @error('role')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label d-block">
                                Status Akun
                            </label>

                            <input
                                type="hidden"
                                name="status"
                                value="0"
                            >

                            <div class="form-check form-switch mt-2">

                                <input
                                    type="checkbox"
                                    name="status"
                                    value="1"
                                    class="form-check-input"
                                    id="status"
                                    @checked(old('status', 1))
                                >

                                <label
                                    class="form-check-label"
                                    for="status"
                                >
                                    Pengguna aktif dan dapat login
                                </label>

                            </div>

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Password
                            </label>

                            <input
                                type="password"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                minlength="8"
                                required
                            >

                            @error('password')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Konfirmasi Password
                            </label>

                            <input
                                type="password"
                                name="password_confirmation"
                                class="form-control"
                                minlength="8"
                                required
                            >

                        </div>

                    </div>

                    <div class="alert alert-info">
                        Password minimal 8 karakter. Akun Petugas dapat mengelola barang, transaksi stok, stock opname, dan analisis, tetapi tidak dapat mengelola pengguna.
                    </div>

                    <div class="d-flex gap-2">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Simpan Pengguna
                        </button>

                        <a
                            href="{{ route('users.index') }}"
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
