<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\QCInspection;
use App\Models\User;
use App\Services\HistoryService;
use App\Services\OrderService;
use App\Services\QrService;
use App\Services\SchemaService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LaatansaMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $online;
    protected User $opSpanduk;
    protected User $opStiker;
    protected User $qc;
    protected User $custom;
    protected string $qrFolder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->qrFolder = storage_path('framework/testing/qrcodes');
        File::deleteDirectory($this->qrFolder);
        File::ensureDirectoryExists($this->qrFolder);

        config([
            'laatansa.base_url' => 'http://127.0.0.1:8001',
            'laatansa.qrcode_folder' => $this->qrFolder,
        ]);

        $this->admin = $this->makeUser('Admin Test', 'admin_t', 'admin');
        $this->online = $this->makeUser('Online Test', 'online_t', 'online');
        $this->opSpanduk = $this->makeUser('Op Spanduk Test', 'spanduk_t', 'operator', 'spanduk');
        $this->opStiker = $this->makeUser('Op Stiker Test', 'stiker_t', 'operator', 'stiker');
        $this->qc = $this->makeUser('QC Test', 'qc_t', 'qc');
        $this->custom = $this->makeUser('Custom Test', 'custom_t', 'custom');
    }

    private function makeUser(string $name, string $username, string $role, ?string $productType = null): User
    {
        $user = new User();
        $user->name = $name;
        $user->username = $username;
        $user->role = $role;
        $user->product_type = $productType;
        $user->is_active = true;
        $user->is_deleted = false;
        $user->setPassword('pass123');
        $user->save();

        return $user;
    }

    private function login(string $username, string $password = 'pass123')
    {
        return $this->followingRedirects()->post('/auth/login', [
            'username' => $username,
            'password' => $password,
        ]);
    }

    private function logout()
    {
        return $this->followingRedirects()->get('/auth/logout');
    }

    private function createOrder(
        string $customerName,
        string $productType = 'spanduk',
        string $specifications = 'Spesifikasi',
        int $quantity = 1,
        ?string $customerPhone = '081234567890',
        ?string $notes = null,
        ?int $userId = null
    ): Order {
        return OrderService::createOrder(
            customerName: $customerName,
            customerPhone: $customerPhone,
            productType: $productType,
            specifications: $specifications,
            quantity: $quantity,
            notes: $notes,
            userId: $userId ?? $this->online->id,
        );
    }

    // 1. Tes Autentikasi & Login
    public function test_authentication(): void
    {
        $resp = $this->login('admin_t', 'pass123');
        $resp->assertStatus(200);
        $resp->assertSee('Selamat datang kembali', false);

        $this->logout();
        $respFail = $this->login('admin_t', 'wrongpassword');
        $respFail->assertSee('Username atau password salah', false);

        $this->admin->is_active = false;
        $this->admin->save();
        $respInactive = $this->login('admin_t', 'pass123');
        $respInactive->assertSee('Akun Anda telah dinonaktifkan', false);
    }

    // 2. Tes Pembuatan Pesanan & Nomor Antrean Otomatis
    public function test_order_creation_and_queue(): void
    {
        $order1 = $this->createOrder('Budi Percetakan', 'spanduk', 'Ukuran 3x1m Flexi 280gr', 2, '081234567890', 'Finishing mata ayam');
        $this->assertNotNull($order1->id);
        $this->assertStringEndsWith('-001', $order1->queue_number);
        $this->assertEquals(Order::STATUS_MENUNGGU_PRODUKSI, $order1->status);
        $this->assertTrue($order1->is_editable);

        $qrFile = $this->qrFolder.'/'.$order1->public_token.'.png';
        $this->assertFileExists($qrFile);

        $history = OrderStatusHistory::query()->where('order_id', $order1->id)->first();
        $this->assertNotNull($history);
        $this->assertEquals(Order::STATUS_MENUNGGU_PRODUKSI, $history->new_status);

        $order2 = $this->createOrder('Instansi Pemda', 'stiker', 'Stiker Vinil Meteran 2x1m', 1, '085678901234');
        $this->assertStringEndsWith('-002', $order2->queue_number);
    }

    // 3. Tes Penguncian Spesifikasi Setelah Produksi Dimulai
    public function test_order_specs_lock_on_production_start(): void
    {
        $order = $this->createOrder('Pelanggan A', 'spanduk', 'Ukuran 2x1m');

        $updated = OrderService::updateOrderSpecs($order, 'Pelanggan A (Revisi)', '081234567890', 'spanduk', 'Ukuran 2x1.5m', 2, 'Diperbarui', $this->online->id);
        $this->assertEquals('Pelanggan A (Revisi)', $updated->customer_name);
        $this->assertEquals(2, $updated->quantity);

        OrderService::transitionOrderStatus($order, Order::STATUS_SEDANG_DIPRODUKSI, $this->opSpanduk->id);
        $order->refresh();
        $this->assertFalse($order->is_editable);
        $this->assertNotNull($order->production_started_at);

        $this->expectException(\App\Exceptions\PermissionDeniedException::class);
        OrderService::updateOrderSpecs($order, 'Pelanggan Ilegal Edit', '081234567890', 'spanduk', 'Ukuran diubah sepihak', 5, null, $this->online->id);
    }

    // 4. Tes Alur Produksi Operator & Batasan Divisi
    public function test_operator_flow_and_boundaries(): void
    {
        $order = $this->createOrder('Spanduk Order', 'spanduk', 'Spanduk 4x1m');

        $this->login('stiker_t');
        $this->get('/operators/spanduk')->assertStatus(403);
        $this->post("/operators/orders/{$order->id}/start")->assertStatus(403);
        $this->logout();

        $this->login('spanduk_t');
        $respOk = $this->get('/operators/spanduk');
        $respOk->assertStatus(200);
        $respOk->assertSee('Spanduk Order', false);

        $this->followingRedirects()->post("/operators/orders/{$order->id}/start")->assertStatus(200);
        $order->refresh();
        $this->assertEquals(Order::STATUS_SEDANG_DIPRODUKSI, $order->status);

        $this->followingRedirects()->post("/operators/orders/{$order->id}/finish")->assertStatus(200);
        $order->refresh();
        $this->assertEquals(Order::STATUS_MENUNGGU_QC, $order->status);
    }

    // 5. Tes Alur Quality Control (QC): Revisi dan Lolos
    public function test_qc_workflow(): void
    {
        $order = $this->createOrder('Stiker Kafe', 'stiker', 'Stiker Kromo 100 pcs', 100, '0822222222');

        OrderService::transitionOrderStatus($order, Order::STATUS_SEDANG_DIPRODUKSI, $this->opStiker->id);
        OrderService::transitionOrderStatus($order, Order::STATUS_MENUNGGU_QC, $this->opStiker->id);

        OrderService::submitQcInspection($order, $this->qc->id, QCInspection::RESULT_REVISE, 'Warna agak buram pada logo sebelah kiri');
        $order->refresh();
        $this->assertEquals(Order::STATUS_PERLU_PERBAIKAN, $order->status);

        $inspection = QCInspection::query()->where('order_id', $order->id)->first();
        $this->assertNotNull($inspection);
        $this->assertEquals(QCInspection::RESULT_REVISE, $inspection->result);
        $this->assertStringContainsString('Warna agak buram', (string) $inspection->notes);

        OrderService::transitionOrderStatus($order, Order::STATUS_SEDANG_DIPRODUKSI, $this->opStiker->id, 'Memperbaiki cetak logo');
        OrderService::transitionOrderStatus($order, Order::STATUS_MENUNGGU_QC, $this->opStiker->id, 'Perbaikan selesai dicetak ulang');

        OrderService::submitQcInspection($order, $this->qc->id, QCInspection::RESULT_PASS, 'Hasil cetak ulang presisi dan tajam');
        $order->refresh();
        $this->assertEquals(Order::STATUS_SELESAI, $order->status);
    }

    // 6. Tes Larangan Menyelesaikan Pesanan Tanpa QC
    public function test_cannot_complete_without_qc(): void
    {
        $order = $this->createOrder('Test Bypass', 'a3', 'Brosur A3+', 10, '0833333333');

        $this->expectException(\InvalidArgumentException::class);
        OrderService::transitionOrderStatus($order, Order::STATUS_SELESAI, $this->online->id);
    }

    // 7. Tes Proteksi Hak Akses Role QC
    public function test_qc_role_authorization(): void
    {
        $order = $this->createOrder('QC Auth Test', 'a3', 'Poster A3+', 5, '0812341234');
        OrderService::transitionOrderStatus($order, Order::STATUS_SEDANG_DIPRODUKSI, $this->online->id);
        OrderService::transitionOrderStatus($order, Order::STATUS_MENUNGGU_QC, $this->online->id);

        $this->login('online_t');
        $this->get('/qc/')->assertStatus(403);
        $this->post("/qc/orders/{$order->id}/submit", ['result' => 'Lolos QC', 'notes' => 'Bypass attempt'])->assertStatus(403);
        $this->logout();
    }

    // 8. Tes Siklus Lengkap Perbaikan (Rework) via Rute HTTP
    public function test_rework_cycle_via_routes(): void
    {
        $order = $this->createOrder('Koreksi Spanduk', 'spanduk', 'Banner HUT 5x1m');

        $this->login('spanduk_t');
        $this->followingRedirects()->post("/operators/orders/{$order->id}/start");
        $this->followingRedirects()->post("/operators/orders/{$order->id}/finish");
        $this->logout();

        $this->login('qc_t');
        $this->followingRedirects()->post("/qc/orders/{$order->id}/submit", [
            'result' => 'Perlu Perbaikan',
            'notes' => 'Mata ayam kurang 2 buah di bagian bawah',
        ]);
        $this->logout();

        $order->refresh();
        $this->assertEquals(Order::STATUS_PERLU_PERBAIKAN, $order->status);

        $this->login('spanduk_t');
        $this->followingRedirects()->post("/operators/orders/{$order->id}/start");
        $order->refresh();
        $this->assertEquals(Order::STATUS_SEDANG_DIPRODUKSI, $order->status);

        $this->followingRedirects()->post("/operators/orders/{$order->id}/finish");
        $this->logout();
        $order->refresh();
        $this->assertEquals(Order::STATUS_MENUNGGU_QC, $order->status);

        $this->login('qc_t');
        $this->followingRedirects()->post("/qc/orders/{$order->id}/submit", [
            'result' => 'Lolos QC',
            'notes' => 'Mata ayam sudah lengkap dan rapi',
        ]);
        $this->logout();

        $order->refresh();
        $this->assertEquals(Order::STATUS_SELESAI, $order->status);
        $this->assertEquals(2, QCInspection::query()->where('order_id', $order->id)->count());
    }

    // 9. Tes Halaman Pelacakan Publik (QR Code Tracking) & Anti-Cache Headers
    public function test_public_tracking(): void
    {
        $order = $this->createOrder('Customer Publik', 'spanduk', 'Spanduk Warung 3x1m', 1, '0844444444');

        $this->assertGreaterThanOrEqual(20, strlen($order->public_token));

        $qrFilePath = $this->qrFolder.'/'.$order->qr_filename;
        $this->assertFileExists($qrFilePath);
        $this->assertStringStartsWith("\x89PNG", file_get_contents($qrFilePath));
        $expectedUrl = QrService::getTrackingUrl($order->public_token);
        $this->assertStringStartsWith('http', $expectedUrl);
        $this->assertStringEndsWith('/tracking/'.$order->public_token, $expectedUrl);

        $resp = $this->get("/tracking/{$order->public_token}");
        $resp->assertStatus(200);
        $resp->assertSee($order->queue_number, false);
        $resp->assertSee('Customer Publik', false);
        $resp->assertSee('Spanduk Warung 3x1m', false);
        $resp->assertSee('Menunggu Produksi', false);
        $this->assertEquals('no-cache, no-store, must-revalidate', $resp->headers->get('Cache-Control'));

        $respDl = $this->get("/tracking/{$order->public_token}/download-qr");
        $respDl->assertStatus(200);
        $this->assertStringContainsString('image/png', (string) $respDl->headers->get('Content-Type'));
        $this->assertStringContainsString("QR-{$order->queue_number}.png", (string) $respDl->headers->get('Content-Disposition'));
        $this->assertEquals(file_get_contents($qrFilePath), $respDl->streamedContent() ?: $respDl->getContent());

        $this->login('online_t');
        $respStaffDl = $this->get("/orders/{$order->id}/download-qr");
        $respStaffDl->assertStatus(200);
        $this->assertEquals(file_get_contents($qrFilePath), $respStaffDl->streamedContent() ?: $respStaffDl->getContent());
        $this->logout();

        $this->get('/tracking/token_palsu_yang_salah')->assertStatus(404);

        $respSearch = $this->followingRedirects()->get('/tracking/search?q='.$order->queue_number);
        $respSearch->assertStatus(200);
        $respSearch->assertSee('Pelacakan hanya dapat dibuka melalui QR Code atau tautan tracking pesanan.', false);
        $respSearch->assertDontSee($order->queue_number, false);
    }

    // 10. Tes Penguncian Rute HTTP Edit Spesifikasi Setelah Produksi Dimulai
    public function test_http_route_edit_locked_after_production(): void
    {
        $order = $this->createOrder('Customer Edit HTTP', 'spanduk', 'Spanduk Sebelum Produksi');

        $this->login('online_t');
        $respGetEdit = $this->get("/orders/{$order->id}/edit");
        $respGetEdit->assertStatus(200);
        $respGetEdit->assertSee('Ubah Spesifikasi Pesanan', false);

        OrderService::transitionOrderStatus($order, Order::STATUS_SEDANG_DIPRODUKSI, $this->opSpanduk->id);

        $respGetLocked = $this->followingRedirects()->get("/orders/{$order->id}/edit");
        $respGetLocked->assertSee('tidak dapat diedit karena produksi telah dimulai', false);

        $respPostLocked = $this->followingRedirects()->post("/orders/{$order->id}/edit", [
            'customer_name' => 'Ilegal Name Change',
            'customer_phone' => '081234567890',
            'product_type' => 'spanduk',
            'specifications' => 'Spesifikasi Ilegal',
            'quantity' => 10,
            'notes' => '',
        ]);
        $respPostLocked->assertSee('tidak dapat diedit', false);

        $order->refresh();
        $this->assertEquals('Customer Edit HTTP', $order->customer_name);
        $this->assertEquals('Spanduk Sebelum Produksi', $order->specifications);
        $this->logout();
    }

    // 11. Tes Keunikan Antrean & Token pada Pembuatan Cepat Beruntun
    public function test_rapid_consecutive_order_creation(): void
    {
        $createdQueues = [];
        $createdTokens = [];
        for ($i = 0; $i < 10; $i++) {
            $ord = $this->createOrder("Customer Rapid {$i}", 'spanduk', "Spanduk Rapid {$i}");
            $this->assertNotContains($ord->queue_number, $createdQueues);
            $this->assertNotContains($ord->public_token, $createdTokens);
            $createdQueues[] = $ord->queue_number;
            $createdTokens[] = $ord->public_token;
        }

        $this->assertCount(10, array_unique($createdQueues));
        $this->assertCount(10, array_unique($createdTokens));
    }

    // 12. Tes Format Pesan WhatsApp dan Link wa.me
    public function test_whatsapp_link_and_message_format(): void
    {
        $order = $this->createOrder('Ahmad Fauzi', 'spanduk', 'Banner 2x1m Desain Sendiri', 2, '0812-3456-7890', 'Finishing mata ayam 4 sudut');

        $msg = QrService::getWhatsappMessage($order);
        $this->assertStringContainsString('Halo Kak! Terima kasih telah memesan di Laatansa Agung Digital Printing.', $msg);
        $this->assertStringContainsString("Nomor antrean: {$order->queue_number}", $msg);
        $this->assertStringContainsString('Pantau status pesanan Kakak melalui tautan berikut:', $msg);
        $this->assertStringContainsString('Terima kasih!', $msg);
        $this->assertStringNotContainsString('Kakak juga dapat memindai QR Code', $msg);

        $trackingUrl = QrService::getTrackingUrl($order->public_token);
        $this->assertStringContainsString("\n\n{$trackingUrl}\n\n", $msg);
        $this->assertStringNotContainsString("({$trackingUrl})", $msg);
        $this->assertStringNotContainsString("\"{$trackingUrl}\"", $msg);
        $this->assertStringNotContainsString("*{$trackingUrl}*", $msg);
        $this->assertStringNotContainsString("[{$trackingUrl}]", $msg);

        $waLink = QrService::formatWhatsappLink($order);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $waLink);
        $encodedQuery = explode('?text=', $waLink, 2)[1];
        $this->assertStringNotContainsString(' ', $encodedQuery);
        $this->assertStringNotContainsString('http://', $encodedQuery);
        $this->assertStringContainsString('http%3A%2F%2F', $encodedQuery);
        $this->assertEquals($msg, rawurldecode($encodedQuery));

        $order->customer_phone = '+62 856-7890-1234';
        $this->assertStringStartsWith('https://wa.me/6285678901234?text=', QrService::formatWhatsappLink($order));
        $order->customer_phone = '87712345678';
        $this->assertStringStartsWith('https://wa.me/6287712345678?text=', QrService::formatWhatsappLink($order));
        $order->customer_phone = '';
        $this->assertEquals('', QrService::formatWhatsappLink($order));

        $this->login('online_t');
        $order->customer_phone = '081234567890';
        $order->save();
        $respQr = $this->get("/orders/{$order->id}/qr");
        $respQr->assertStatus(200);
        $respQr->assertSee('Buka Chat WhatsApp Pelanggan', false);
        $respQr->assertSee('https://wa.me/6281234567890', false);
        $respQr->assertSee('Salin Teks Pesan', false);
        $this->logout();
    }

    // 13. Tes Navigasi Dashboard & Ringkasan Metrik Sistem
    public function test_dashboard_navigation_and_metrics(): void
    {
        $this->createOrder('Customer Spanduk', 'spanduk', 'Banner 3x1m', 1, '0811111111');

        $respAnon = $this->get('/dashboard');
        $respAnon->assertStatus(302);
        $this->assertStringContainsString('/auth/login', (string) $respAnon->headers->get('Location'));

        $this->login('online_t');
        $respOnline = $this->get('/dashboard');
        $respOnline->assertStatus(200);
        $respOnline->assertSee('Dashboard', false);
        $respOnline->assertSee('Total Hari Ini', false);
        $respOnline->assertSee('Menunggu', false);
        $respOnline->assertSee('Diproduksi', false);
        $respOnline->assertSee('Menunggu QC', false);
        $respOnline->assertSee('Perlu Revisi', false);
        $respOnline->assertSee('Selesai', false);
        $respOnline->assertDontSee('Pesanan Baru', false);
        $respOnline->assertSee('Tambah Pesanan', false);
        $respOnline->assertDontSee('Pesanan Masuk Terbaru', false);
        $respOnline->assertDontSee('Pintasan Menu', false);
        $respOnline->assertDontSee('Daftar Pesanan Aktif', false);
        $respOnline->assertDontSee('Kelola Akun Pegawai', false);
        $respOnline->assertDontSee('Log Lengkap', false);
        $this->logout();

        $this->login('admin_t');
        $respAdmin = $this->get('/dashboard');
        $respAdmin->assertStatus(200);
        $respAdmin->assertSee('Dashboard', false);
        $respAdmin->assertSee('Kelola Akun Pegawai', false);
        $respAdmin->assertSee('Pesanan Baru', false);
        $respAdmin->assertDontSee('Aktivitas Sistem Terkini', false);
        $respAdmin->assertDontSee('Log Lengkap', false);

        $respAdminRoot = $this->followingRedirects()->get('/admin/');
        $respAdminRoot->assertStatus(200);
        $respAdminRoot->assertSee('Dashboard', false);
        $this->logout();
    }

    // 14. Tes Penyederhanaan Navigasi: Menu "Daftar Pesanan" dihapus & URL lama dialihkan ke Riwayat
    public function test_orders_list_redirected_to_history(): void
    {
        $this->login('online_t');

        $respDash = $this->get('/dashboard');
        $respDash->assertStatus(200);
        $respDash->assertDontSee('card-checklist', false);
        $respDash->assertDontSee('>Daftar Pesanan<', false);
        $respDash->assertSee('Riwayat Pesanan', false);

        $respRedirect = $this->get('/orders/');
        $respRedirect->assertStatus(302);
        $this->assertStringContainsString('/orders/history', (string) $respRedirect->headers->get('Location'));

        $respFollowed = $this->followingRedirects()->get('/orders/');
        $respFollowed->assertStatus(200);
        $respFollowed->assertSee('Riwayat Pesanan', false);

        $respCreate = $this->get('/orders/create');
        $respCreate->assertStatus(200);
        $respCreate->assertSee('Formulir Pesanan Baru', false);
        $respCreate->assertSee('customer_name', false);
        $respCreate->assertSee('value="__custom__"', false);
        $respCreate->assertSee('name="custom_product_type"', false);
        $this->logout();
    }

    // 15. Tes Statistik Harian Dashboard (WIB) Memisahkan Pesanan Hari Ini vs Hari Kemarin
    public function test_daily_dashboard_statistics_wib(): void
    {
        $yesterdayUtc = Carbon::now('UTC')->subDay();
        $orderYesterday = $this->createOrder('Customer Kemarin', 'spanduk', 'Spanduk Kemarin', 1, '0819999999');
        $orderYesterday->created_at = $yesterdayUtc;
        $orderYesterday->save();

        $this->createOrder('Customer Hari Ini', 'stiker', 'Stiker Hari Ini', 2, '0818888888');

        $this->login('online_t');
        $resp = $this->get('/dashboard');
        $resp->assertStatus(200);
        $resp->assertSee('Total Hari Ini', false);
        $resp->assertSee('>1</div>', false);
        $this->logout();
    }

    // 16. Tes Halaman Riwayat Pesanan (/orders/history) dengan Pencarian Khusus Kode Pesanan
    public function test_orders_history_page_and_features(): void
    {
        $orderOld = $this->createOrder('Pelanggan Riwayat Lama', 'a3', 'Cetak Buku Lama', 5, '081233334444');
        $orderNew = $this->createOrder('Pelanggan Riwayat Baru', 'spanduk', 'Banner Baru', 1, '081255556666');

        $this->get('/orders/history')->assertStatus(302);

        $this->login('online_t');
        $respHistory = $this->get('/orders/history');
        $respHistory->assertStatus(200);
        $respHistory->assertSee('Riwayat Pesanan', false);
        $respHistory->assertDontSee('Riwayat Pesanan Terdahulu', false);
        $respHistory->assertDontSee('Arsip dan penelusuran seluruh riwayat pesanan percetakan', false);
        $respHistory->assertDontSee('Dari Tanggal', false);
        $respHistory->assertDontSee('Sampai Tanggal', false);
        $respHistory->assertDontSee('Divisi Produk', false);
        $respHistory->assertDontSee('Semua Status', false);
        $respHistory->assertSee($orderOld->order_code, false);
        $respHistory->assertSee($orderNew->order_code, false);

        $respValidSearch = $this->get('/orders/history?order_code='.$orderOld->order_code);
        $respValidSearch->assertStatus(200);
        $respValidSearch->assertSee($orderOld->order_code, false);
        $respValidSearch->assertSee('Pelanggan Riwayat Lama', false);
        $respValidSearch->assertDontSee($orderNew->order_code, false);

        $respInvalidSearch = $this->get('/orders/history?order_code=ORD-99999999-999-NOTFOUND');
        $respInvalidSearch->assertStatus(200);
        $respInvalidSearch->assertSee('Pesanan Tidak Ditemukan', false);
        $respInvalidSearch->assertSee('ORD-99999999-999-NOTFOUND', false);
        $respInvalidSearch->assertDontSee($orderOld->order_code, false);
        $respInvalidSearch->assertDontSee($orderNew->order_code, false);

        for ($i = 0; $i < 16; $i++) {
            $this->createOrder(sprintf('Pelanggan Paginate %02d', $i), 'spanduk', "Spanduk Paginate {$i}", 1, '0810000000');
        }

        $respP1 = $this->get('/orders/history?page=1');
        $respP1->assertStatus(200);
        $respP1->assertSee('pagination', false);
        $respP1->assertSee('Halaman 1 dari', false);

        $respP2 = $this->get('/orders/history?page=2');
        $respP2->assertStatus(200);
        $respP2->assertSee('Halaman 2 dari', false);
        $this->logout();
    }

    // 17. Tes Fitur "Custom" pada Divisi / Jenis Produk
    public function test_manual_product_type_feature(): void
    {
        $this->login('online_t');

        $respCreate = $this->followingRedirects()->post('/orders/create', [
            'customer_name' => 'Pelanggan Manual',
            'customer_phone' => '081200001111',
            'product_type' => Order::PRODUCT_CUSTOM_SENTINEL,
            'custom_product_type' => 'Neon Box',
            'specifications' => 'Neon Box 2x1 meter akrilik + LED',
            'quantity' => 1,
            'notes' => '',
        ]);
        $respCreate->assertStatus(200);

        $order = Order::query()->where('customer_name', 'Pelanggan Manual')->first();
        $this->assertNotNull($order);
        $this->assertEquals('Neon Box', $order->product_type);
        $this->assertEquals('Neon Box', $order->product_type_label);
        $this->assertFalse($order->is_predefined_product);
        $this->assertTrue($order->is_custom_product);

        $respList = $this->followingRedirects()->get('/orders/');
        $respList->assertStatus(200);
        $respList->assertSee('Neon Box', false);

        $respDetail = $this->get("/orders/{$order->id}");
        $respDetail->assertStatus(200);
        $respDetail->assertSee('Neon Box', false);

        $respHistory = $this->get('/orders/history');
        $respHistory->assertStatus(200);
        $respHistory->assertSee('Neon Box', false);

        $respEditGet = $this->get("/orders/{$order->id}/edit");
        $respEditGet->assertStatus(200);
        $respEditGet->assertSee('value="__custom__" selected', false);
        $respEditGet->assertSee('value="Neon Box"', false);

        $this->followingRedirects()->post("/orders/{$order->id}/edit", [
            'customer_name' => 'Pelanggan Manual',
            'customer_phone' => '081200001111',
            'product_type' => Order::PRODUCT_CUSTOM_SENTINEL,
            'custom_product_type' => 'Akrilik',
            'specifications' => 'Neon Box 2x1 meter akrilik + LED',
            'quantity' => 1,
            'notes' => '',
        ]);
        $order->refresh();
        $this->assertEquals('Akrilik', $order->product_type);
        $this->assertFalse($order->is_predefined_product);

        $this->followingRedirects()->post("/orders/{$order->id}/edit", [
            'customer_name' => 'Pelanggan Manual',
            'customer_phone' => '081200001111',
            'product_type' => Order::PRODUCT_SPANDUK,
            'custom_product_type' => '',
            'specifications' => 'Diubah menjadi spanduk',
            'quantity' => 1,
            'notes' => '',
        ]);
        $order->refresh();
        $this->assertEquals(Order::PRODUCT_SPANDUK, $order->product_type);
        $this->assertTrue($order->is_predefined_product);
        $this->assertEquals('Spanduk / Banner', $order->product_type_label);

        $jumlahSebelum = Order::query()->count();
        $respInvalid = $this->followingRedirects()->post('/orders/create', [
            'customer_name' => 'Tanpa Nama Produk',
            'customer_phone' => '081200002222',
            'product_type' => Order::PRODUCT_CUSTOM_SENTINEL,
            'custom_product_type' => '',
            'specifications' => 'Contoh spesifikasi',
            'quantity' => 1,
            'notes' => '',
        ]);
        $respInvalid->assertSee('wajib diisi', false);
        $this->assertEquals($jumlahSebelum, Order::query()->count());
        $this->logout();
    }

    // 18. Tes Alur Karyawan Custom (pembuatan -> selesai) & Isolasi Antrean
    public function test_custom_role_workflow(): void
    {
        $order = $this->createOrder('Pelanggan Custom', 'Akrilik', 'Akrilik 3mm ukuran 60x90cm', 2, '081266667777', 'Finishing lampu LED');
        $this->assertTrue($order->is_custom_product);
        $this->assertFalse($order->is_predefined_product);

        $this->login('custom_t');
        $respDash = $this->get('/custom/dashboard');
        $respDash->assertStatus(200);
        $respDash->assertSee('Akrilik', false);
        $respDash->assertSee($order->queue_number, false);

        $this->followingRedirects()->post("/custom/orders/{$order->id}/start")->assertStatus(200);
        $order->refresh();
        $this->assertEquals(Order::STATUS_SEDANG_DIPRODUKSI, $order->status);

        $this->followingRedirects()->post("/custom/orders/{$order->id}/finish", [
            'work_note' => 'Lampu LED sudah dipasang rapi',
        ])->assertStatus(200);
        $order->refresh();
        $this->assertEquals(Order::STATUS_MENUNGGU_QC, $order->status);

        $this->followingRedirects()->post("/custom/orders/{$order->id}/complete", [
            'work_note' => 'Hasil sesuai permintaan pelanggan',
        ])->assertStatus(200);
        $order->refresh();
        $this->assertEquals(Order::STATUS_SELESAI, $order->status);

        $this->assertGreaterThanOrEqual(4, OrderStatusHistory::query()->where('order_id', $order->id)->count());
        $this->assertEquals($this->custom->id, $order->qcInspections()->first()->inspected_by);

        $respHistory = $this->get('/custom/history');
        $respHistory->assertStatus(200);
        $respHistory->assertSee('Akrilik', false);

        $this->get('/operators/spanduk')->assertStatus(403);
        $this->get('/orders/')->assertStatus(403);
        $this->logout();

        $respTrack = $this->get("/tracking/{$order->public_token}");
        $respTrack->assertStatus(200);
        $respTrack->assertSee('Akrilik', false);
        $respTrack->assertSee('Selesai', false);

        $this->login('spanduk_t');
        $this->post("/operators/orders/{$order->id}/start")->assertStatus(403);
        $this->logout();

        $orderSpanduk = $this->createOrder('Pelanggan Spanduk', 'spanduk', 'Spanduk 3x1m', 1, '081200009999');
        $this->login('custom_t');
        $respDash2 = $this->get('/custom/dashboard');
        $respDash2->assertStatus(200);
        $respDash2->assertDontSee($orderSpanduk->queue_number, false);
        $this->logout();
    }

    // 19. Tes Pemisahan Antrean Custom dari Administrator (BAGIAN 1)
    public function test_custom_queue_separation_from_admin(): void
    {
        $customOrder = $this->createOrder('Pelanggan Custom Isolasi', 'Neon Box', 'Neon Box 120x60cm akrilik + LED', 1, '081277778888');
        $spandukOrder = $this->createOrder('Pelanggan Spanduk Isolasi', 'spanduk', 'Spanduk 4x1m', 1, '081299990000');

        $this->login('admin_t');
        $this->get('/custom/dashboard')->assertStatus(403);
        $this->post("/custom/orders/{$customOrder->id}/start")->assertStatus(403);

        $respAll = $this->followingRedirects()->get('/orders/');
        $respAll->assertStatus(200);
        $respAll->assertSee('Pelanggan Custom Isolasi', false);
        $respAll->assertSee('Pelanggan Spanduk Isolasi', false);

        $respAdminQueue = $this->get('/custom/queue');
        $respAdminQueue->assertStatus(200);
        $respAdminQueue->assertSee('Antrean Produksi Custom', false);
        $respAdminQueue->assertSee($customOrder->queue_number, false);
        $this->logout();

        $this->login('spanduk_t');
        $respSp = $this->get('/operators/spanduk');
        $respSp->assertStatus(200);
        $respSp->assertSee($spandukOrder->queue_number, false);
        $respSp->assertDontSee($customOrder->queue_number, false);
        $this->post("/operators/orders/{$customOrder->id}/start")->assertStatus(403);
        $this->logout();

        $this->login('custom_t');
        $respCd = $this->get('/custom/dashboard');
        $respCd->assertStatus(200);
        $respCd->assertSee($customOrder->queue_number, false);
        $respCd->assertDontSee($spandukOrder->queue_number, false);

        $this->followingRedirects()->post("/custom/orders/{$customOrder->id}/start")->assertStatus(200);
        $customOrder->refresh();
        $this->assertEquals(Order::STATUS_SEDANG_DIPRODUKSI, $customOrder->status);
        $this->logout();
    }

    // 20. Tes Filter Periode Riwayat Pesanan di Semua Role (BAGIAN 2)
    public function test_history_period_filters_all_roles(): void
    {
        $today = HistoryService::getWibToday();
        $yesterday = $today->copy()->subDay();
        $lastMonthDay = $today->copy()->startOfMonth()->subDay();
        $lastMonthMid = $lastMonthDay->copy()->day(15);
        $lastMonthValue = $lastMonthMid->format('Y-m');

        $makeOrder = function (string $customer, string $productType, Carbon $whenDate, int $hour = 10) {
            $order = $this->createOrder($customer, $productType, "Spesifikasi {$customer}", 1, '081200000000');
            $dtWib = Carbon::create($whenDate->year, $whenDate->month, $whenDate->day, $hour, 0, 0, 'Asia/Jakarta');
            $order->created_at = $dtWib->copy()->setTimezone('UTC');
            $order->save();

            return $order;
        };

        $oToda = $makeOrder('Riwayat Hari Ini', Order::PRODUCT_SPANDUK, $today);
        $oYesterday = $makeOrder('Riwayat Kemarin', Order::PRODUCT_SPANDUK, $yesterday);
        $oLastMonth = $makeOrder('Riwayat Bulan Lalu', Order::PRODUCT_SPANDUK, $lastMonthMid);
        $cToday = $makeOrder('Custom Hari Ini', 'Akrilik', $today);
        $cLastMonth = $makeOrder('Custom Bulan Lalu', 'Akrilik', $lastMonthMid);

        $this->login('online_t');
        $resp = $this->get('/orders/history');
        $resp->assertStatus(200);
        $resp->assertSee('Harian', false);
        $resp->assertSee($oToda->order_code, false);
        $resp->assertSee($cToday->order_code, false);
        $resp->assertDontSee($oYesterday->order_code, false);
        $resp->assertDontSee($oLastMonth->order_code, false);
        $resp->assertSee('Total 2 Pesanan', false);

        $respHarian = $this->get('/orders/history?period=harian&date='.$yesterday->toDateString());
        $respHarian->assertStatus(200);
        $respHarian->assertSee($oYesterday->order_code, false);
        $respHarian->assertDontSee($oToda->order_code, false);

        $respMingguan = $this->get('/orders/history?period=mingguan&date='.$today->toDateString());
        $respMingguan->assertStatus(200);
        $respMingguan->assertSee($oToda->order_code, false);
        $respMingguan->assertDontSee($oLastMonth->order_code, false);
        $respMingguan->assertDontSee($cLastMonth->order_code, false);

        $respBulanan = $this->get('/orders/history?period=bulanan&date='.$lastMonthValue);
        $respBulanan->assertStatus(200);
        $respBulanan->assertSee($oLastMonth->order_code, false);
        $respBulanan->assertSee($cLastMonth->order_code, false);
        $respBulanan->assertDontSee($oToda->order_code, false);

        $respSearch = $this->get('/orders/history?period=bulanan&date='.$lastMonthValue.'&order_code='.$oLastMonth->order_code);
        $respSearch->assertStatus(200);
        $respSearch->assertSee($oLastMonth->order_code, false);
        $respSearch->assertDontSee($cLastMonth->order_code, false);
        $respSearch->assertDontSee($oToda->order_code, false);
        $this->logout();

        $this->login('admin_t');
        $this->get('/orders/history')->assertStatus(200);
        $respAdminHist = $this->get('/orders/history?period=bulanan&date='.$lastMonthValue);
        $respAdminHist->assertStatus(200);
        $respAdminHist->assertSee($oLastMonth->order_code, false);
        $this->logout();

        $this->login('spanduk_t');
        $respOp = $this->get('/operators/history');
        $respOp->assertStatus(200);
        $respOp->assertSee($oToda->order_code, false);
        $respOp->assertDontSee($cToday->order_code, false);
        $respOpBulanan = $this->get('/operators/history?period=bulanan&date='.$lastMonthValue);
        $respOpBulanan->assertStatus(200);
        $respOpBulanan->assertSee($oLastMonth->order_code, false);
        $respOpBulanan->assertDontSee($cLastMonth->order_code, false);
        $this->logout();

        $this->login('stiker_t');
        $respOpStiker = $this->get('/operators/history');
        $respOpStiker->assertStatus(200);
        $respOpStiker->assertDontSee($oToda->order_code, false);
        $this->logout();

        $this->login('online_t');
        $this->get('/operators/history')->assertStatus(403);
        $this->logout();

        $this->login('custom_t');
        $respCh = $this->get('/custom/history');
        $respCh->assertStatus(200);
        $respCh->assertSee($cToday->order_code, false);
        $respCh->assertDontSee($oToda->order_code, false);
        $respChBulanan = $this->get('/custom/history?period=bulanan&date='.$lastMonthValue);
        $respChBulanan->assertStatus(200);
        $respChBulanan->assertSee($cLastMonth->order_code, false);
        $respChBulanan->assertDontSee($oLastMonth->order_code, false);
        $this->logout();
    }

    // 21. Tes Perapian Sidebar & Antrean Produksi Custom untuk Administrator (BAGIAN 3)
    public function test_admin_custom_production_queue_monitoring(): void
    {
        $customOrder = $this->createOrder('Pelanggan Antrean Custom', 'Neon Box', 'Neon Box 150x80cm akrilik + LED', 2, '081300001111', 'Finishing rapi');
        $spandukOrder = $this->createOrder('Pelanggan Antrean Spanduk', 'spanduk', 'Spanduk 5x1m', 1, '081300002222');

        $this->login('admin_t');
        $respDash = $this->get('/dashboard');
        $respDash->assertStatus(200);
        $respDash->assertSee('Antrean Produksi Custom', false);
        $respDash->assertDontSee('Riwayat QC', false);
        $respDash->assertDontSee('Pemantauan Custom', false);
        $respDash->assertDontSee('Riwayat Pesanan Custom', false);

        $respQueue = $this->get('/custom/queue');
        $respQueue->assertStatus(200);
        $respQueue->assertSee('Antrean Produksi Custom', false);
        $respQueue->assertSee($customOrder->queue_number, false);
        $respQueue->assertDontSee($spandukOrder->queue_number, false);
        $this->get('/custom/dashboard')->assertStatus(403);
        $this->post("/custom/orders/{$customOrder->id}/start")->assertStatus(403);
        $this->logout();

        foreach (['online_t', 'spanduk_t', 'qc_t', 'custom_t'] as $username) {
            $this->login($username);
            $this->get('/custom/queue')->assertStatus(403);
            $this->logout();
        }

        $this->login('qc_t');
        $respQc = $this->get('/qc/');
        $respQc->assertStatus(200);
        $respQc->assertSee('Riwayat QC', false);
        $this->get('/qc/history')->assertStatus(200);
        $this->logout();

        $this->login('custom_t');
        $this->followingRedirects()->post("/custom/orders/{$customOrder->id}/start")->assertStatus(200);
        $customOrder->refresh();
        $this->assertEquals(Order::STATUS_SEDANG_DIPRODUKSI, $customOrder->status);
        $this->logout();

        $this->login('admin_t');
        $respQueue2 = $this->get('/custom/queue');
        $respQueue2->assertStatus(200);
        $respQueue2->assertSee($customOrder->queue_number, false);
        $respQueue2->assertSee($this->custom->name, false);

        $respByCustomer = $this->get('/orders/history?order_code='.$customOrder->customer_name);
        $respByCustomer->assertStatus(200);
        $respByCustomer->assertSee($customOrder->order_code, false);
        $respByCustomer->assertDontSee($spandukOrder->order_code, false);

        $respByQueue = $this->get('/orders/history?order_code='.$customOrder->queue_number);
        $respByQueue->assertStatus(200);
        $respByQueue->assertSee($customOrder->order_code, false);
        $this->logout();
    }

    // 22. Tes Fitur Hapus Akun Pegawai (Soft Delete) & Perlindungan Data Historis
    public function test_delete_employee_account_preserves_history(): void
    {
        $employee = $this->makeUser('Pegawai Nonaktif', 'pegawai_hapus', 'online');

        $order = $this->createOrder('Pelanggan Data Historis', 'spanduk', 'Spanduk 2x1m data lama', 1, '081355556666', null, $employee->id);
        $insp = new QCInspection();
        $insp->order_id = $order->id;
        $insp->inspected_by = $employee->id;
        $insp->result = QCInspection::RESULT_PASS;
        $insp->notes = 'Lolos QC sebelum akun dihapus.';
        $insp->save();
        $orderId = $order->id;

        $ordersBefore = Order::query()->count();
        $historyBefore = OrderStatusHistory::query()->where('order_id', $orderId)->count();
        $qcBefore = QCInspection::query()->where('order_id', $orderId)->count();

        $this->login('admin_t');
        $respUsers = $this->get('/admin/users');
        $respUsers->assertStatus(200);
        $respUsers->assertSee('deleteModal', false);
        $respUsers->assertSee('Konfirmasi Hapus Akun', false);
        $respUsers->assertSee('Hapus Permanen', false);
        $respUsers->assertSee('pegawai_hapus', false);

        $respSelf = $this->followingRedirects()->post("/admin/users/{$this->admin->id}/delete");
        $respSelf->assertStatus(200);
        $respSelf->assertSee('tidak dapat menghapus akun yang sedang', false);
        $this->admin->refresh();
        $this->assertFalse($this->admin->is_deleted);

        $respDel = $this->followingRedirects()->post("/admin/users/{$employee->id}/delete");
        $respDel->assertStatus(200);
        $respDel->assertSee('berhasil dihapus', false);

        $employee->refresh();
        $this->assertTrue($employee->is_deleted);
        $this->assertFalse($employee->is_active);

        $respAfter = $this->get('/admin/users');
        $respAfter->assertStatus(200);
        $respAfter->assertDontSee('pegawai_hapus', false);
        $this->logout();

        $respLogin = $this->login('pegawai_hapus');
        $respLogin->assertSee('telah dihapus oleh administrator', false);

        $this->assertEquals($ordersBefore, Order::query()->count());
        $this->assertEquals($historyBefore, OrderStatusHistory::query()->where('order_id', $orderId)->count());
        $this->assertEquals($qcBefore, QCInspection::query()->where('order_id', $orderId)->count());

        $preserved = Order::query()->find($orderId);
        $this->assertNotNull($preserved);
        $this->assertEquals($employee->id, $preserved->created_by);
        $this->assertNotEmpty($preserved->order_code);
        $this->assertNotEmpty($preserved->public_token);
        $this->assertTrue($preserved->statusHistory()->get()->every(fn ($h) => $h->changed_by === $employee->id));
        $this->assertEquals($employee->id, $preserved->qcInspections()->first()->inspected_by);

        $this->login('admin_t');
        $this->get('/orders/history?period=bulanan')->assertStatus(200);
        $this->logout();

        $this->login('online_t');
        $this->post("/admin/users/{$this->online->id}/delete")->assertStatus(403);
        $this->logout();
    }

    // 23. Tes Penghapusan Akun Administrator & Jaminan Selalu Tersisa Satu Admin
    public function test_delete_administrator_keeps_at_least_one(): void
    {
        $admin2 = $this->makeUser('Administrator Cadangan', 'admin_cadangan', 'admin');

        $this->login('admin_cadangan');
        $respOk = $this->followingRedirects()->post("/admin/users/{$this->admin->id}/delete");
        $respOk->assertStatus(200);
        $this->admin->refresh();
        $this->assertTrue($this->admin->is_deleted);
        $this->assertEquals(1, User::query()->where('role', 'admin')->where('is_deleted', false)->count());

        $respLast = $this->followingRedirects()->post("/admin/users/{$admin2->id}/delete");
        $respLast->assertStatus(200);
        $respLast->assertSee('tidak dapat menghapus akun yang sedang', false);
        $admin2->refresh();
        $this->assertFalse($admin2->is_deleted);
        $this->assertEquals(1, User::query()->where('role', 'admin')->where('is_deleted', false)->count());
        $this->logout();
    }

    // 24. Tes Migrasi Skema Idempotent (perbaikan error MySQL 1054: users.is_deleted)
    public function test_schema_migration_adds_is_deleted_idempotent(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('username', 50);
            $table->string('password_hash', 255);
            $table->string('role', 20);
            $table->string('product_type', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at');
        });
        Schema::enableForeignKeyConstraints();

        $columnsBefore = Schema::getColumnListing('users');
        $this->assertNotContains('is_deleted', $columnsBefore);

        DB::table('users')->insert([
            'name' => 'Legacy User',
            'username' => 'legacy',
            'password_hash' => 'x',
            'role' => 'online',
            'is_active' => 1,
            'created_at' => now(),
        ]);

        SchemaService::ensureSchemaUpdates();
        $columnsAfter = Schema::getColumnListing('users');
        $this->assertContains('is_deleted', $columnsAfter);
        $this->assertEquals(1, count(array_keys($columnsAfter, 'is_deleted', true)));

        $row = DB::table('users')->where('username', 'legacy')->first();
        $this->assertEquals(0, $row->is_deleted);

        SchemaService::ensureSchemaUpdates();
        $columnsFinal = Schema::getColumnListing('users');
        $this->assertContains('is_deleted', $columnsFinal);
        $this->assertEquals(1, count(array_keys($columnsFinal, 'is_deleted', true)));
    }
}
