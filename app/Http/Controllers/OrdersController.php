<?php

namespace App\Http\Controllers;

use App\Exceptions\PermissionDeniedException;
use App\Models\Order;
use App\Services\HistoryService;
use App\Services\OrderService;
use App\Services\QrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrdersController extends Controller
{
    private function field(Request $request, string $key, string $default = ''): string
    {
        $value = $request->input($key, $default);

        return trim($value === null ? '' : (string) $value);
    }

    private function parseQuantity(Request $request): int
    {
        $raw = $this->field($request, 'quantity', '1');
        if (preg_match('/^[+-]?\d+$/', $raw)) {
            $quantity = (int) $raw;
            if ($quantity < 1) {
                $quantity = 1;
            }

            return $quantity;
        }

        return 1;
    }

    public function index(Request $request)
    {
        $searchQuery = $this->field($request, 'order_code');
        if ($searchQuery === '') {
            $searchQuery = $this->field($request, 'q');
        }

        $params = [];
        if ($searchQuery !== '') {
            $params['order_code'] = $searchQuery;
        }

        return redirect()->route('orders.history', $params);
    }

    public function history(Request $request)
    {
        $orderCode = $this->field($request, 'order_code');
        if ($orderCode === '') {
            $orderCode = $this->field($request, 'q');
        }

        $periodCtx = HistoryService::resolvePeriod(
            $this->field($request, 'period'),
            $this->field($request, 'date')
        );

        $stats = HistoryService::summarizeOrders(
            Order::query(),
            $periodCtx['start_utc'],
            $periodCtx['end_utc']
        );

        $query = Order::query();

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

        return view('orders.history', array_merge($periodCtx, [
            'orders' => $orders,
            'pagination' => $pagination,
            'order_code' => $orderCode,
            'stats' => $stats,
            'history_endpoint' => 'orders.history',
        ]));
    }

    public function create(Request $request)
    {
        if ($request->isMethod('POST')) {
            $customerName = $this->field($request, 'customer_name');
            $customerPhone = $this->field($request, 'customer_phone');
            $productType = $this->field($request, 'product_type');
            $customProductType = $this->field($request, 'custom_product_type');
            $specifications = $this->field($request, 'specifications');
            $notes = $this->field($request, 'notes');
            $quantity = $this->parseQuantity($request);

            if ($customerName === '') {
                \App\Support\Flash::add('danger', 'Nama pelanggan wajib diisi.');

                return view('orders.create', ['product_choices' => Order::PRODUCT_CHOICES]);
            }

            if ($productType === Order::PRODUCT_CUSTOM_SENTINEL) {
                $productType = $customProductType;
                if ($productType === '') {
                    \App\Support\Flash::add('danger', "Nama Produk Custom wajib diisi karena Anda memilih 'Custom'.");

                    return view('orders.create', ['product_choices' => Order::PRODUCT_CHOICES]);
                }
                if (mb_strlen($productType) > 100) {
                    \App\Support\Flash::add('danger', 'Nama produk terlalu panjang (maksimal 100 karakter).');

                    return view('orders.create', ['product_choices' => Order::PRODUCT_CHOICES]);
                }
            } elseif (! in_array($productType, Order::PREDEFINED_PRODUCTS, true)) {
                \App\Support\Flash::add('danger', 'Pilih jenis produk yang valid.');

                return view('orders.create', ['product_choices' => Order::PRODUCT_CHOICES]);
            }

            if ($specifications === '') {
                \App\Support\Flash::add('danger', 'Spesifikasi pesanan (ukuran, bahan, finishing) wajib diisi.');

                return view('orders.create', ['product_choices' => Order::PRODUCT_CHOICES]);
            }

            try {
                $order = OrderService::createOrder(
                    customerName: $customerName,
                    customerPhone: $customerPhone,
                    productType: $productType,
                    specifications: $specifications,
                    quantity: $quantity,
                    notes: $notes,
                    userId: Auth::id(),
                );
                \App\Support\Flash::add('success', "Pesanan berhasil dibuat! Nomor Antrean: {$order->queue_number}");

                return redirect()->route('orders.qr', ['orderId' => $order->id]);
            } catch (\Throwable $e) {
                \App\Support\Flash::add('danger', "Terjadi kesalahan saat membuat pesanan: {$e->getMessage()}");
            }
        }

        return view('orders.create', ['product_choices' => Order::PRODUCT_CHOICES]);
    }

    public function detail($orderId)
    {
        $order = Order::query()->findOrFail($orderId);
        $whatsappLink = QrService::formatWhatsappLink($order);

        return view('orders.detail', [
            'order' => $order,
            'whatsapp_link' => $whatsappLink,
        ]);
    }

    public function edit(Request $request, $orderId)
    {
        $order = Order::query()->findOrFail($orderId);

        if (! $order->is_editable) {
            \App\Support\Flash::add(
                'danger',
                "Spesifikasi pesanan #{$order->queue_number} tidak dapat diedit karena produksi telah dimulai atau statusnya '{$order->status}'."
            );

            return redirect()->route('orders.detail', ['orderId' => $order->id]);
        }

        if ($request->isMethod('POST')) {
            $customerName = $this->field($request, 'customer_name');
            $customerPhone = $this->field($request, 'customer_phone');
            $productType = $this->field($request, 'product_type');
            $customProductType = $this->field($request, 'custom_product_type');
            $specifications = $this->field($request, 'specifications');
            $notes = $this->field($request, 'notes');
            $quantity = $this->parseQuantity($request);

            if ($customerName === '' || $specifications === '') {
                \App\Support\Flash::add('danger', 'Nama pelanggan dan spesifikasi tidak boleh kosong.');

                return view('orders.edit', [
                    'order' => $order,
                    'product_choices' => Order::PRODUCT_CHOICES,
                ]);
            }

            if ($productType === Order::PRODUCT_CUSTOM_SENTINEL) {
                $productType = $customProductType;
                if ($productType === '') {
                    \App\Support\Flash::add('danger', "Nama Produk Custom wajib diisi karena Anda memilih 'Custom'.");

                    return view('orders.edit', [
                        'order' => $order,
                        'product_choices' => Order::PRODUCT_CHOICES,
                    ]);
                }
                if (mb_strlen($productType) > 100) {
                    \App\Support\Flash::add('danger', 'Nama produk terlalu panjang (maksimal 100 karakter).');

                    return view('orders.edit', [
                        'order' => $order,
                        'product_choices' => Order::PRODUCT_CHOICES,
                    ]);
                }
            } elseif (! in_array($productType, Order::PREDEFINED_PRODUCTS, true)) {
                \App\Support\Flash::add('danger', 'Pilih jenis produk yang valid.');

                return view('orders.edit', [
                    'order' => $order,
                    'product_choices' => Order::PRODUCT_CHOICES,
                ]);
            }

            try {
                OrderService::updateOrderSpecs(
                    order: $order,
                    customerName: $customerName,
                    customerPhone: $customerPhone,
                    productType: $productType,
                    specifications: $specifications,
                    quantity: $quantity,
                    notes: $notes,
                    userId: Auth::id(),
                );
                \App\Support\Flash::add('success', 'Spesifikasi pesanan berhasil diperbarui.');

                return redirect()->route('orders.detail', ['orderId' => $order->id]);
            } catch (PermissionDeniedException $e) {
                \App\Support\Flash::add('danger', $e->getMessage());

                return redirect()->route('orders.detail', ['orderId' => $order->id]);
            } catch (\Throwable $e) {
                \App\Support\Flash::add('danger', "Gagal memperbarui pesanan: {$e->getMessage()}");
            }
        }

        return view('orders.edit', [
            'order' => $order,
            'product_choices' => Order::PRODUCT_CHOICES,
        ]);
    }

    public function qr($orderId)
    {
        $order = Order::query()->findOrFail($orderId);
        QrService::generateQrImage($order->public_token);
        $whatsappLink = QrService::formatWhatsappLink($order);
        $whatsappMessage = QrService::getWhatsappMessage($order);
        $trackingUrl = QrService::getTrackingUrl($order->public_token);

        return view('orders.qr', [
            'order' => $order,
            'whatsapp_link' => $whatsappLink,
            'whatsapp_message' => $whatsappMessage,
            'tracking_url' => $trackingUrl,
        ]);
    }

    public function downloadQr($orderId)
    {
        $order = Order::query()->findOrFail($orderId);
        QrService::generateQrImage($order->public_token);

        $filename = $order->public_token.'.png';
        $downloadName = "QR-{$order->queue_number}.png";
        $folder = QrService::getFolder();

        return response()->download($folder.'/'.$filename, $downloadName);
    }
}
