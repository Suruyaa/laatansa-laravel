<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken as BaseValidateCsrfToken;

class ValidateCsrfToken extends BaseValidateCsrfToken
{
    protected function getTokenFromRequest($request)
    {
        if ($request->filled('csrf_token')) {
            return $request->input('csrf_token');
        }

        return parent::getTokenFromRequest($request);
    }
}
