<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserDashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
        }

        $orders = $user->orders()
            ->orderByDesc('ordered_at')
            ->orderByDesc('id')
            ->get();

        $formattedOrders = $orders->map(fn (Order $o) => $this->formatOrder($o))->values();
        $paidOrders = $orders->where('payment_status', 'Lunas');
        $totalSpent = (int) $paidOrders->sum(fn (Order $o) => $o->total_amount > 0 ? $o->total_amount : $o->price_numeric);

        $rawAccounts = Setting::where('key', 'payment_accounts')->value('value');
        $accounts = $rawAccounts ? json_decode($rawAccounts, true) : [
            [
                'id' => 'bca-default',
                'bank_name' => 'Bank BCA',
                'account_number' => '1234567890',
                'account_holder' => 'PT Projekrisk Digital Studio',
                'is_active' => true,
            ],
            [
                'id' => 'mandiri-default',
                'bank_name' => 'Bank Mandiri',
                'account_number' => '9876543210',
                'account_holder' => 'PT Projekrisk Digital Studio',
                'is_active' => true,
            ],
        ];
        $activeAccounts = array_values(array_filter(is_array($accounts) ? $accounts : [], fn ($a) => $a['is_active'] ?? true));

        return response()->json([
            'orders' => $formattedOrders,
            'payments' => $formattedOrders->filter(fn ($o) => !empty($o['paymentMethod']) || $o['paymentStatus'] === 'Lunas')->values(),
            'paymentAccounts' => $activeAccounts,
            'stats' => [
                'totalOrders' => $orders->count(),
                'paidOrders' => $paidOrders->count(),
                'pendingPayments' => $orders->where('payment_status', '!=', 'Lunas')->count(),
                'totalSpentFormatted' => 'Rp ' . number_format($totalSpent, 0, ',', '.'),
            ],
        ]);
    }

    public function pay(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
        }

        if ((int) $order->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke pesanan ini.'], 403);
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'max:120'],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
        ]);

        if ($order->payment_status === 'Lunas') {
            return response()->json([
                'message' => 'Pesanan ini sudah lunas.',
                'order' => $this->formatOrder($order),
            ]);
        }

        $nowJakarta = Carbon::now('Asia/Jakarta');
        $order->forceFill([
            'payment_status' => 'Lunas',
            'payment_method' => $validated['payment_method'],
            'payment_reference' => 'PAY-' . strtoupper(Str::random(8)),
            'paid_at' => $nowJakarta,
            'active_until' => ($order->duration_days ?? 0) > 0 ? $nowJakarta->copy()->addDays((int) $order->duration_days) : null,
            'status' => $order->status === 'Baru' ? 'Proses' : $order->status,
        ])->save();

        Setting::updateOrCreate(
            ['key' => 'data_version'],
            ['value' => (string) now()->format('Uv')]
        );

        return response()->json([
            'message' => 'Pembayaran berhasil dikonfirmasi!',
            'order' => $this->formatOrder($order->fresh()),
        ]);
    }

    public function showOrder(Request $request, string $code): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
        }

        $order = Order::query()
            ->where('download_token', $code)
            ->orWhere('code', $code)
            ->first();
        if (!$order) {
            return response()->json(['message' => 'Invoice pesanan tidak ditemukan.'], 404);
        }

        if ((int) $order->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke invoice ini.'], 403);
        }

        $settings = Setting::getAllMap();

        return response()->json([
            'order' => $this->formatOrder($order),
            'settings' => [
                'brandName' => $settings['brand_name'] ?? 'Projekrisk',
                'whatsappNumber' => $settings['whatsapp_number'] ?? '6281234567890',
                'officialEmail' => $settings['official_email'] ?? 'admin@projekrisk.id',
            ],
        ]);
    }

    public function downloadInvoicePdf(Request $request, string $code)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
        }

        $order = Order::query()
            ->where('download_token', $code)
            ->orWhere('code', $code)
            ->first();
        if (!$order) {
            return response()->json(['message' => 'Invoice pesanan tidak ditemukan.'], 404);
        }

        if ((int) $order->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke invoice ini.'], 403);
        }

        $settings = Setting::getAllMap();
        $brandName = $settings['brand_name'] ?? 'Projekrisk';
        $officialEmail = $settings['official_email'] ?? 'admin@projekrisk.id';
        $websiteUrl = rtrim($request->getSchemeAndHttpHost() ?: config('app.url', 'https://projekrisk.id'), '/');

        $pdf = Pdf::loadView('invoice-pdf', [
            'order' => $order,
            'user' => $user,
            'brandName' => $brandName,
            'officialEmail' => $officialEmail,
            'websiteUrl' => $websiteUrl,
        ])->setPaper([0, 0, 360, 504], 'portrait');

        $fontMetrics = $pdf->getDomPDF()->getFontMetrics();
        $fontMetrics->registerFont(['family' => 'DM Serif Display', 'style' => 'normal', 'weight' => 'normal'], storage_path('fonts/DMSerifDisplay-Regular.ttf'));
        $fontMetrics->registerFont(['family' => 'Inter', 'style' => 'normal', 'weight' => 'normal'], storage_path('fonts/Inter-Regular.ttf'));
        $fontMetrics->registerFont(['family' => 'Inter', 'style' => 'normal', 'weight' => '600'], storage_path('fonts/Inter-SemiBold.ttf'));
        $fontMetrics->registerFont(['family' => 'Inter', 'style' => 'normal', 'weight' => '700'], storage_path('fonts/Inter-Bold.ttf'));

        return $pdf->download("Invoice-{$order->code}.pdf");
    }

    public function uploadProof(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
        }

        if ((int) $order->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke pesanan ini.'], 403);
        }

        $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ], [
            'proof.required' => 'Bukti pembayaran wajib dipilih.',
            'proof.image' => 'Bukti pembayaran harus berupa file gambar.',
            'proof.mimes' => 'Format gambar harus JPG, JPEG, PNG, WEBP, atau GIF.',
            'proof.max' => 'Ukuran file bukti maksimal 5 MB.',
        ]);

        $path = $request->file('proof')->store('payment-proofs', 'public');

        $order->forceFill([
            'payment_proof_path' => '/storage/' . $path,
            'payment_proof_uploaded_at' => Carbon::now('Asia/Jakarta'),
            'payment_status' => $order->payment_status === 'Lunas' ? 'Lunas' : 'Menunggu Verifikasi',
            'payment_reference' => $order->payment_reference ?: 'PAY-' . strtoupper(Str::random(8)),
        ])->save();

        Setting::updateOrCreate(
            ['key' => 'data_version'],
            ['value' => (string) now()->format('Uv')]
        );

        return response()->json([
            'message' => 'Bukti pembayaran berhasil diunggah. Menunggu validasi admin.',
            'order' => $this->formatOrder($order->fresh()),
        ]);
    }

    public function submitReview(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'author_role' => ['nullable', 'string', 'max:150'],
            'content' => ['required', 'string', 'min:5', 'max:250'],
        ], [
            'product_id.required' => 'Produk wajib dipilih.',
            'rating.required' => 'Rating wajib dipilih.',
            'content.required' => 'Ulasan tidak boleh kosong.',
            'content.min' => 'Ulasan minimal 5 karakter.',
            'content.max' => 'Ulasan maksimal 250 karakter.',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        if (Review::query()->where('user_id', $user->id)->where('product_id', $product->id)->exists()) {
            return response()->json([
                'message' => 'Anda sudah memberikan ulasan untuk produk ini (maksimal 1 kali).',
            ], 422);
        }

        $paidOrders = Order::query()
            ->where('user_id', $user->id)
            ->where('payment_status', 'Lunas')
            ->when(!empty($validated['order_id']), fn ($q) => $q->where('id', $validated['order_id']))
            ->orderByDesc('id')
            ->get();

        $matchedOrder = $paidOrders->first(function (Order $order) use ($product) {
            return stripos((string) $order->product, $product->name) !== false;
        });

        if (!$matchedOrder) {
            return response()->json([
                'message' => 'Anda hanya dapat mengulas produk yang sudah dibeli dan lunas.',
            ], 403);
        }

        $review = Review::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'order_id' => $matchedOrder->id,
            'author_name' => $user->name,
            'author_role' => !empty($validated['author_role']) ? trim($validated['author_role']) : 'Pembeli Terverifikasi',
            'rating' => (int) $validated['rating'],
            'content' => trim($validated['content']),
            'is_active' => false,
            'sort_order' => 0,
        ]);

        Setting::updateOrCreate(
            ['key' => 'data_version'],
            ['value' => (string) now()->format('Uv')]
        );

        return response()->json([
            'message' => 'Ulasan berhasil dikirim dan menunggu persetujuan admin sebelum dipublikasikan.',
            'review' => [
                'id' => $review->id,
                'rating' => $review->rating,
                'content' => $review->content,
                'authorRole' => $review->author_role,
                'isActive' => false,
                'statusLabel' => 'Menunggu Persetujuan',
            ],
        ], 201);
    }

    public function downloadOrderFile(Request $request, string $downloadToken, string $downloadCode)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
        }

        $order = Order::query()->where('download_token', $downloadToken)->first();
        $product = Product::query()->where('download_code', $downloadCode)->first();
        if (!$order || !$product) {
            return response()->json(['message' => 'Tautan unduhan tidak ditemukan.'], 404);
        }

        if ((int) $order->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke pesanan ini.'], 403);
        }

        if (($order->payment_status ?? 'Belum Dibayar') !== 'Lunas') {
            return response()->json(['message' => 'Pembayaran belum divalidasi (Lunas).'], 403);
        }

        $matchesOrder = Str::contains(Str::lower($order->product), Str::lower($product->name));
        if (!$matchesOrder || empty($product->app_file_path)) {
            return response()->json(['message' => 'File aplikasi tidak tersedia untuk pesanan ini.'], 404);
        }

        if (!Storage::disk('local')->exists($product->app_file_path)) {
            return response()->json(['message' => 'File aplikasi tidak ditemukan di server.'], 404);
        }

        $downloadName = $product->app_file_name ?: basename($product->app_file_path);

        return Storage::disk('local')->download($product->app_file_path, $downloadName);
    }

    private function formatOrder(Order $o): array
    {
        if (empty($o->download_token)) {
            $o->forceFill(['download_token' => Str::random(24)])->save();
        }

        $matchingProducts = Product::query()
            ->whereNotNull('app_file_path')
            ->where('app_file_path', '!=', '')
            ->get()
            ->filter(fn (Product $p) => Str::contains(Str::lower($o->product), Str::lower($p->name)))
            ->values();

        $isPaid = ($o->payment_status ?? 'Belum Dibayar') === 'Lunas';
        $downloadableFiles = $isPaid
            ? $matchingProducts->map(function (Product $p) use ($o) {
                if (empty($p->download_code)) {
                    $p->forceFill(['download_code' => Str::random(20)])->save();
                }

                return [
                    'productId' => $p->id,
                    'productName' => $p->name,
                    'fileName' => $p->app_file_name ?: basename($p->app_file_path),
                    'downloadUrl' => "/api/user/download/{$o->download_token}/{$p->download_code}",
                ];
            })->values()->all()
            : [];

        $existingReviews = $isPaid && $o->user_id && $matchingProducts->isNotEmpty()
            ? Review::query()
                ->where('user_id', $o->user_id)
                ->whereIn('product_id', $matchingProducts->pluck('id'))
                ->get()
                ->keyBy('product_id')
            : collect();

        $reviewableProducts = $isPaid
            ? $matchingProducts->map(function (Product $p) use ($existingReviews) {
                $rev = $existingReviews->get($p->id);
                return [
                    'productId' => $p->id,
                    'productName' => $p->name,
                    'productSlug' => $p->slug,
                    'reviewed' => (bool) $rev,
                    'reviewStatus' => $rev ? ($rev->is_active ? 'Dipublikasikan' : 'Menunggu Persetujuan') : null,
                ];
            })->values()->all()
            : [];

        return [
            'dbId' => $o->id,
            'id' => $o->code,
            'invoiceCode' => $o->download_token,
            'client' => $o->client,
            'product' => $o->product,
            'price' => $o->price,
            'priceNumeric' => $o->price_numeric,
            'durationLabel' => $o->duration_label,
            'durationDays' => $o->duration_days,
            'activeUntil' => $o->formatted_active_until,
            'uniqueCode' => (int) ($o->unique_code ?? 0),
            'totalAmount' => (int) ($o->total_amount > 0 ? $o->total_amount : $o->price_numeric),
            'totalAmountFormatted' => $o->total_amount_formatted,
            'status' => $o->status,
            'paymentStatus' => $o->payment_status ?? 'Menunggu Pembayaran',
            'paymentMethod' => $o->payment_method,
            'paymentAccountBank' => $o->payment_account_bank,
            'paymentAccountNumber' => $o->payment_account_number,
            'paymentAccountHolder' => $o->payment_account_holder,
            'paymentReference' => $o->payment_reference,
            'paymentProofUrl' => $o->payment_proof_path,
            'paymentProofUploadedAt' => $o->payment_proof_uploaded_at
                ? $o->payment_proof_uploaded_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i')
                : null,
            'paidAt' => $o->formatted_paid_at,
            'date' => $o->formatted_date,
            'notes' => $o->notes,
            'hasAppFile' => $matchingProducts->isNotEmpty(),
            'downloadableFiles' => $downloadableFiles,
            'reviewableProducts' => $reviewableProducts,
        ];
    }
}
