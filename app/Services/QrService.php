<?php

namespace App\Services;

use App\Models\Order;
use Endroid\QrCode\Bacon\MatrixFactory;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Schema;

class QrService
{
    public static function getFolder(): string
    {
        $configured = trim((string) config('laatansa.qrcode_folder', ''));

        return $configured !== '' ? rtrim($configured, '/') : storage_path('app/qrcodes');
    }

    public static function getTrackingUrl(string $publicToken): string
    {
        $baseUrl = (string) config('laatansa.base_url');
        if ($baseUrl === '') {
            throw new \RuntimeException('BASE_URL harus dikonfigurasi sebelum membuat URL tracking.');
        }

        return rtrim($baseUrl, '/').'/tracking/'.$publicToken;
    }

    public static function generateQrImage(string $publicToken, bool $force = false): string
    {
        $trackingUrl = self::getTrackingUrl($publicToken);

        $folder = self::getFolder();
        if (! is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        $filePath = $folder.'/'.$publicToken.'.png';
        $needsGeneration = $force || ! file_exists($filePath);

        if ($needsGeneration) {
            $encoding = new Encoding('UTF-8');
            $foreground = new Color(0, 0, 0);
            $background = new Color(255, 255, 255);

            $probe = new QrCode(
                data: $trackingUrl,
                encoding: $encoding,
                errorCorrectionLevel: ErrorCorrectionLevel::Medium,
                size: 1000,
                margin: 40,
                roundBlockSizeMode: RoundBlockSizeMode::Shrink,
                foregroundColor: $foreground,
                backgroundColor: $background,
            );

            $matrix = (new MatrixFactory())->create($probe);
            $blockCount = $matrix->getBlockCount();

            $qrCode = new QrCode(
                data: $trackingUrl,
                encoding: $encoding,
                errorCorrectionLevel: ErrorCorrectionLevel::Medium,
                size: $blockCount * 10,
                margin: 40,
                roundBlockSizeMode: RoundBlockSizeMode::Shrink,
                foregroundColor: $foreground,
                backgroundColor: $background,
            );

            $result = (new PngWriter())->write($qrCode);
            $result->saveToFile($filePath);
        }

        return $publicToken.'.png';
    }

    public static function syncQrCodesWithBaseUrl(): void
    {
        $folder = self::getFolder();
        if (! is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        $marker = $folder.'/.base_url';
        $currentBaseUrl = rtrim((string) config('laatansa.base_url'), '/');
        if ($currentBaseUrl === '') {
            return;
        }

        $previousBaseUrl = file_exists($marker) ? trim((string) file_get_contents($marker)) : null;
        if ($previousBaseUrl === $currentBaseUrl) {
            return;
        }

        if (! Schema::hasTable('orders')) {
            return;
        }

        $tokens = Order::query()->pluck('public_token')->all();
        foreach ($tokens as $token) {
            self::generateQrImage((string) $token, true);
        }

        file_put_contents($marker, $currentBaseUrl);
    }

    public static function getWhatsappMessage(Order $order): string
    {
        $trackingUrl = self::getTrackingUrl($order->public_token);

        return "Halo Kak! Terima kasih telah memesan di Laatansa Agung Digital Printing.\n\n"
            ."Nomor antrean: {$order->queue_number}\n\n"
            ."Pantau status pesanan Kakak melalui tautan berikut:\n\n"
            ."{$trackingUrl}\n\n"
            .'Terima kasih!';
    }

    public static function formatWhatsappLink(Order $order): string
    {
        if (! $order->customer_phone) {
            return '';
        }

        $rawPhone = preg_replace('/\D+/', '', (string) $order->customer_phone);
        if (! $rawPhone || strlen($rawPhone) < 8) {
            return '';
        }

        if (str_starts_with($rawPhone, '0')) {
            $cleanPhone = '62'.substr($rawPhone, 1);
        } elseif (str_starts_with($rawPhone, '8')) {
            $cleanPhone = '62'.$rawPhone;
        } elseif (str_starts_with($rawPhone, '62')) {
            $cleanPhone = $rawPhone;
        } else {
            $cleanPhone = $rawPhone;
        }

        $message = self::getWhatsappMessage($order);
        $encodedMsg = rawurlencode($message);

        return "https://wa.me/{$cleanPhone}?text={$encodedMsg}";
    }
}
