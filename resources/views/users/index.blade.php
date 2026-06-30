@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1 class="page-title">
            Manajemen Pengguna
        </h1>

        <p class="page-subtitle">
            Kelola akun Administrator dan Petugas yang dapat mengakses StockMind AI.
        </p>
    </div>

    <div class="page-action">
        <a
            href="{{ route('users.create') }}"
            class="btn btn-primary"
        >
            Tambah Pengguna
        </a>
    </div>

</div>

<div class="row g-3 mb-4">

    <div class="col-6 col-lg-3">
        <div class="stat-card primary">
            <div class="card-body">

                <div class="stat-label">
                    Total Pengguna
                </div>

                <h2 class="stat-value text-primary">
                    {{ $totalUsers }}
                </h2>

                <p class="stat-note">
                    Seluruh akun
                </p>

            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="stat-card success">
            <div class="card-body">

                <div class="stat-label">
                    Pengguna Aktif
                </div>

                <h2 class="stat-value text-success">
                    {{ $totalActiveUsers }}
                </h2>

                <p class="stat-note">
                    Dapat login
                </p>

            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="stat-card warning">
            <div class="card-body">

                <div class="stat-label">
                    Administrator
                </div>

                <h2 class="stat-value text-warning">
                    {{ $totalAdmins }}
                </h2>

                <p class="stat-note">
                    Akses penuh
                </p>

            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="stat-card primary">
            <div class="card-body">

                <div class="stat-label">
                    Petugas
                </div>

                <h2 class="stat-value text-primary">
                    {{ $totalPetugas }}
                </h2>

                <p class="stat-note">
                    Operasional stok
                </p>

            </div>
        </div>
    </div>

</div>

<div class="card panel-card table-card">
    <div class="card-body">

        <div class="mb-3">

            <h2 class="section-title">
                Daftar Pengguna
            </h2>

            <p class="section-subtitle">
                Akun nonaktif tidak dapat login ke aplikasi.
            </p>

        </div>

        <div class="app-table-wrapper">

            <table
                class="table app-table"
                style="min-width: 1000px;"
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
                            Pengguna
                        </th>

                        <th>
                            Email
                        </th>

                        <th
                            class="table-center"
                            width="120"
                        >
                            Role
                        </th>

                        <th
                            class="table-center"
                            width="120"
                        >
                            Status
                        </th>

                        <th
                            class="table-center"
                            width="160"
                        >
                            Dibuat
                        </th>

                        <th
                            class="table-center"
                            width="340"
                        >
                            Aksi
                        </th>

                    </tr>
                </thead>

                <tbody>

                    @forelse ($users as $user)

                        <tr>

                            <td class="table-center">
                                {{ $loop->iteration }}
                            </td>

                            <td>

                                <div class="product-name">
                                    {{ $user->name }}
                                </div>

                                @if (auth()->id() === $user->id)

                                    <div class="mt-1">
                                        <span class="app-badge badge-primary-soft">
                                            Akun Anda
                                        </span>
                                    </div>

                                @endif

                            </td>

                            <td>
                                {{ $user->email }}
                            </td>

                            <td class="table-center">

                                @if ($user->role === 'admin')

                                    <span class="app-badge badge-warning-soft">
                                        Administrator
                                    </span>

                                @else

                                    <span class="app-badge badge-primary-soft">
                                        Petugas
                                    </span>

                                @endif

                            </td>

                            <td class="table-center">

                                @if ($user->status)

                                    <span class="app-badge badge-success-soft">
                                        Aktif
                                    </span>

                                @else

                                    <span class="app-badge badge-danger-soft">
                                        Nonaktif
                                    </span>

                                @endif

                            </td>

                            <td class="table-center table-nowrap">

                                {{ $user->created_at
                                    ?->format('d-m-Y H:i') ?? '-' }}

                            </td>

                            <td class="table-actions">

                                <div class="d-flex justify-content-center flex-wrap gap-2">

                                    <a
                                        href="{{ route(
                                            'users.edit',
                                            $user
                                        ) }}"
                                        class="btn btn-warning btn-action"
                                    >
                                        Edit
                                    </a>

                                    <a
                                        href="{{ route(
                                            'users.reset-password.form',
                                            $user
                                        ) }}"
                                        class="btn btn-outline-primary btn-action"
                                    >
                                        Reset Password
                                    </a>

                                    @if (auth()->id() !== $user->id)

                                        <form
                                            action="{{ route(
                                                'users.toggle-status',
                                                $user
                                            ) }}"
                                            method="POST"
                                            onsubmit="return confirm('{{ $user->status ? 'Nonaktifkan pengguna ini?' : 'Aktifkan pengguna ini?' }}')"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button
                                                type="submit"
                                                class="btn {{ $user->status ? 'btn-outline-danger' : 'btn-success' }} btn-action"
                                            >
                                                {{ $user->status ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>

                                        </form>

                                    @else

                                        <button
                                            type="button"
                                            class="btn btn-outline-secondary btn-action"
                                            disabled
                                        >
                                            Akun Aktif
                                        </button>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="7"
                                class="empty-state"
                            >

                                <div class="empty-state-title">
                                    Belum ada pengguna
                                </div>

                                Tambahkan akun Administrator atau Petugas untuk memulai.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>
</div>

@endsection
