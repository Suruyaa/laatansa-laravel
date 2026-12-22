<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleRequired
{
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('auth.login');
        }

        $user = Auth::user();

        if ($user->role === 'admin') {
            return $next($request);
        }

        if (! in_array($user->role, $allowedRoles, true)) {
            \App\Support\Flash::add('danger', 'Anda tidak memiliki izin (hak akses) untuk membuka halaman ini.');
            abort(403);
        }

        return $next($request);
    }
}
