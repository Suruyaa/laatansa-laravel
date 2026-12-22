<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\QCInspection;
use App\Services\HistoryService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomController extends Controller
{
    private const ACTIVE_STATUSES = [
        Order::STATUS_MENUNGGU_PRODUKSI,
        Order::STATUS_PERLU_PERBAIKAN,
        Order::STATUS_SEDANG_DIPRODUKSI,
        Order::STATUS_MENUNGGU_QC,
        Order::STATUS_SEDANG_DIPERIKSA_QC,
    ];

    private function customOrdersQuery()
    {
        return Order::query()->whereNotIn('product_type', Order::PREDEFINED_PRODUCTS);
    }

    private function getCustomOrderOr404($orderId): Order
    {
        $order = Order::query()->findOrFail($orderId);
        if (! $order->is_custom_product) {
            abort(404);
        }

        return $order;
    }

    public function dashboard()
    {
        [$startUtc, $endUtc, $todayWib] = MainController::getWibTodayRange();

        $baseQuery = $this->customOrdersQuery();
        $todayOrders = $this->customOrdersQuery()
            ->where('created_at', '>=', $startUtc)
            ->where('created_at', '<=', $endUtc);

        $totalOrders = (clone $todayOrders)->count();
        $menungguProduksi = (clone $todayOrders)->where('status', Order::STATUS_MENUNGGU_PRODUKSI)->count();
        $sedangDiproduksi = (clone $todayOrders)->where('status', Order::STATUS_SEDANG_DIPRODUKSI)->count();
        $menungguQc = (clone $todayOrders)
            ->whereIn('status', [Order::STATUS_MENUNGGU_QC, Order::STATUS_SEDANG_DIPERIKSA_QC])->count();
        $perluPerbaikan = (clone $todayOrders)->where('status', Order::STATUS_PERLU_PERBAIKAN)->count();
        $selesai = (clone $todayOrders)->where('status', Order::STATUS_SELESAI)->count();

        $activeOrders = $this->customOrdersQuery()
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->orderBy('created_at')
            ->get();

        $recentDone = $this->customOrdersQuery()
            ->where('status', Order::STATUS_SELESAI)
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get();

        $dayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
        $dateDisplay = $dayNames[$todayWib->dayOfWeekIso - 1].', '
            .$todayWib->day.' '
            .$monthNames[$todayWib->month - 1].' '
            .$todayWib->year;

        return view('custom.dashboard', [
            'total_orders' => $totalOrders,
            'menunggu_produksi' => $menungguProduksi,
            'sedang_diproduksi' => $sedangDiproduksi,
            'menunggu_qc' => $menungguQc,
            'perlu_perbaikan' => $perluPerbaikan,
            'selesai' => $selesai,
            'active_orders' => $activeOrders,
            'recent_done' => $recentDone,
            'today_date_str' => $dateDisplay,
        ]);
    }

    public function history(Request $request)
    {
        $orderCode = trim((string) ($request->input('order_code') ?? ''));

        $periodCtx = HistoryService::resolvePeriod(
            trim((string) ($request->input('period') ?? '')),
            trim((string) ($request->input('date') ?? ''))
        );

        $baseQuery = $this->customOrdersQuery();
        $stats = HistoryService::summarizeOrders($baseQuery, $periodCtx['start_utc'], $periodCtx['end_utc']);

        $query = $this->customOrdersQuery();
        if ($orderCode !== '') {
            $like = '%'.$orderCode.'%';
            $query->where(function ($q) use ($like) {
                $q->where('queue_number', 'like', $like)
                    ->orWhere('order_code', 'like', $like)
                    ->orWhere('customer_name', 'like', $like);
            });
        }

        $query->where('created_at', '>=', $periodCtx['start_utc'])
            ->where('created_at', '<=', $periodCtx['end_utc']);

        $pagination = $query->orderByDesc('created_at')->paginate(15);
        $orders = $pagination->items();

        return view('custom.history', array_merge($periodCtx, [
            'orders' => $orders,
            'pagination' => $pagination,
            'order_code' => $orderCode,
            'stats' => $stats,
            'history_endpoint' => 'custom.history',
        ]));
    }

    public function queue()
    {
        $baseQuery = $this->customOrdersQuery();
        $stats = HistoryService::summarizeOrders($baseQuery, null, null);

        $activeOrders = $this->customOrdersQuery()
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->orderBy('created_at')
            ->get();

        $recentDone = $this->customOrdersQuery()
            ->where('status', Order::STATUS_SELESAI)
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get();

        return view('custom.queue', [
            'stats' => $stats,
            'active_orders' => $activeOrders,
            'recent_done' => $recentDone,
        ]);
    }

    public function startProduction($orderId)
    {
        $order = $this->getCustomOrderOr404($orderId);
        $user = Auth::user();

        try {
            OrderService::transitionOrderStatus(
                $order,
                Order::STATUS_SEDANG_DIPRODUKSI,
                $user->id,
                "Pengerjaan Custom dimulai oleh {$user->name} ({$user->role_label}). Spesifikasi terkunci."
            );
            \App\Support\Flash::add('success', "Pengerjaan pesanan Custom #{$order->queue_number} berhasil dimulai!");
        } catch (\Throwable $e) {
            \App\Support\Flash::add('danger', "Gagal memulai pengerjaan: {$e->getMessage()}");
        }

        return redirect()->route('custom.dashboard');
    }

    public function finishProduction(Request $request, $orderId)
    {
        $order = $this->getCustomOrderOr404($orderId);
        $user = Auth::user();
        $workNote = trim((string) ($request->input('work_note') ?? ''));

        $note = "Pengerjaan Custom selesai oleh {$user->name}.";
        if ($workNote !== '') {
            $note .= " Catatan pengerjaan: {$workNote}";
        }

        try {
            OrderService::transitionOrderStatus(
                $order,
                Order::STATUS_MENUNGGU_QC,
                $user->id,
                $note
            );
            \App\Support\Flash::add('success', "Pesanan #{$order->queue_number} selesai dikerjakan dan siap diperiksa.");
        } catch (\Throwable $e) {
            \App\Support\Flash::add('danger', "Gagal memperbarui status: {$e->getMessage()}");
        }

        return redirect()->route('custom.dashboard');
    }

    public function completeOrder(Request $request, $orderId)
    {
        $order = $this->getCustomOrderOr404($orderId);

        if (! in_array($order->status, [Order::STATUS_MENUNGGU_QC, Order::STATUS_SEDANG_DIPERIKSA_QC], true)) {
            \App\Support\Flash::add('warning', 'Pesanan belum berada pada tahap pemeriksaan akhir.');

            return redirect()->route('custom.dashboard');
        }

        $workNote = trim((string) ($request->input('work_note') ?? ''));
        $note = $workNote !== '' ? $workNote : 'Dinyatakan selesai oleh Karyawan Custom.';

        try {
            OrderService::submitQcInspection(
                $order,
                Auth::id(),
                QCInspection::RESULT_PASS,
                $note
            );
            \App\Support\Flash::add('success', "Pesanan #{$order->queue_number} dinyatakan SELESAI.");
        } catch (\Throwable $e) {
            \App\Support\Flash::add('danger', "Gagal menyelesaikan pesanan: {$e->getMessage()}");
        }

        return redirect()->route('custom.dashboard');
    }
}
