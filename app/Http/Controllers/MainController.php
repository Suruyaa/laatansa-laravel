<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MainController extends Controller
{
    public static function getWibTodayRange(): array
    {
        $nowWib = Carbon::now('UTC')->setTimezone('Asia/Jakarta');
        $todayWib = $nowWib->copy()->startOfDay();

        $startWib = $todayWib->copy()->startOfDay();
        $endWib = $todayWib->copy()->endOfDay();

        return [
            $startWib->copy()->setTimezone('UTC')->format('Y-m-d H:i:s'),
            $endWib->copy()->setTimezone('UTC')->format('Y-m-d H:i:s'),
            $todayWib,
        ];
    }

    public function index()
    {
        if (Auth::check()) {
            if (Auth::user()->role === 'custom') {
                return redirect()->route('custom.dashboard');
            }

            return redirect()->route('main.dashboard');
        }

        return redirect()->route('auth.login');
    }

    public function lacak()
    {
        return view('index');
    }

    public function dashboard()
    {
        [$startUtc, $endUtc, $todayWib] = self::getWibTodayRange();

        $todayOrders = Order::query()
            ->where('created_at', '>=', $startUtc)
            ->where('created_at', '<=', $endUtc);

        $totalOrders = (clone $todayOrders)->count();
        $menungguProduksi = (clone $todayOrders)
            ->where('status', Order::STATUS_MENUNGGU_PRODUKSI)->count();
        $sedangDiproduksi = (clone $todayOrders)
            ->where('status', Order::STATUS_SEDANG_DIPRODUKSI)->count();
        $menungguQc = (clone $todayOrders)
            ->whereIn('status', [Order::STATUS_MENUNGGU_QC, Order::STATUS_SEDANG_DIPERIKSA_QC])->count();
        $perluPerbaikan = (clone $todayOrders)
            ->where('status', Order::STATUS_PERLU_PERBAIKAN)->count();
        $selesai = (clone $todayOrders)
            ->where('status', Order::STATUS_SELESAI)->count();

        $totalUsers = User::query()->count();
        $recentHistory = OrderStatusHistory::query()
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $dayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
        $dateDisplay = $dayNames[$todayWib->dayOfWeekIso - 1].', '
            .$todayWib->day.' '
            .$monthNames[$todayWib->month - 1].' '
            .$todayWib->year;

        return view('admin.dashboard', [
            'total_orders' => $totalOrders,
            'menunggu_produksi' => $menungguProduksi,
            'sedang_diproduksi' => $sedangDiproduksi,
            'menunggu_qc' => $menungguQc,
            'perlu_perbaikan' => $perluPerbaikan,
            'selesai' => $selesai,
            'total_users' => $totalUsers,
            'recent_history' => $recentHistory,
            'today_date_str' => $dateDisplay,
        ]);
    }
}
