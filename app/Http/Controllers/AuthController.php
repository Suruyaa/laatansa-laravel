<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        if (Auth::check()) {
            if (Auth::user()->role === 'custom') {
                return redirect()->route('custom.dashboard');
            }

            return redirect()->route('main.dashboard');
        }

        if ($request->isMethod('POST')) {
            $username = trim((string) ($request->input('username') ?? ''));
            $password = (string) ($request->input('password') ?? '');

            $user = User::query()->where('username', $username)->first();

            if ($user && $user->checkPassword($password)) {
                if ($user->is_deleted) {
                    \App\Support\Flash::add('danger', 'Akun Anda telah dihapus oleh administrator. Silakan hubungi admin.');

                    return view('auth.login');
                }

                if (! $user->is_active) {
                    \App\Support\Flash::add('danger', 'Akun Anda telah dinonaktifkan oleh administrator. Silakan hubungi admin.');

                    return view('auth.login');
                }

                Auth::login($user);
                $request->session()->regenerate();

                \App\Support\Flash::add('success', "Selamat datang kembali, {$user->name}!");

                $nextPage = $request->query('next');
                if (! $nextPage && $user->role === 'custom') {
                    $nextPage = route('custom.dashboard');
                }

                return redirect($nextPage ?: route('main.dashboard'));
            }

            \App\Support\Flash::add('danger', 'Username atau password salah. Silakan coba lagi.');
        }

        return view('auth.login');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        \App\Support\Flash::add('info', 'Anda telah berhasil logout.');

        return redirect()->route('auth.login');
    }
}
