<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\HistoryService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OperatorsController extends Controller
{
    public function queue($productType)
    {
        if (! in_array($productType, Order::PREDEFINED_PRODUCTS, true)) {
            abort(404);
        }

        $activeOrders = Order::query()
            ->where('product_type', $productType)
            ->whereIn('status', [
                Order::STATUS_MENUNGGU_PRODUKSI,
                Order::STATUS_PERLU_PERBAIKAN,
                Order::STATUS_SEDANG_DIPRODUKSI,
            ])
            ->orderBy('created_at')
            ->get();

        $recentDone = Order::query()
            ->where('product_type', $productType)
            ->whereIn('status', [
                Order::STATUS_MENUNGGU_QC,
                Order::STATUS_SEDANG_DIPERIKSA_QC,
                Order::STATUS_SELESAI,
            ])
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get();

        $productTitle = Order::PRODUCT_CHOICES[$productType] ?? $productType;

        return view('operators.dashboard', [
            'product_type' => $productType,
            'product_title' => $productTitle,
            'active_orders' => $activeOrders,
            'recent_done' => $recentDone,
        ]);
    }

    public function history(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'operator') {
            \App\Support\Flash::add('danger', 'Halaman riwayat ini khusus untuk operator produksi.');
            abort(403);
        }

        $orderCode = trim((string) ($request->input('order_code') ?? ''));
        if ($orderCode === '') {
            $orderCode = trim((string) ($request->input('q') ?? ''));
        }

        $periodCtx = HistoryService::resolvePeriod(
            trim((string) ($request->input('period') ?? '')),
            trim((string) ($request->input('date') ?? ''))
        );

        $baseQuery = Order::query()->where('product_type', $user->product_type);
        $stats = HistoryService::summarizeOrders($baseQuery, $periodCtx['start_utc'], $periodCtx['end_utc']);

        $query = Order::query()->where('product_type', $user->product_type);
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

        $productTitle = Order::PRODUCT_CHOICES[$user->product_type] ?? $user->product_type;

        return view('operators.history', array_merge($periodCtx, [
            'orders' => $orders,
            'pagination' => $pagination,
            'order_code' => $orderCode,
            'stats' => $stats,
            'history_endpoint' => 'operators.history',
            'product_title' => $productTitle,
            'product_type' => $user->product_type,
        ]));
    }

    public function startProduction($orderId)
    {
        $order = Order::query()->findOrFail($orderId);
        $user = Auth::user();

        if ($order->is_custom_product) {
            \App\Support\Flash::add('danger', 'Pesanan kategori Custom hanya dapat diproses oleh Karyawan Custom.');
            abort(403);
        }

        if ($user->role !== 'admin') {
            if ($user->role !== 'operator' || $user->product_type !== $order->product_type) {
                \App\Support\Flash::add('danger', 'Akses ditolak: Anda tidak memiliki wewenang untuk memproduksi pesanan divisi ini.');
                abort(403);
            }
        }

        try {
            OrderService::transitionOrderStatus(
                $order,
                Order::STATUS_SEDANG_DIPRODUKSI,
                $user->id,
                "Produksi dimulai oleh {$user->name} ({$user->role_label}). Spesifikasi terkunci."
            );
            \App\Support\Flash::add('success', "Produksi pesanan #{$order->queue_number} berhasil dimulai!");
        } catch (\Throwable $e) {
            \App\Support\Flash::add('danger', "Gagal memulai produksi: {$e->getMessage()}");
        }

        return redirect()->route('operators.queue', ['productType' => $order->product_type]);
    }

    public function finishProduction($orderId)
    {
        $order = Order::query()->findOrFail($orderId);
        $user = Auth::user();

        if ($order->is_custom_product) {
            \App\Support\Flash::add('danger', 'Pesanan kategori Custom hanya dapat diproses oleh Karyawan Custom.');
            abort(403);
        }

        if ($user->role !== 'admin') {
            if ($user->role !== 'operator' || $user->product_type !== $order->product_type) {
                \App\Support\Flash::add('danger', 'Akses ditolak: Anda tidak memiliki wewenang untuk memperbarui pesanan divisi ini.');
                abort(403);
            }
        }

        try {
            OrderService::transitionOrderStatus(
                $order,
                Order::STATUS_MENUNGGU_QC,
                $user->id,
                "Pekerjaan cetak selesai oleh {$user->name}. Menunggu pemeriksaan Quality Control."
            );
            \App\Support\Flash::add('success', "Pesanan #{$order->queue_number} telah diserahkan ke Quality Control (QC).");
        } catch (\Throwable $e) {
            \App\Support\Flash::add('danger', "Gagal memperbarui status: {$e->getMessage()}");
        }

        return redirect()->route('operators.queue', ['productType' => $order->product_type]);
    }
}
