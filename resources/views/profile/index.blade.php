@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1 class="page-title">
            Profil Saya
        </h1>

        <p class="page-subtitle">
            Kelola informasi akun dan password Anda.
        </p>
    </div>

</div>

<div class="row g-4">

    <div class="col-lg-7">

        <div class="card panel-card h-100">
            <div class="card-body p-4">

                <div class="mb-4">

                    <h2 class="section-title">
                        Informasi Profil
                    </h2>

                    <p class="section-subtitle">
                        Nama dan email akan digunakan sebagai identitas pengguna di dalam aplikasi.
                    </p>

                </div>

                <form
                    action="{{ route('profile.update') }}"
                    method="POST"
                >
                    @csrf
                    @method('PUT')

                    <div class="mb-3">

                        <label class="form-label">
                            Nama Pengguna
                        </label>

                        <input
                            type="text"
                            name="name"
                            value="{{ old(
                                'name',
                                $user->name
                            ) }}"
                            class="form-control @error('name') is-invalid @enderror"
                            maxlength="100"
                            autocomplete="name"
                            required
                        >

                        @error('name')

                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>

                        @enderror

                    </div>

                    <div class="mb-4">

                        <label class="form-label">
                            Email
                        </label>

                        <input
                            type="email"
                            name="email"
                            value="{{ old(
                                'email',
                                $user->email
                            ) }}"
                            class="form-control @error('email') is-invalid @enderror"
                            maxlength="150"
                            autocomplete="email"
                            required
                        >

                        @error('email')

                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>

                        @enderror

                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Simpan Profil
                    </button>

                </form>

            </div>
        </div>

    </div>

    <div class="col-lg-5">

        <div class="card panel-card h-100">
            <div class="card-body p-4">

                <div class="mb-4">

                    <h2 class="section-title">
                        Informasi Akun
                    </h2>

                    <p class="section-subtitle">
                        Role dan status hanya dapat diubah oleh Administrator.
                    </p>

                </div>

                <div class="border rounded-3 p-3 mb-3">

                    <div class="secondary-text">
                        Role Pengguna
                    </div>

                    <div class="mt-2">

                        @if ($user->isAdmin())

                            <span class="app-badge badge-warning-soft">
                                Administrator
                            </span>

                        @else

                            <span class="app-badge badge-primary-soft">
                                Petugas
                            </span>

                        @endif

                    </div>

                </div>

                <div class="border rounded-3 p-3 mb-3">

                    <div class="secondary-text">
                        Status Akun
                    </div>

                    <div class="mt-2">

                        @if ($user->status)

                            <span class="app-badge badge-success-soft">
                                Aktif
                            </span>

                        @else

                            <span class="app-badge badge-danger-soft">
                                Nonaktif
                            </span>

                        @endif

                    </div>

                </div>

                <div class="border rounded-3 p-3">

                    <div class="secondary-text">
                        Akun Dibuat
                    </div>

                    <div class="fw-semibold mt-2">
                        {{ $user->created_at
                            ?->format('d-m-Y H:i') ?? '-' }}
                    </div>

                </div>

            </div>
        </div>

    </div>

</div>

<div class="card panel-card mt-4">
    <div class="card-body p-4">

        <div class="mb-4">

            <h2 class="section-title">
                Ganti Password
            </h2>

            <p class="section-subtitle">
                Masukkan password saat ini untuk melakukan perubahan password.
            </p>

        </div>

        <form
            action="{{ route(
                'profile.password.update'
            ) }}"
            method="POST"
        >
            @csrf
            @method('PUT')

            <div class="row">

                <div class="col-lg-4 mb-3">

                    <label class="form-label">
                        Password Saat Ini
                    </label>

                    <input
                        type="password"
                        name="current_password"
                        class="form-control @error('current_password') is-invalid @enderror"
                        autocomplete="current-password"
                        required
                    >

                    @error('current_password')

                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>

                    @enderror

                </div>

                <div class="col-lg-4 mb-3">

                    <label class="form-label">
                        Password Baru
                    </label>

                    <input
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    @error('password')

                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>

                    @enderror

                </div>

                <div class="col-lg-4 mb-3">

                    <label class="form-label">
                        Konfirmasi Password Baru
                    </label>

                    <input
                        type="password"
                        name="password_confirmation"
                        class="form-control"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                </div>

            </div>

            <div class="alert alert-warning">
                Gunakan password minimal 8 karakter dan hindari menggunakan password yang sama dengan akun lain.
            </div>

            <button
                type="submit"
                class="btn btn-primary"
                onclick="return confirm('Yakin ingin mengganti password akun Anda?')"
            >
                Ganti Password
            </button>

        </form>

    </div>
</div>

@endsection
