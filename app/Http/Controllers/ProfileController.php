<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile.index', [
            'title' => 'Profil Saya',
            'user' => $this->authenticatedUser($request),
        ]);
    }

    public function update(
        Request $request
    ) {
        $user = $this->authenticatedUser(
            $request
        );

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
            ],
            [
                'name.required' =>
                'Nama pengguna wajib diisi.',

                'name.max' =>
                'Nama pengguna maksimal 100 karakter.',

                'email.required' =>
                'Email wajib diisi.',

                'email.email' =>
                'Format email tidak valid.',

                'email.max' =>
                'Email maksimal 150 karakter.',

                'email.unique' =>
                'Email sudah digunakan oleh pengguna lain.',
            ]
        );

        $user->update([
            'name' => trim(
                $validatedData['name']
            ),

            'email' => strtolower(
                trim(
                    $validatedData['email']
                )
            ),
        ]);

        return redirect()
            ->route('profile.show')
            ->with(
                'success',
                'Informasi profil berhasil diperbarui.'
            );
    }

    public function updatePassword(
        Request $request
    ) {
        $user = $this->authenticatedUser(
            $request
        );

        $validatedData = $request->validate(
            [
                'current_password' => [
                    'required',
                    'string',
                ],

                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'confirmed',
                ],
            ],
            [
                'current_password.required' =>
                'Password saat ini wajib diisi.',

                'password.required' =>
                'Password baru wajib diisi.',

                'password.min' =>
                'Password baru minimal 8 karakter.',

                'password.confirmed' =>
                'Konfirmasi password baru tidak sesuai.',
            ]
        );

        if (
            !Hash::check(
                $validatedData['current_password'],
                $user->password
            )
        ) {
            throw ValidationException::withMessages([
                'current_password' =>
                'Password saat ini tidak sesuai.',
            ]);
        }

        if (
            Hash::check(
                $validatedData['password'],
                $user->password
            )
        ) {
            throw ValidationException::withMessages([
                'password' =>
                'Password baru tidak boleh sama dengan password saat ini.',
            ]);
        }

        /*
         * Model User menggunakan cast "hashed",
         * sehingga password otomatis di-hash.
         */
        $user->update([
            'password' =>
            $validatedData['password'],
        ]);

        /*
         * Memperbarui ID session setelah
         * perubahan data keamanan.
         */
        $request
            ->session()
            ->regenerate();

        return redirect()
            ->route('profile.show')
            ->with(
                'success',
                'Password berhasil diperbarui.'
            );
    }

    private function authenticatedUser(
        Request $request
    ): User {
        $user = $request->user();

        abort_unless(
            $user instanceof User,
            401,
            'Silakan login terlebih dahulu.'
        );

        return $user;
    }
}
