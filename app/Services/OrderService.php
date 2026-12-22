<?php

namespace App\Services;

use App\Exceptions\PermissionDeniedException;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\QCInspection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public static function createOrder(
        string $customerName,
        ?string $customerPhone = null,
        string $productType = Order::PRODUCT_SPANDUK,
        string $specifications = '',
        int $quantity = 1,
        ?string $notes = null,
        int $userId = 1,
        int $maxRetries = 5,
    ): Order {
        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            try {
                $order = DB::transaction(function () use (
                    $customerName,
                    $customerPhone,
                    $productType,
                    $specifications,
                    $quantity,
                    $notes,
                    $userId,
                ) {
                    $queueNumber = QueueService::getNextQueueNumber();
                    $orderCode = QueueService::getNextOrderCode();
                    $publicToken = QueueService::generatePublicToken();

                    $order = Order::create([
                        'order_code' => $orderCode,
                        'queue_number' => $queueNumber,
                        'public_token' => $publicToken,
                        'customer_name' => trim($customerName),
                        'customer_phone' => $customerPhone ? trim($customerPhone) : null,
                        'product_type' => $productType,
                        'specifications' => trim($specifications),
                        'quantity' => max(1, $quantity),
                        'notes' => $notes ? trim($notes) : null,
                        'status' => Order::STATUS_MENUNGGU_PRODUKSI,
                        'created_by' => $userId,
                    ]);

                    OrderStatusHistory::create([
                        'order_id' => $order->id,
                        'changed_by' => $userId,
                        'old_status' => null,
                        'new_status' => Order::STATUS_MENUNGGU_PRODUKSI,
                        'note' => 'Pesanan berhasil didaftarkan oleh Tim Online.',
                    ]);

                    return $order;
                });

                QrService::generateQrImage($order->public_token);

                return $order->fresh();
            } catch (QueryException $e) {
                if ($attempt === $maxRetries - 1) {
                    throw new \RuntimeException(
                        'Gagal menghasilkan nomor antrean yang unik setelah beberapa percobaan. Silakan coba kembali.',
                        0,
                        $e
                    );
                }
                $sleepMicros = (int) ((0.05 * ($attempt + 1) + random_int(1, 4) / 100) * 1000000);
                usleep($sleepMicros);
            }
        }

        throw new \RuntimeException('Gagal membuat pesanan setelah mencapai batas percobaan maksimal.');
    }

    public static function updateOrderSpecs(
        Order $order,
        string $customerName,
        ?string $customerPhone,
        string $productType,
        string $specifications,
        int $quantity,
        ?string $notes,
        int $userId,
    ): Order {
        if (! $order->is_editable) {
            throw new PermissionDeniedException(
                'Pesanan tidak dapat diedit karena proses produksi telah dimulai atau status sudah berubah.'
            );
        }

        DB::transaction(function () use (
            $order,
            $customerName,
            $customerPhone,
            $productType,
            $specifications,
            $quantity,
            $notes,
            $userId,
        ) {
            $order->customer_name = trim($customerName);
            $order->customer_phone = $customerPhone ? trim($customerPhone) : null;
            $order->product_type = $productType;
            $order->specifications = trim($specifications);
            $order->quantity = max(1, $quantity);
            $order->notes = $notes ? trim($notes) : null;
            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'changed_by' => $userId,
                'old_status' => $order->status,
                'new_status' => $order->status,
                'note' => 'Spesifikasi pesanan diperbarui sebelum produksi dimulai.',
            ]);
        });

        return $order->fresh();
    }

    public static function transitionOrderStatus(
        Order $order,
        string $newStatus,
        int $userId,
        ?string $note = null,
    ): Order {
        $oldStatus = $order->status;

        if (! in_array($newStatus, Order::ALL_STATUSES, true)) {
            throw new \InvalidArgumentException("Status '{$newStatus}' tidak valid dalam sistem.");
        }

        if ($newStatus === Order::STATUS_SEDANG_DIPRODUKSI) {
            if (! in_array($oldStatus, [Order::STATUS_MENUNGGU_PRODUKSI, Order::STATUS_PERLU_PERBAIKAN], true)) {
                throw new \InvalidArgumentException("Tidak dapat memulai produksi dari status '{$oldStatus}'.");
            }
            if ($order->production_started_at === null) {
                $order->production_started_at = now();
            }
        } elseif ($newStatus === Order::STATUS_MENUNGGU_QC) {
            if ($oldStatus !== Order::STATUS_SEDANG_DIPRODUKSI) {
                throw new \InvalidArgumentException("Pesanan harus berstatus 'Sedang Diproduksi' sebelum diajukan ke QC.");
            }
        } elseif ($newStatus === Order::STATUS_SEDANG_DIPERIKSA_QC) {
            if ($oldStatus !== Order::STATUS_MENUNGGU_QC) {
                throw new \InvalidArgumentException("Hanya pesanan berstatus 'Menunggu QC' yang dapat mulai diperiksa.");
            }
        } elseif ($newStatus === Order::STATUS_SELESAI) {
            if ($oldStatus !== Order::STATUS_SEDANG_DIPERIKSA_QC) {
                throw new \InvalidArgumentException('Pesanan tidak dapat diselesaikan secara langsung tanpa pemeriksaan QC.');
            }
        } elseif ($newStatus === Order::STATUS_PERLU_PERBAIKAN) {
            if ($oldStatus !== Order::STATUS_SEDANG_DIPERIKSA_QC) {
                throw new \InvalidArgumentException("Status 'Perlu Perbaikan' hanya dapat ditetapkan dari proses pemeriksaan QC.");
            }
        }

        DB::transaction(function () use ($order, $newStatus, $oldStatus, $userId, $note) {
            $order->status = $newStatus;
            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'changed_by' => $userId,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'note' => $note ?: "Status diperbarui menjadi {$newStatus}.",
            ]);
        });

        return $order->fresh();
    }

    public static function submitQcInspection(
        Order $order,
        int $inspectorId,
        string $result,
        ?string $notes = null,
    ): QCInspection {
        if (! in_array($result, [QCInspection::RESULT_PASS, QCInspection::RESULT_REVISE], true)) {
            throw new \InvalidArgumentException("Hasil pemeriksaan QC harus 'Lolos QC' atau 'Perlu Perbaikan'.");
        }

        if (! in_array($order->status, [Order::STATUS_MENUNGGU_QC, Order::STATUS_SEDANG_DIPERIKSA_QC], true)) {
            throw new \InvalidArgumentException("Pesanan berstatus '{$order->status}' tidak dapat diperiksa QC.");
        }

        return DB::transaction(function () use ($order, $inspectorId, $result, $notes) {
            $order->status = Order::STATUS_SEDANG_DIPERIKSA_QC;
            $order->save();

            $inspection = QCInspection::create([
                'order_id' => $order->id,
                'inspected_by' => $inspectorId,
                'result' => $result,
                'notes' => $notes ? trim($notes) : null,
            ]);

            $oldStatus = $order->status;
            if ($result === QCInspection::RESULT_PASS) {
                $newStatus = Order::STATUS_SELESAI;
                $logNote = trim('Pemeriksaan QC: LOLOS QC. '.($notes ?? ''));
            } else {
                $newStatus = Order::STATUS_PERLU_PERBAIKAN;
                $logNote = 'Pemeriksaan QC: PERLU PERBAIKAN. Catatan: '.($notes ?: '-');
            }

            $order->status = $newStatus;
            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'changed_by' => $inspectorId,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'note' => $logNote,
            ]);

            return $inspection->fresh();
        });
    }
}
