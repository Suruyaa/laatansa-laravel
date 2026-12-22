<?php

namespace App\Http\Controllers;

use App\Services\QrService;

class QrFileController extends Controller
{
    public function show(string $filename)
    {
        $safeName = basename($filename);
        if (! preg_match('/^[A-Za-z0-9_-]+\.png$/', $safeName)) {
            abort(404);
        }

        $candidates = [
            QrService::getFolder().'/'.$safeName,
            public_path('static/qrcodes/'.$safeName),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return response()->file($path, [
                    'Content-Type' => 'image/png',
                ]);
            }
        }

        abort(404);
    }
}
