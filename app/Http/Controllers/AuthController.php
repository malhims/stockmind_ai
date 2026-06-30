<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', [
            'title' => 'Login',
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(
            [
                'email' => [
                    'required',
                    'email',
                ],

                'password' => [
                    'required',
                    'string',
                ],
            ],
            [
                'email.required' =>
                'Email wajib diisi.',

                'email.email' =>
                'Format email tidak valid.',

                'password.required' =>
                'Password wajib diisi.',
            ]
        );

        $user = User::query()
            ->where(
                'email',
                $credentials['email']
            )
            ->first();

        if ($user && !$user->status) {
            return back()
                ->withInput(
                    $request->only('email')
                )
                ->with(
                    'error',
                    'Akun Anda sedang nonaktif. Hubungi Administrator.'
                );
        }

        $loginSuccess = Auth::attempt(
            [
                'email' =>
                $credentials['email'],

                'password' =>
                $credentials['password'],

                'status' =>
                true,
            ],
            $request->boolean('remember')
        );

        if (!$loginSuccess) {
            return back()
                ->withInput(
                    $request->only('email')
                )
                ->withErrors([
                    'email' =>
                    'Email atau password tidak sesuai.',
                ]);
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(
                route('dashboard')
            )
            ->with(
                'success',
                'Login berhasil.'
            );
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with(
                'success',
                'Anda berhasil logout.'
            );
    }
}
