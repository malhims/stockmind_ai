<?php

use App\Http\Controllers\AiReportController;
use App\Http\Controllers\AiReportPdfController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(
            'dashboard'
        );
    }

    return redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Guest
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get(
        '/login',
        [
            AuthController::class,
            'showLogin',
        ]
    )->name('login');

    Route::post(
        '/login',
        [
            AuthController::class,
            'login',
        ]
    )->name('login.process');
});

/*
|--------------------------------------------------------------------------
| Pengguna Terautentikasi
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'active',
])->group(function () {
    Route::get(
        '/dashboard',
        [
            DashboardController::class,
            'index',
        ]
    )->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Profil Semua Pengguna
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/profile',
        [
            ProfileController::class,
            'show',
        ]
    )->name('profile.show');

    Route::put(
        '/profile',
        [
            ProfileController::class,
            'update',
        ]
    )->name('profile.update');

    Route::put(
        '/profile/password',
        [
            ProfileController::class,
            'updatePassword',
        ]
    )->name(
        'profile.password.update'
    );

    /*
    |--------------------------------------------------------------------------
    | Modul Admin dan Petugas
    |--------------------------------------------------------------------------
    */

    Route::middleware(
        'role:admin,petugas'
    )->group(function () {
        Route::resource(
            'categories',
            CategoryController::class
        )->except([
            'show',
        ]);

        Route::get(
            '/products/export/csv',
            [
                ProductController::class,
                'exportCsv',
            ]
        )->name(
            'products.export.csv'
        );

        Route::resource(
            'products',
            ProductController::class
        )->except([
            'show',
        ]);

        Route::get(
            '/stock-movements/export/csv',
            [
                StockMovementController::class,
                'exportCsv',
            ]
        )->name(
            'stock-movements.export.csv'
        );

        Route::resource(
            'stock-movements',
            StockMovementController::class
        )->only([
            'index',
            'create',
            'store',
        ]);

        Route::get(
            '/stock-opnames/export/csv',
            [
                StockOpnameController::class,
                'exportCsv',
            ]
        )->name(
            'stock-opnames.export.csv'
        );

        Route::resource(
            'stock-opnames',
            StockOpnameController::class
        )->only([
            'index',
            'create',
            'store',
        ]);

        Route::get(
            '/ai-reports/{aiReport}/pdf',
            [
                AiReportPdfController::class,
                'download',
            ]
        )->name(
            'ai-reports.pdf'
        );

        Route::resource(
            'ai-reports',
            AiReportController::class
        )->only([
            'index',
            'create',
            'store',
            'show',
            'destroy',
        ]);
    });

    /*
    |--------------------------------------------------------------------------
    | Manajemen Pengguna Khusus Admin
    |--------------------------------------------------------------------------
    */

    Route::middleware(
        'role:admin'
    )->group(function () {
        Route::get(
            '/users',
            [
                UserController::class,
                'index',
            ]
        )->name('users.index');

        Route::get(
            '/users/create',
            [
                UserController::class,
                'create',
            ]
        )->name('users.create');

        Route::post(
            '/users',
            [
                UserController::class,
                'store',
            ]
        )->name('users.store');

        Route::get(
            '/users/{user}/edit',
            [
                UserController::class,
                'edit',
            ]
        )->name('users.edit');

        Route::put(
            '/users/{user}',
            [
                UserController::class,
                'update',
            ]
        )->name('users.update');

        Route::patch(
            '/users/{user}/toggle-status',
            [
                UserController::class,
                'toggleStatus',
            ]
        )->name(
            'users.toggle-status'
        );

        Route::get(
            '/users/{user}/reset-password',
            [
                UserController::class,
                'showResetPassword',
            ]
        )->name(
            'users.reset-password.form'
        );

        Route::put(
            '/users/{user}/reset-password',
            [
                UserController::class,
                'resetPassword',
            ]
        )->name(
            'users.reset-password'
        );
    });

    Route::get(
        '/admin',
        function () {
            return redirect()->route(
                'dashboard'
            );
        }
    )
        ->middleware('role:admin')
        ->name('admin.index');

    Route::get(
        '/petugas',
        function () {
            return redirect()->route(
                'dashboard'
            );
        }
    )
        ->middleware(
            'role:admin,petugas'
        )
        ->name('petugas.index');

    Route::post(
        '/logout',
        [
            AuthController::class,
            'logout',
        ]
    )->name('logout');
});
