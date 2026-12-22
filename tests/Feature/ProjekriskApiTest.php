<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AccountActivationNotification;
use App\Notifications\ResetPasswordNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ProjekriskApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function loginAsAdmin(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);
    }

    public function test_home_and_admin_spa_routes_return_ok(): void
    {
        $this->get('/')->assertOk()->assertSee('id="app"', false);
        $this->get('/produk')->assertOk()->assertSee('id="app"', false);
        $this->get('/layanan')->assertOk()->assertSee('id="app"', false);
        $this->get('/panduan/panduan-memulai-riskpos-kasir-stok')->assertOk()->assertSee('id="app"', false);
        $this->get('/kontak')->assertOk()->assertSee('id="app"', false);
        $this->get('/produk/riskpos-kasir-stok')->assertOk()->assertSee('id="app"', false);
        $this->get('/admin')->assertOk()->assertSee('id="app"', false);
        $this->get('/privasi')->assertOk()->assertSee('id="app"', false);
        $this->get('/ketentuan')->assertOk()->assertSee('id="app"', false);
    }

    public function test_paginated_products_and_services_endpoints_return_8_per_page(): void
    {
        $this->getJson('/api/products?page=1&per_page=8')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'last_page', 'total', 'has_more'])
            ->assertJsonPath('current_page', 1)
            ->assertJsonCount(6, 'data');

        $this->getJson('/api/services?page=1&per_page=8')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'last_page', 'total', 'has_more'])
            ->assertJsonPath('current_page', 1)
            ->assertJsonCount(4, 'data');
    }

    public function test_product_detail_api_returns_product_by_slug(): void
    {
        $this->getJson('/api/products/riskpos-kasir-stok')
            ->assertOk()
            ->assertJsonPath('product.slug', 'riskpos-kasir-stok')
            ->assertJsonPath('product.name', 'RiskPOS Kasir & Stok')
            ->assertJsonStructure(['product' => ['description', 'preview', 'price', 'guides']])
            ->assertJsonCount(1, 'product.guides');
    }

    public function test_guides_endpoints_and_admin_crud(): void
    {
        $this->loginAsAdmin();
        $this->getJson('/api/guides')
            ->assertOk()
            ->assertJsonCount(4, 'guides');

        $this->getJson('/api/guides/panduan-memulai-riskpos-kasir-stok')
            ->assertOk()
            ->assertJsonPath('guide.product.code', 'PR-01');

        $productId = $this->getJson('/api/products/riskpos-kasir-stok')->json('product.id');

        $guide = $this->postJson('/api/admin/guides', [
            'product_id' => $productId,
            'title' => 'Panduan Cetak Struk RiskPOS',
            'summary' => 'Cara menghubungkan printer thermal.',
            'content' => '1. Hubungkan printer bluetooth. 2. Uji cetak.',
        ])->assertCreated()
            ->assertJsonPath('guide.slug', 'panduan-cetak-struk-riskpos');

        $guideId = $guide->json('guide.id');

        $this->putJson("/api/admin/guides/{$guideId}", [
            'product_id' => $productId,
            'title' => 'Panduan Printer Thermal RiskPOS',
            'slug' => 'panduan-printer-riskpos',
            'summary' => 'Setup printer 58mm dan 80mm.',
            'content' => '1. Pilih ukuran kertas. 2. Simpan pengaturan.',
        ])->assertOk()
            ->assertJsonPath('guide.slug', 'panduan-printer-riskpos');

        $this->patchJson("/api/admin/guides/{$guideId}/toggle")
            ->assertOk()
            ->assertJsonPath('guide.is_active', false);

        $this->deleteJson("/api/admin/guides/{$guideId}")->assertOk();
    }

    public function test_home_api_and_sync_version_return_seeded_indonesian_data(): void
    {
        $response = $this->getJson('/api/home');

        $response->assertOk()
            ->assertJsonCount(6, 'products')
            ->assertJsonCount(4, 'onlineServices')
            ->assertJsonCount(3, 'reviews')
            ->assertJsonCount(4, 'faqs')
            ->assertJsonPath('settings.brandName', 'Projekrisk');

        $this->getJson('/api/sync-version')
            ->assertOk()
            ->assertJsonStructure(['version']);
    }

    public function test_public_order_creation_updates_sync_version(): void
    {
        $before = $this->getJson('/api/sync-version')->json('version');

        $this->postJson('/api/orders', [
            'client' => 'Budi Santoso (Toko Abadi)',
            'product' => 'RiskPOS Kasir & Stok',
            'price' => 'Rp 1.800.000',
            'notes' => 'Butuh 2 cabang',
        ])->assertCreated();

        $after = $this->getJson('/api/sync-version')->json('version');
        $this->assertNotEquals($before, $after);
    }

    public function test_admin_can_crud_order(): void
    {
        $this->loginAsAdmin();
        $create = $this->postJson('/api/admin/orders', [
            'client' => 'Toko Maju Jaya',
            'product' => 'RiskPOS Kasir & Stok',
            'price' => 'Rp 2.500.000',
            'status' => 'Baru',
        ]);

        $create->assertCreated()
            ->assertJsonPath('order.client', 'Toko Maju Jaya')
            ->assertJsonPath('order.status', 'Baru');

        $orderDbId = $create->json('order.dbId');

        $this->putJson("/api/admin/orders/{$orderDbId}", [
            'client' => 'Toko Maju Sejahtera',
            'product' => 'RiskStock Gudang',
            'price' => 'Rp 3.000.000',
            'status' => 'Proses',
        ])->assertOk()
            ->assertJsonPath('order.client', 'Toko Maju Sejahtera')
            ->assertJsonPath('order.status', 'Proses');

        $this->patchJson("/api/admin/orders/{$orderDbId}/status")
            ->assertOk()
            ->assertJsonPath('order.status', 'Selesai');

        $this->deleteJson("/api/admin/orders/{$orderDbId}")
            ->assertOk();
    }

    public function test_admin_can_crud_product(): void
    {
        $this->loginAsAdmin();
        $create = $this->postJson('/api/admin/products', [
            'name' => 'RiskHR Payroll',
            'price' => 'Rp 2.500.000',
            'badge' => 'TERBARU',
            'tagline' => 'Penggajian dan slip gaji otomatis.',
        ]);

        $create->assertCreated()
            ->assertJsonPath('product.name', 'RiskHR Payroll');

        $productDbId = $create->json('product.dbId');

        $this->putJson("/api/admin/products/{$productDbId}", [
            'name' => 'RiskHR Enterprise',
            'slug' => 'riskhr-custom-slug',
            'category' => 'Aplikasi SDM',
            'price' => 'Rp 3.500.000',
            'original_price' => 'Rp 4.000.000',
            'badge' => 'PRE-ORDER',
            'tagline' => 'Penggajian dan manajemen SDM lengkap.',
            'description' => 'Deskripsi lengkap RiskHR Enterprise.',
            'devices' => 'Web & Mobile',
            'scope' => 'Kustom penuh',
            'support' => 'Pendampingan 3 bulan',
            'preview' => [
                'https://example.com/1.jpg',
                'https://example.com/2.jpg',
            ],
        ])->assertOk()
            ->assertJsonPath('product.name', 'RiskHR Enterprise')
            ->assertJsonPath('product.slug', 'riskhr-custom-slug')
            ->assertJsonPath('product.category', 'Aplikasi SDM')
            ->assertJsonPath('product.badge', 'PRE-ORDER')
            ->assertJsonPath('product.devices', 'Web & Mobile')
            ->assertJsonCount(2, 'product.preview');

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('categories.0', 'Aplikasi SDM');

        $this->deleteJson("/api/admin/products/{$productDbId}")
            ->assertOk();
    }

    public function test_admin_can_upload_product_image(): void
    {
        $this->loginAsAdmin();
        Storage::fake('public');

        $file = UploadedFile::fake()->image('produk-test.jpg', 600, 600);

        $response = $this->post('/api/admin/upload-image', [
            'image' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonStructure(['url', 'message']);

        $relativePath = ltrim(str_replace('/storage/', '', $response->json('url')), '/');
        Storage::disk('public')->assertExists($relativePath);
    }

    public function test_admin_can_crud_services_reviews_faqs_and_settings(): void
    {
        $this->loginAsAdmin();

        $srv = $this->postJson('/api/admin/services', [
            'name' => 'RiskInvoice',
            'type' => 'Gratis',
            'url' => 'https://invoice.projekrisk.id',
            'tagline' => 'Buat invoice cepat di browser.',
        ])->assertCreated();
        $srvId = $srv->json('service.id');

        $this->putJson("/api/admin/services/{$srvId}", [
            'name' => 'RiskInvoice Pro',
            'type' => 'Berlangganan',
            'tagline' => 'Manajemen invoice dan tagihan rutin.',
        ])->assertOk()->assertJsonPath('service.name', 'RiskInvoice Pro');

        $this->patchJson("/api/admin/services/{$srvId}/toggle")
            ->assertOk()
            ->assertJsonPath('service.active', false);

        $this->deleteJson("/api/admin/services/{$srvId}")->assertOk();

        $rev = $this->postJson('/api/admin/reviews', [
            'author_name' => 'Siti Aminah',
            'author_role' => 'Pemilik Apotek Sehat',
            'rating' => 5,
            'content' => 'Sangat membantu pencatatan obat.',
        ])->assertCreated();
        $revId = $rev->json('review.id');

        $this->putJson("/api/admin/reviews/{$revId}", [
            'author_name' => 'Siti Aminah',
            'author_role' => 'Owner Apotek Sehat',
            'rating' => 5,
            'content' => 'Sangat membantu pencatatan obat harian.',
        ])->assertOk()->assertJsonPath('review.author_role', 'Owner Apotek Sehat');

        $this->patchJson("/api/admin/reviews/{$revId}/toggle")
            ->assertOk()
            ->assertJsonPath('review.is_active', false);

        $this->deleteJson("/api/admin/reviews/{$revId}")->assertOk();

        $faq = $this->postJson('/api/admin/faqs', [
            'question' => 'Apakah bisa instalasi di server lokal?',
            'answer' => 'Ya, bisa diinstal di server lokal maupun cloud.',
        ])->assertCreated();
        $faqId = $faq->json('faq.id');

        $this->putJson("/api/admin/faqs/{$faqId}", [
            'question' => 'Apakah bisa instalasi on-premise?',
            'answer' => 'Ya, mendukung on-premise maupun cloud.',
        ])->assertOk()->assertJsonPath('faq.question', 'Apakah bisa instalasi on-premise?');

        $this->patchJson("/api/admin/faqs/{$faqId}/toggle")
            ->assertOk()
            ->assertJsonPath('faq.is_active', false);

        $this->deleteJson("/api/admin/faqs/{$faqId}")->assertOk();

        $this->putJson('/api/admin/settings', [
            'brandName' => 'Projekrisk Studio',
            'whatsappNumber' => '628111222333',
            'officialEmail' => 'halo@projekrisk.id',
            'acceptCustomOrders' => true,
        ])->assertOk();

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonPath('settings.brandName', 'Projekrisk Studio');
    }

    public function test_admin_can_update_password(): void
    {
        $this->loginAsAdmin();
        $this->putJson('/api/admin/password', [
            'current_password' => 'salah123',
            'password' => 'rahasia99',
            'password_confirmation' => 'rahasia99',
        ])->assertStatus(422);

        $this->putJson('/api/admin/password', [
            'current_password' => 'admin123',
            'password' => 'rahasia99',
            'password_confirmation' => 'rahasia99',
        ])->assertOk()->assertJsonPath('hasCustomPassword', true);

        $this->putJson('/api/admin/password', [
            'current_password' => 'rahasia99',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertOk();
    }

    public function test_user_can_register_activate_via_email_login_order_and_pay_in_dashboard(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', [
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertCreated()
            ->assertJsonPath('requiresVerification', true)
            ->assertJsonPath('email', 'andi@example.com');

        $user = User::where('email', 'andi@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, AccountActivationNotification::class);

        $this->postJson('/api/auth/login', [
            'email' => 'andi@example.com',
            'password' => 'secret123',
        ])->assertStatus(403)->assertJsonPath('requiresVerification', true);

        $this->postJson('/api/auth/resend-verification', [
            'email' => 'andi@example.com',
        ])->assertOk();

        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addHours(24),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );
        $this->get($verifyUrl)->assertRedirect('/dasbor?verified=1');

        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.name', 'Andi Wijaya');

        $orderRes = $this->postJson('/api/orders', [
            'client' => 'Andi Wijaya',
            'product' => 'RiskPOS Kasir & Stok',
            'price' => 'Rp 1.500.000',
            'notes' => 'Order dari keranjang',
        ])->assertCreated();

        $dbOrderId = $orderRes->json('order.dbId');
        $this->assertNotNull($dbOrderId);

        $this->getJson('/api/user/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.totalOrders', 1)
            ->assertJsonPath('stats.pendingPayments', 1);

        $this->postJson("/api/user/orders/{$dbOrderId}/pay", [
            'payment_method' => 'QRIS',
        ])->assertOk()
            ->assertJsonPath('order.paymentStatus', 'Lunas')
            ->assertJsonPath('order.paymentMethod', 'QRIS');

        $this->getJson('/api/user/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.paidOrders', 1)
            ->assertJsonPath('stats.pendingPayments', 0)
            ->assertJsonCount(1, 'payments');

        $this->postJson('/api/auth/logout')->assertOk();
        $this->getJson('/api/user/dashboard')->assertStatus(401);

        $this->postJson('/api/auth/login', [
            'email' => 'andi@example.com',
            'password' => 'secret123',
        ])->assertOk()->assertJsonPath('user.email', 'andi@example.com');
    }

    public function test_user_can_request_forgot_password_and_reset_password(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Budi Reset',
            'email' => 'budi@example.com',
            'password' => 'awal1234',
        ]);
        $user->markEmailAsVerified();

        $this->postJson('/api/auth/forgot-password', [
            'email' => 'tidakada@example.com',
        ])->assertStatus(422);

        $this->postJson('/api/auth/forgot-password', [
            'email' => 'budi@example.com',
        ])->assertOk();

        $capturedToken = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use (&$capturedToken, $user) {
            $mail = $notification->toMail($user);
            parse_str((string) parse_url($mail->actionUrl, PHP_URL_QUERY), $query);
            $capturedToken = $query['token'] ?? null;
            return !empty($capturedToken);
        });

        $this->postJson('/api/auth/reset-password', [
            'token' => $capturedToken,
            'email' => 'budi@example.com',
            'password' => 'baru9876',
            'password_confirmation' => 'baru9876',
        ])->assertOk();

        $this->postJson('/api/auth/login', [
            'email' => 'budi@example.com',
            'password' => 'baru9876',
        ])->assertOk()->assertJsonPath('user.email', 'budi@example.com');
    }

    public function test_admin_can_list_verify_and_delete_members(): void
    {
        $this->loginAsAdmin();
        $member = User::create([
            'name' => 'Member Baru',
            'email' => 'member@example.com',
            'role' => 'user',
            'password' => 'pass1234',
        ]);

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('members.0.email', 'member@example.com')
            ->assertJsonPath('members.0.isVerified', false);

        $this->patchJson("/api/admin/members/{$member->id}/verify")
            ->assertOk()
            ->assertJsonPath('member.isVerified', true);

        $this->deleteJson("/api/admin/members/{$member->id}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $member->id]);
    }

    public function test_admin_can_manage_payment_accounts_and_toggle_order_payment(): void
    {
        $this->loginAsAdmin();
        $accRes = $this->postJson('/api/admin/payment-accounts', [
            'bank_name' => 'Bank BRI',
            'account_number' => '555666777888',
            'account_holder' => 'Projekrisk Studio',
        ])->assertCreated()->assertJsonPath('account.bank_name', 'Bank BRI');

        $accId = $accRes->json('account.id');

        $this->putJson("/api/admin/payment-accounts/{$accId}", [
            'bank_name' => 'Bank BRI Syariah',
            'account_number' => '555666777999',
            'account_holder' => 'Projekrisk Studio',
        ])->assertOk();

        $this->patchJson("/api/admin/payment-accounts/{$accId}/toggle")->assertOk();
        $this->deleteJson("/api/admin/payment-accounts/{$accId}")->assertOk();

        $order = $this->postJson('/api/admin/orders', [
            'client' => 'PT Uji Transaksi',
            'product' => 'RiskPOS Kasir & Stok',
            'price' => 'Rp 1.500.000',
            'status' => 'Baru',
        ])->assertCreated();

        $orderId = $order->json('order.dbId');
        $this->patchJson("/api/admin/orders/{$orderId}/payment")
            ->assertOk()
            ->assertJsonPath('order.paymentStatus', 'Lunas');
    }

    public function test_user_can_download_product_app_file_after_payment_is_validated(): void
    {
        $this->loginAsAdmin();
        Storage::fake('local');

        $appFile = UploadedFile::fake()->create('riskpos-v1.zip', 256, 'application/zip');
        $uploadRes = $this->post('/api/admin/upload-app-file', [
            'file' => $appFile,
        ])->assertCreated()->assertJsonPath('name', 'riskpos-v1.zip');

        $prodRes = $this->postJson('/api/admin/products', [
            'name' => 'RiskDownload App',
            'price' => 'Rp 900.000',
            'tagline' => 'Aplikasi siap unduh.',
            'app_file_path' => $uploadRes->json('path'),
            'app_file_name' => $uploadRes->json('name'),
        ])->assertCreated();
        $productId = $prodRes->json('product.dbId');

        $user = User::create([
            'name' => 'Pembeli Unduh',
            'email' => 'pembeli@example.com',
            'password' => 'pass1234',
        ]);
        $user->markEmailAsVerified();
        $this->actingAs($user);

        $orderRes = $this->postJson('/api/orders', [
            'client' => 'Pembeli Unduh',
            'product' => 'RiskDownload App',
            'price' => 'Rp 900.000',
        ])->assertCreated();
        $orderId = $orderRes->json('order.dbId');
        $orderModel = \App\Models\Order::findOrFail($orderId);
        $productModel = \App\Models\Product::findOrFail($productId);

        $this->get("/api/user/download/{$orderModel->download_token}/{$productModel->download_code}")
            ->assertStatus(403);

        $this->postJson("/api/user/orders/{$orderId}/pay", [
            'payment_method' => 'QRIS',
        ])->assertOk();

        $dashRes = $this->getJson('/api/user/dashboard')
            ->assertOk()
            ->assertJsonPath('orders.0.downloadableFiles.0.fileName', 'riskpos-v1.zip');

        $downloadUrl = $dashRes->json('orders.0.downloadableFiles.0.downloadUrl');
        $this->assertStringStartsWith('/api/user/download/', $downloadUrl);

        $this->get($downloadUrl)->assertOk();
    }

    public function test_checkout_unique_code_invoice_proof_upload_and_admin_validation(): void
    {
        Storage::fake('public');

        $user = User::create([
            'name' => 'Sari Pembeli',
            'email' => 'sari@example.com',
            'password' => 'pass1234',
        ]);
        $user->markEmailAsVerified();
        $this->actingAs($user);

        $orderRes = $this->postJson('/api/orders', [
            'client' => 'Sari Pembeli',
            'product' => 'RiskPOS Kasir & Stok',
            'price' => 'Rp 1.500.000',
            'price_numeric' => 1500000,
            'unique_code' => 347,
            'payment_method' => 'Bank BCA',
            'payment_account_bank' => 'Bank BCA',
            'payment_account_number' => '1234567890',
            'payment_account_holder' => 'PT Projekrisk Digital Studio',
        ])->assertCreated()
            ->assertJsonPath('order.uniqueCode', 347)
            ->assertJsonPath('order.totalAmount', 1500347)
            ->assertJsonPath('order.totalAmountFormatted', 'Rp 1.500.347');

        $code = $orderRes->json('code');
        $invoiceCode = $orderRes->json('invoiceCode');
        $orderId = $orderRes->json('order.dbId');
        $this->assertNotEmpty($invoiceCode);

        $this->getJson("/api/user/orders/{$invoiceCode}")
            ->assertOk()
            ->assertJsonPath('order.id', $code)
            ->assertJsonPath('order.paymentAccountBank', 'Bank BCA')
            ->assertJsonPath('order.paymentStatus', 'Menunggu Pembayaran');

        $proofFile = UploadedFile::fake()->image('bukti-transfer.jpg');
        $this->post("/api/user/orders/{$orderId}/proof", [
            'proof' => $proofFile,
        ])->assertOk()
            ->assertJsonPath('order.paymentStatus', 'Menunggu Verifikasi');

        $this->loginAsAdmin();
        $this->patchJson("/api/admin/orders/{$orderId}/payment")
            ->assertOk()
            ->assertJsonPath('order.paymentStatus', 'Lunas');

        $this->actingAs($user);
        $this->getJson("/api/user/orders/{$invoiceCode}")
            ->assertOk()
            ->assertJsonPath('order.paymentStatus', 'Lunas');

        $this->get("/api/user/orders/{$invoiceCode}/invoice-pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_security_headers_and_login_rate_limiting(): void
    {
        $this->getJson('/api/home')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'brute@example.com',
                'password' => 'wrongpass',
            ])->assertStatus(422);
        }

        $this->postJson('/api/auth/login', [
            'email' => 'brute@example.com',
            'password' => 'wrongpass',
        ])->assertStatus(429);
    }

    public function test_non_admin_user_and_guest_cannot_access_admin_endpoints(): void
    {
        $this->getJson('/api/admin/dashboard')->assertStatus(401);

        $user = User::create([
            'name' => 'Pengguna Biasa',
            'email' => 'biasa@example.com',
            'role' => 'user',
            'password' => 'pass1234',
        ]);
        $user->markEmailAsVerified();
        $this->actingAs($user);

        $this->getJson('/api/admin/dashboard')->assertStatus(403);
        $this->postJson('/api/admin/orders', [
            'client' => 'Test',
            'product' => 'Test',
            'price' => 'Rp 100.000',
            'status' => 'Baru',
        ])->assertStatus(403);
    }

    public function test_seo_meta_tags_favicons_and_sitemap_xml(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('og:image', false)
            ->assertSee('images/og-projekrisk.png', false)
            ->assertSee('geo.region', false)
            ->assertSee('favicon.svg', false)
            ->assertSee('application/ld+json', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('content-type', 'application/xml; charset=UTF-8')
            ->assertSee('/produk/riskpos-kasir-stok', false);
    }
}
