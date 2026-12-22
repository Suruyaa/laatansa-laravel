<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\QCInspection;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QcController extends Controller
{
    public function dashboard()
    {
        $pendingOrders = Order::query()
            ->whereIn('status', [Order::STATUS_MENUNGGU_QC, Order::STATUS_SEDANG_DIPERIKSA_QC])
            ->orderBy('updated_at')
            ->get();

        $user = Auth::user();
        $todayInspections = $user->role === 'qc'
            ? QCInspection::query()->where('inspected_by', $user->id)->count()
            : QCInspection::query()->count();

        return view('qc.dashboard', [
            'orders' => $pendingOrders,
            'today_inspections' => $todayInspections,
        ]);
    }

    public function startInspect($orderId)
    {
        $order = Order::query()->findOrFail($orderId);
        $user = Auth::user();

        try {
            OrderService::transitionOrderStatus(
                $order,
                Order::STATUS_SEDANG_DIPERIKSA_QC,
                $user->id,
                "Pemeriksaan mutu fisik dimulai oleh {$user->name}."
            );
            \App\Support\Flash::add('info', "Mulai memeriksa pesanan #{$order->queue_number}.");
        } catch (\Throwable $e) {
            \App\Support\Flash::add('danger', "Gagal memperbarui status pemeriksaan: {$e->getMessage()}");
        }

        return redirect()->route('qc.dashboard');
    }

    public function submitInspection(Request $request, $orderId)
    {
        $order = Order::query()->findOrFail($orderId);
        $result = trim((string) ($request->input('result') ?? ''));
        $notes = trim((string) ($request->input('notes') ?? ''));

        if (! in_array($result, [QCInspection::RESULT_PASS, QCInspection::RESULT_REVISE], true)) {
            \App\Support\Flash::add('danger', "Hasil pemeriksaan tidak valid. Pilih 'Lolos QC' atau 'Perlu Perbaikan'.");

            return redirect()->route('qc.dashboard');
        }

        if ($result === QCInspection::RESULT_REVISE && $notes === '') {
            \App\Support\Flash::add(
                'warning',
                "Jika memilih 'Perlu Perbaikan', catatan kekurangan wajib diisi agar operator mengetahui bagian yang harus diperbaiki."
            );

            return redirect()->route('qc.dashboard');
        }

        try {
            OrderService::submitQcInspection(
                $order,
                Auth::id(),
                $result,
                $notes
            );
            if ($result === QCInspection::RESULT_PASS) {
                \App\Support\Flash::add('success', "Pesanan #{$order->queue_number} LOLOS QC! Status pesanan kini telah SELESAI.");
            } else {
                \App\Support\Flash::add(
                    'warning',
                    "Pesanan #{$order->queue_number} dinyatakan PERLU PERBAIKAN dan telah dikembalikan ke antrean operator {$order->product_type_label}."
                );
            }
        } catch (\Throwable $e) {
            \App\Support\Flash::add('danger', "Terjadi kesalahan saat menyimpan pemeriksaan QC: {$e->getMessage()}");
        }

        return redirect()->route('qc.dashboard');
    }

    public function history()
    {
        $inspections = QCInspection::query()
            ->orderByDesc('inspected_at')
            ->limit(100)
            ->get();

        return view('qc.history', ['inspections' => $inspections]);
    }
}
