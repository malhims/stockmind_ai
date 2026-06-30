<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        $users = User::query()
            ->orderByDesc('status')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('users.index', [
            'title' => 'Manajemen Pengguna',
            'users' => $users,

            'totalUsers' =>
            $users->count(),

            'totalAdmins' =>
            $users
                ->where('role', 'admin')
                ->count(),

            'totalPetugas' =>
            $users
                ->where('role', 'petugas')
                ->count(),

            'totalActiveUsers' =>
            $users
                ->where('status', true)
                ->count(),
        ]);
    }

    public function create()
    {
        return view('users.create', [
            'title' => 'Tambah Pengguna',
            'roles' => User::ROLES,
        ]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate(
            [
                'name' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'email' => [
                    'required',
                    'email',
                    'max:150',
                    Rule::unique('users', 'email'),
                ],

                'role' => [
                    'required',
                    Rule::in(
                        array_keys(User::ROLES)
                    ),
                ],

                'status' => [
                    'required',
                    'boolean',
                ],

                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'confirmed',
                ],
            ],
            [
                'name.required' =>
                'Nama pengguna wajib diisi.',

                'email.required' =>
                'Email wajib diisi.',

                'email.email' =>
                'Format email tidak valid.',

                'email.unique' =>
                'Email sudah digunakan pengguna lain.',

                'role.required' =>
                'Role pengguna wajib dipilih.',

                'role.in' =>
                'Role pengguna tidak valid.',

                'password.required' =>
                'Password wajib diisi.',

                'password.min' =>
                'Password minimal 8 karakter.',

                'password.confirmed' =>
                'Konfirmasi password tidak sesuai.',
            ]
        );

        User::create([
            'name' =>
            $validatedData['name'],

            'email' =>
            strtolower(
                $validatedData['email']
            ),

            'role' =>
            $validatedData['role'],

            'status' =>
            (bool) $validatedData['status'],

            /*
             * Password otomatis di-hash melalui
             * cast password pada model User.
             */
            'password' =>
            $validatedData['password'],
        ]);

        return redirect()
            ->route('users.index')
            ->with(
                'success',
                'Pengguna berhasil ditambahkan.'
            );
    }

    public function edit(User $user)
    {
        return view('users.edit', [
            'title' => 'Edit Pengguna',
            'managedUser' => $user,
            'roles' => User::ROLES,
        ]);
    }

    public function update(
        Request $request,
        User $user
    ) {
        $currentUser = $this->authenticatedUser();

        $validatedData = $request->validate(
            [
                'name' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'email' => [
                    'required',
                    'email',
                    'max:150',

                    Rule::unique(
                        'users',
                        'email'
                    )->ignore($user->id),
                ],

                'role' => [
                    'required',
                    Rule::in(
                        array_keys(User::ROLES)
                    ),
                ],

                'status' => [
                    'required',
                    'boolean',
                ],
            ],
            [
                'name.required' =>
                'Nama pengguna wajib diisi.',

                'email.required' =>
                'Email wajib diisi.',

                'email.email' =>
                'Format email tidak valid.',

                'email.unique' =>
                'Email sudah digunakan pengguna lain.',

                'role.required' =>
                'Role pengguna wajib dipilih.',

                'role.in' =>
                'Role pengguna tidak valid.',
            ]
        );

        /*
         * Administrator tidak boleh mengubah role
         * atau menonaktifkan akun sendiri.
         */
        if ($user->is($currentUser)) {
            $validatedData['role'] =
                $user->role;

            $validatedData['status'] =
                true;
        }

        $newRole =
            $validatedData['role'];

        $newStatus =
            (bool) $validatedData['status'];

        $this->ensureActiveAdminRemains(
            user: $user,
            newRole: $newRole,
            newStatus: $newStatus
        );

        $user->update([
            'name' =>
            $validatedData['name'],

            'email' =>
            strtolower(
                $validatedData['email']
            ),

            'role' =>
            $newRole,

            'status' =>
            $newStatus,
        ]);

        return redirect()
            ->route('users.index')
            ->with(
                'success',
                'Data pengguna berhasil diperbarui.'
            );
    }

    public function toggleStatus(User $user)
    {
        $currentUser = $this->authenticatedUser();

        if ($user->is($currentUser)) {
            return back()->with(
                'error',
                'Anda tidak dapat menonaktifkan akun sendiri.'
            );
        }

        $newStatus = !$user->status;

        $this->ensureActiveAdminRemains(
            user: $user,
            newRole: $user->role,
            newStatus: $newStatus
        );

        $user->update([
            'status' => $newStatus,
        ]);

        $message = $newStatus
            ? 'Pengguna berhasil diaktifkan.'
            : 'Pengguna berhasil dinonaktifkan.';

        return back()->with(
            'success',
            $message
        );
    }

    public function showResetPassword(
        User $user
    ) {
        return view(
            'users.reset-password',
            [
                'title' => 'Reset Password',
                'managedUser' => $user,
            ]
        );
    }

    public function resetPassword(
        Request $request,
        User $user
    ) {
        $validatedData = $request->validate(
            [
                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'confirmed',
                ],
            ],
            [
                'password.required' =>
                'Password baru wajib diisi.',

                'password.min' =>
                'Password minimal 8 karakter.',

                'password.confirmed' =>
                'Konfirmasi password tidak sesuai.',
            ]
        );

        $user->update([
            'password' =>
            $validatedData['password'],
        ]);

        return redirect()
            ->route('users.index')
            ->with(
                'success',
                "Password pengguna {$user->name} berhasil direset."
            );
    }

    private function ensureActiveAdminRemains(
        User $user,
        string $newRole,
        bool $newStatus
    ): void {
        $isRemovingActiveAdmin =
            $user->role === 'admin'
            && $user->status
            && (
                $newRole !== 'admin'
                || !$newStatus
            );

        if (!$isRemovingActiveAdmin) {
            return;
        }

        $activeAdminCount = User::query()
            ->where('role', 'admin')
            ->where('status', true)
            ->count();

        if ($activeAdminCount <= 1) {
            throw ValidationException::withMessages([
                'role' =>
                'Sistem harus memiliki minimal satu Administrator aktif.',
            ]);
        }
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User,
            401,
            'Silakan login terlebih dahulu.'
        );

        return $user;
    }
}
