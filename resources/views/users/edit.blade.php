@extends('layouts.app')

@section('content')

@php
    $isOwnAccount =
        auth()->id() === $managedUser->id;
@endphp

<div class="page-header">

    <div>
        <h1 class="page-title">
            Edit Pengguna
        </h1>

        <p class="page-subtitle">
            Perbarui identitas, role, dan status pengguna.
        </p>
    </div>

</div>

<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="card panel-card">
            <div class="card-body p-4">

                @if ($isOwnAccount)

                    <div class="alert alert-warning">
                        Anda sedang mengedit akun sendiri. Role dan status akun tidak dapat diubah untuk mencegah kehilangan akses Administrator.
                    </div>

                @endif

                <form
                    action="{{ route(
                        'users.update',
                        $managedUser
                    ) }}"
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
                                $managedUser->name
                            ) }}"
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
                            value="{{ old(
                                'email',
                                $managedUser->email
                            ) }}"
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

                            @if ($isOwnAccount)

                                <input
                                    type="hidden"
                                    name="role"
                                    value="{{ $managedUser->role }}"
                                >

                                <input
                                    type="text"
                                    class="form-control"
                                    value="{{ $managedUser->role_label }}"
                                    disabled
                                >

                            @else

                                <select
                                    name="role"
                                    class="form-select @error('role') is-invalid @enderror"
                                    required
                                >

                                    @foreach ($roles as $value => $label)

                                        <option
                                            value="{{ $value }}"
                                            @selected(
                                                old(
                                                    'role',
                                                    $managedUser->role
                                                ) === $value
                                            )
                                        >
                                            {{ $label }}
                                        </option>

                                    @endforeach

                                </select>

                            @endif

                            @error('role')
                                <div class="invalid-feedback d-block">
                                    {{ $message }}
                                </div>
                            @enderror

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label d-block">
                                Status Akun
                            </label>

                            @if ($isOwnAccount)

                                <input
                                    type="hidden"
                                    name="status"
                                    value="1"
                                >

                                <div class="form-check form-switch mt-2">

                                    <input
                                        type="checkbox"
                                        class="form-check-input"
                                        checked
                                        disabled
                                    >

                                    <label class="form-check-label">
                                        Aktif
                                    </label>

                                </div>

                            @else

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
                                        @checked(
                                            old(
                                                'status',
                                                $managedUser->status
                                            )
                                        )
                                    >

                                    <label
                                        class="form-check-label"
                                        for="status"
                                    >
                                        Pengguna aktif dan dapat login
                                    </label>

                                </div>

                            @endif

                        </div>

                    </div>

                    <div class="d-flex gap-2">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Simpan Perubahan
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
