<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class OperatorProductRequired
{
    public function handle(Request $request, Closure $next, string $productTypeParamName = 'product_type'): Response
    {
        if (! Auth::check()) {
            return redirect()->route('auth.login');
        }

        $user = Auth::user();

        if ($user->role === 'admin') {
            return $next($request);
        }

        if ($user->role !== 'operator') {
            \App\Support\Flash::add('danger', 'Hanya operator produksi yang dapat mengakses halaman ini.');
            abort(403);
        }

        $targetProduct = $request->route($productTypeParamName);
        if ($targetProduct && $user->product_type !== $targetProduct) {
            \App\Support\Flash::add(
                'danger',
                "Akses ditolak: Anda adalah operator {$user->product_type_label}, tidak diizinkan membuka antrean {$targetProduct}."
            );
            abort(403);
        }

        return $next($request);
    }
}
