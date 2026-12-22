<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;

class QueueService
{
    public static function getWibNow(): Carbon
    {
        return Carbon::now('UTC')->setTimezone('Asia/Jakarta');
    }

    public static function generatePublicToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
    }

    public static function getNextQueueNumber(): string
    {
        $todayStr = self::getWibNow()->format('Ymd');
        $prefix = $todayStr.'-';

        $lastOrder = Order::query()
            ->where('queue_number', 'like', $prefix.'%')
            ->orderByRaw('LENGTH(queue_number) DESC')
            ->orderByDesc('queue_number')
            ->lockForUpdate()
            ->first();

        if ($lastOrder && $lastOrder->queue_number) {
            try {
                $parts = explode('-', $lastOrder->queue_number);
                $lastSeq = (int) ($parts[1] ?? 0);
                $newSeq = $lastSeq + 1;
            } catch (\Throwable $e) {
                $newSeq = 1;
            }
        } else {
            $newSeq = 1;
        }

        return $prefix.str_pad((string) $newSeq, 3, '0', STR_PAD_LEFT);
    }

    public static function getNextOrderCode(): string
    {
        $todayStr = self::getWibNow()->format('Ymd');
        $randomSuffix = strtoupper(bin2hex(random_bytes(3)));

        $countToday = Order::query()
            ->where('order_code', 'like', 'ORD-'.$todayStr.'-%')
            ->count() + 1;

        return sprintf('ORD-%s-%03d-%s', $todayStr, $countToday, $randomSuffix);
    }
}
