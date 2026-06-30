@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1 class="page-title">
            Reset Password
        </h1>

        <p class="page-subtitle">
            Buat password baru untuk {{ $managedUser->name }}.
        </p>
    </div>

</div>

<div class="row justify-content-center">
    <div class="col-lg-7">

        <div class="card panel-card">
            <div class="card-body p-4">

                <div class="border rounded-3 p-3 mb-4">

                    <div class="secondary-text">
                        Pengguna
                    </div>

                    <div class="fw-bold mt-1">
                        {{ $managedUser->name }}
                    </div>

                    <div class="secondary-text mt-1">
                        {{ $managedUser->email }}
                        ·
                        {{ $managedUser->role_label }}
                    </div>

                </div>

                <form
                    action="{{ route(
                        'users.reset-password',
                        $managedUser
                    ) }}"
                    method="POST"
                >
                    @csrf
                    @method('PUT')

                    <div class="mb-3">

                        <label class="form-label">
                            Password Baru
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

                    <div class="mb-4">

                        <label class="form-label">
                            Konfirmasi Password Baru
                        </label>

                        <input
                            type="password"
                            name="password_confirmation"
                            class="form-control"
                            minlength="8"
                            required
                        >

                    </div>

                    <div class="alert alert-warning">
                        Setelah password direset, informasikan password baru secara aman kepada pengguna. Jangan mengirimkan password melalui grup atau media publik.
                    </div>

                    <div class="d-flex gap-2">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Reset Password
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
