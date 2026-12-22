<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;
use DateTimeImmutable;
use DateTimeZone;

class HistoryService
{
    public const PERIOD_DAILY = 'harian';
    public const PERIOD_WEEKLY = 'mingguan';
    public const PERIOD_MONTHLY = 'bulanan';

    public const VALID_PERIODS = [
        self::PERIOD_DAILY,
        self::PERIOD_WEEKLY,
        self::PERIOD_MONTHLY,
    ];

    public const DAY_NAMES = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public const MONTH_NAMES = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public static function getWibToday(): Carbon
    {
        return Carbon::now('UTC')->setTimezone('Asia/Jakarta')->startOfDay();
    }

    public static function parseAnchorDate(?string $dateStr): Carbon
    {
        if ($dateStr !== null && trim($dateStr) !== '') {
            $value = trim($dateStr);
            foreach (['Y-m-d', 'Y-m'] as $fmt) {
                $dt = DateTimeImmutable::createFromFormat('!'.$fmt, $value, new DateTimeZone('Asia/Jakarta'));
                $errors = DateTimeImmutable::getLastErrors();
                if ($dt !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                    return Carbon::instance($dt)->startOfDay();
                }
            }
        }

        return self::getWibToday();
    }

    public static function resolvePeriod(?string $period, ?string $dateStr): array
    {
        if (! in_array($period, self::VALID_PERIODS, true)) {
            $period = self::PERIOD_DAILY;
        }

        $anchor = self::parseAnchorDate($dateStr);

        if ($period === self::PERIOD_DAILY) {
            $startWib = $anchor->copy()->startOfDay();
            $endWib = $anchor->copy()->endOfDay();
            $prevDate = $anchor->copy()->subDay()->toDateString();
            $nextDate = $anchor->copy()->addDay()->toDateString();
            $periodLabel = self::DAY_NAMES[$anchor->dayOfWeekIso - 1].', '
                .$anchor->day.' '
                .self::MONTH_NAMES[$anchor->month - 1].' '
                .$anchor->year;
        } elseif ($period === self::PERIOD_WEEKLY) {
            $startDay = $anchor->copy()->startOfWeek(Carbon::MONDAY);
            $endDay = $startDay->copy()->addDays(6);
            $startWib = $startDay->copy()->startOfDay();
            $endWib = $endDay->copy()->endOfDay();
            $prevDate = $startDay->copy()->subDays(7)->toDateString();
            $nextDate = $startDay->copy()->addDays(7)->toDateString();
            $periodLabel = $startDay->day.' '.self::MONTH_NAMES[$startDay->month - 1].' '.$startDay->year
                .' - '.$endDay->day.' '.self::MONTH_NAMES[$endDay->month - 1].' '.$endDay->year;
        } else {
            $firstDay = $anchor->copy()->startOfMonth();
            $lastDay = $anchor->copy()->endOfMonth();
            $startWib = $firstDay->copy()->startOfDay();
            $endWib = $lastDay->copy()->endOfDay();
            $prevFirst = $firstDay->copy()->subDay()->startOfMonth();
            $nextFirst = $lastDay->copy()->addDay()->startOfMonth();
            $prevDate = $prevFirst->toDateString();
            $nextDate = $nextFirst->toDateString();
            $periodLabel = self::MONTH_NAMES[$anchor->month - 1].' '.$anchor->year;
        }

        $startUtc = $startWib->copy()->setTimezone('UTC')->format('Y-m-d H:i:s');
        $endUtc = $endWib->copy()->setTimezone('UTC')->format('Y-m-d H:i:s');

        return [
            'period' => $period,
            'anchor' => $anchor,
            'start_utc' => $startUtc,
            'end_utc' => $endUtc,
            'period_label' => $periodLabel,
            'date_value' => $anchor->toDateString(),
            'month_value' => $anchor->format('Y-m'),
            'date_param' => $anchor->toDateString(),
            'prev_date' => $prevDate,
            'next_date' => $nextDate,
        ];
    }

    public static function summarizeOrders($baseQuery, ?string $startUtc, ?string $endUtc): array
    {
        $periodQuery = $baseQuery;
        if ($startUtc !== null && $endUtc !== null) {
            $periodQuery = (clone $baseQuery)
                ->where('created_at', '>=', $startUtc)
                ->where('created_at', '<=', $endUtc);
        }

        return [
            'total' => (clone $periodQuery)->count(),
            'menunggu_produksi' => (clone $periodQuery)
                ->where('status', Order::STATUS_MENUNGGU_PRODUKSI)->count(),
            'sedang_diproduksi' => (clone $periodQuery)
                ->where('status', Order::STATUS_SEDANG_DIPRODUKSI)->count(),
            'menunggu_qc' => (clone $periodQuery)
                ->whereIn('status', [Order::STATUS_MENUNGGU_QC, Order::STATUS_SEDANG_DIPERIKSA_QC])->count(),
            'perlu_perbaikan' => (clone $periodQuery)
                ->where('status', Order::STATUS_PERLU_PERBAIKAN)->count(),
            'selesai' => (clone $periodQuery)
                ->where('status', Order::STATUS_SELESAI)->count(),
        ];
    }
}
