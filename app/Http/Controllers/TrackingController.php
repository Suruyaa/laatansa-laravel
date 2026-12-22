<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\QrService;

class TrackingController extends Controller
{
    public function search()
    {
        \App\Support\Flash::add('info', 'Pelacakan hanya dapat dibuka melalui QR Code atau tautan tracking pesanan.');

        return redirect()->route('main.lacak');
    }

    public function view($token)
    {
        $order = Order::query()->where('public_token', $token)->first();
        if ($order === null) {
            return response()->view('base', [
                'error_title' => 'Pesanan Tidak Ditemukan',
                'error_message' => 'Pesanan tidak ditemukan. QR Code atau tautan yang Anda gunakan mungkin tidak valid. Mohon periksa kembali QR Code pesanan Anda.',
            ], 404);
        }

        QrService::generateQrImage($order->public_token);

        $response = response()->view('tracking.view', ['order' => $order]);
        $response->headers = new \App\Support\PreservingResponseHeaderBag(
            $response->headers->allPreserveCaseWithoutCookies()
        );
        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }

    public function downloadQr($token)
    {
        $order = Order::query()->where('public_token', $token)->firstOrFail();
        QrService::generateQrImage($order->public_token);

        $filename = $order->public_token.'.png';
        $downloadName = "QR-{$order->queue_number}.png";
        $folder = QrService::getFolder();

        return response()->download($folder.'/'.$filename, $downloadName);
    }
}
