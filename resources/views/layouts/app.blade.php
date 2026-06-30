<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="StockMind AI - Sistem Informasi Persediaan Barang"
    >

    <meta
        name="theme-color"
        content="#1769e0"
    >

    <title>
        {{ $title ?? 'StockMind AI' }}
    </title>

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="{{ asset('css/stockmind.css') }}"
        rel="stylesheet"
    >

    @stack('styles')
</head>

<body>

    @auth

        <nav class="navbar navbar-expand-xl navbar-dark app-navbar sticky-top">

            <div class="app-container navbar-container">

                <a
                    href="{{ route('dashboard') }}"
                    class="navbar-brand app-brand"
                >
                    <span class="brand-mark">
                        S
                    </span>

                    <span class="brand-text">
                        StockMind AI
                    </span>
                </a>

                <button
                    class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar"
                    aria-expanded="false"
                    aria-label="Buka navigasi"
                >
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div
                    class="collapse navbar-collapse"
                    id="mainNavbar"
                >

                    <ul class="navbar-nav app-navigation me-auto">

                        <li class="nav-item">

                            <a
                                href="{{ route('dashboard') }}"
                                class="nav-link app-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                            >
                                Dashboard
                            </a>

                        </li>

                        <li class="nav-item">

                            <a
                                href="{{ route('categories.index') }}"
                                class="nav-link app-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}"
                            >
                                Kategori
                            </a>

                        </li>

                        <li class="nav-item">

                            <a
                                href="{{ route('products.index') }}"
                                class="nav-link app-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}"
                            >
                                Barang
                            </a>

                        </li>

                        <li class="nav-item">

                            <a
                                href="{{ route('stock-movements.index') }}"
                                class="nav-link app-nav-link {{ request()->routeIs('stock-movements.*') ? 'active' : '' }}"
                            >
                                Transaksi Stok
                            </a>

                        </li>

                        <li class="nav-item">

                            <a
                                href="{{ route('stock-opnames.index') }}"
                                class="nav-link app-nav-link {{ request()->routeIs('stock-opnames.*') ? 'active' : '' }}"
                            >
                                Stock Opname
                            </a>

                        </li>

                        <li class="nav-item">

                            <a
                                href="{{ route('ai-reports.index') }}"
                                class="nav-link app-nav-link {{ request()->routeIs('ai-reports.*') ? 'active' : '' }}"
                            >
                                Analisis AI
                            </a>

                        </li>

                        @if (auth()->user()->isAdmin())

                            <li class="nav-item">

                                <a
                                    href="{{ route('users.index') }}"
                                    class="nav-link app-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}"
                                >
                                    Pengguna
                                </a>

                            </li>

                        @endif

                    </ul>

                    <div class="user-panel">

                        <div class="user-avatar">
                            {{ strtoupper(
                                substr(
                                    auth()->user()->name,
                                    0,
                                    1
                                )
                            ) }}
                        </div>

                        <div class="user-identity">

                            <div class="user-name">
                                {{ auth()->user()->name }}
                            </div>

                            <div class="user-role">
                                {{ auth()->user()->role_label }}
                            </div>

                        </div>

                        <a
                            href="{{ route('profile.show') }}"
                            class="btn btn-sm profile-button {{ request()->routeIs('profile.*') ? 'active' : '' }}"
                        >
                            Profil
                        </a>

                        <form
                            action="{{ route('logout') }}"
                            method="POST"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="btn btn-sm logout-button"
                            >
                                Logout
                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </nav>

    @endauth

    <main class="app-main">

        <div class="app-container">

            @if (session('success'))

                <div class="alert alert-success alert-dismissible fade show app-alert">

                    <div class="alert-indicator"></div>

                    <div>
                        {{ session('success') }}
                    </div>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Tutup"
                    ></button>

                </div>

            @endif

            @if (session('error'))

                <div class="alert alert-danger alert-dismissible fade show app-alert">

                    <div class="alert-indicator"></div>

                    <div>
                        {{ session('error') }}
                    </div>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Tutup"
                    ></button>

                </div>

            @endif

            @yield('content')

        </div>

    </main>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    ></script>

    @stack('scripts')

</body>

</html>
