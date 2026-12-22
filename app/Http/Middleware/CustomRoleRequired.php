<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CustomRoleRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('auth.login');
        }

        if (Auth::user()->role !== 'custom') {
            \App\Support\Flash::add('danger', 'Halaman ini khusus untuk Karyawan Custom.');
            abort(403);
        }

        return $next($request);
    }
}
