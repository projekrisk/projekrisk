<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Guide;
use App\Models\OnlineService;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function index(): JsonResponse
    {
        $orders = Order::query()
            ->orderByDesc('ordered_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Order $o) => $this->formatOrder($o));

        $products = Product::query()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Product $p) => $this->formatProduct($p));

        $services = OnlineService::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (OnlineService $s) => $this->formatService($s));

        $reviews = Review::query()
            ->with('product:id,name,slug')
            ->orderBy('is_active')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Review $r) => [
                'id' => $r->id,
                'user_id' => $r->user_id,
                'product_id' => $r->product_id,
                'productName' => $r->product?->name,
                'productSlug' => $r->product?->slug,
                'author_name' => $r->author_name,
                'author_role' => $r->author_role,
                'rating' => $r->rating,
                'content' => $r->content,
                'is_active' => (bool) $r->is_active,
                'sort_order' => $r->sort_order,
                'isCustomerReview' => !is_null($r->user_id),
            ]);

        $faqs = Faq::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $guides = Guide::query()
            ->with('product:id,code,name,slug')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Guide $g) => $this->formatGuide($g));

        $members = User::query()
            ->where(function ($q) {
                $q->where('role', '!=', 'admin')->orWhereNull('role');
            })
            ->withCount('orders')
            ->orderByDesc('id')
            ->get()
            ->map(fn (User $u) => $this->formatMember($u));

        $settings = Setting::getAllMap();
        $totalRevenue = Order::query()->sum('price_numeric');
        $categories = Product::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values();

        return response()->json([
            'version' => $settings['data_version'] ?? '1',
            'orders' => $orders,
            'products' => $products,
            'categories' => $categories,
            'onlineServices' => $services,
            'reviews' => $reviews,
            'faqs' => $faqs,
            'guides' => $guides,
            'members' => $members,
            'paymentAccounts' => $this->getPaymentAccountsList($settings['payment_accounts'] ?? null),
            'settings' => [
                'brandName' => $settings['brand_name'] ?? 'Projekrisk',
                'whatsappNumber' => $settings['whatsapp_number'] ?? '6281234567890',
                'officialEmail' => $settings['official_email'] ?? 'admin@projekrisk.id',
                'acceptCustomOrders' => ($settings['accept_custom_orders'] ?? '1') === '1',
                'hasCustomPassword' => !empty($settings['admin_password_hash']),
            ],
            'stats' => [
                'revenueFormatted' => $this->formatShortRupiah($totalRevenue),
                'currentMonthLabel' => Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('F Y'),
            ],
        ]);
    }

    public function storeOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client' => ['required', 'string', 'max:255'],
            'product' => ['required', 'string', 'max:255'],
            'price' => ['required', 'string', 'max:60'],
            'status' => ['required', 'in:Baru,Proses,Selesai'],
            'notes' => ['nullable', 'string'],
        ]);

        $lastId = Order::query()->max('id') ?? 0;
        $code = 'ORD-' . (201 + $lastId);
        while (Order::query()->where('code', $code)->exists()) {
            $lastId++;
            $code = 'ORD-' . (201 + $lastId);
        }

        $numeric = (int) preg_replace('/\D+/', '', $validated['price']);

        $order = Order::create([
            'code' => $code,
            'client' => $validated['client'],
            'product' => $validated['product'],
            'price' => $validated['price'],
            'price_numeric' => $numeric,
            'status' => $validated['status'],
            'ordered_at' => Carbon::now('Asia/Jakarta'),
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->bumpVersion();

        return response()->json([
            'message' => "Pesanan {$order->code} berhasil dicatat",
            'order' => $this->formatOrder($order),
        ], 201);
    }

    public function updateOrder(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'client' => ['required', 'string', 'max:255'],
            'product' => ['required', 'string', 'max:255'],
            'price' => ['required', 'string', 'max:60'],
            'status' => ['required', 'in:Baru,Proses,Selesai'],
            'notes' => ['nullable', 'string'],
        ]);

        $numeric = (int) preg_replace('/\D+/', '', $validated['price']);

        $order->update([
            'client' => $validated['client'],
            'product' => $validated['product'],
            'price' => $validated['price'],
            'price_numeric' => $numeric,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->bumpVersion();

        return response()->json([
            'message' => "Pesanan {$order->code} berhasil diperbarui",
            'order' => $this->formatOrder($order),
        ]);
    }

    public function cycleOrderStatus(Order $order): JsonResponse
    {
        $flow = ['Baru', 'Proses', 'Selesai'];
        $currentIdx = array_search($order->status, $flow, true);
        $nextStatus = $flow[($currentIdx === false ? 0 : $currentIdx + 1) % count($flow)];

        $order->update(['status' => $nextStatus]);
        $this->bumpVersion();

        return response()->json([
            'message' => "Status {$order->code} diubah ke {$order->status}",
            'order' => $this->formatOrder($order),
        ]);
    }

    public function destroyOrder(Order $order): JsonResponse
    {
        $code = $order->code;
        $order->delete();
        $this->bumpVersion();

        return response()->json([
            'message' => "Pesanan {$code} dihapus",
        ]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'price' => ['required', 'string', 'max:60'],
            'badge' => ['nullable', 'string', 'max:30'],
            'tagline' => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'devices' => ['nullable', 'string', 'max:150'],
            'scope' => ['nullable', 'string', 'max:150'],
            'support' => ['nullable', 'string', 'max:150'],
            'thumbnail' => ['nullable', 'string', 'max:500'],
            'preview' => ['nullable', 'array'],
            'preview.*' => ['nullable', 'string', 'max:500'],
            'original_price' => ['nullable', 'string', 'max:60'],
            'duration_label' => ['nullable', 'string', 'max:60'],
            'duration_days' => ['nullable', 'integer', 'min:0', 'max:36500'],
            'app_file_path' => ['nullable', 'string', 'max:500'],
            'app_file_name' => ['nullable', 'string', 'max:255'],
        ]);

        $count = Product::query()->count() + 1;
        $code = sprintf('PR-%02d', $count);
        while (Product::query()->where('code', $code)->exists()) {
            $count++;
            $code = sprintf('PR-%02d', $count);
        }

        $slug = $this->uniqueProductSlug(!empty($validated['slug']) ? $validated['slug'] : $validated['name']);

        $thumbnail = !empty($validated['thumbnail'])
            ? $validated['thumbnail']
            : 'https://images.pexels.com/photos/3184465/pexels-photo-3184465.jpeg?auto=compress&cs=tinysrgb&w=400';

        $previewList = array_values(array_filter($validated['preview'] ?? [], fn ($u) => !empty($u)));
        if (empty($previewList)) {
            $previewList = [$thumbnail];
        }

        $product = Product::create([
            'code' => $code,
            'slug' => $slug,
            'name' => $validated['name'],
            'category' => !empty($validated['category']) ? trim($validated['category']) : null,
            'badge' => !empty($validated['badge']) ? $validated['badge'] : null,
            'thumbnail' => $thumbnail,
            'preview' => $previewList,
            'tagline' => $validated['tagline'],
            'description' => !empty($validated['description']) ? $validated['description'] : null,
            'devices' => !empty($validated['devices']) ? $validated['devices'] : 'Web, Desktop, & Mobile',
            'scope' => !empty($validated['scope']) ? $validated['scope'] : 'Siap pakai & kustom',
            'support' => !empty($validated['support']) ? $validated['support'] : 'Panduan & konsultasi',
            'price' => $validated['price'],
            'original_price' => !empty($validated['original_price']) ? $validated['original_price'] : null,
            'duration_label' => !empty($validated['duration_label']) ? trim($validated['duration_label']) : null,
            'duration_days' => !empty($validated['duration_days']) && (int) $validated['duration_days'] > 0 ? (int) $validated['duration_days'] : null,
            'app_file_path' => !empty($validated['app_file_path']) ? $validated['app_file_path'] : null,
            'app_file_name' => !empty($validated['app_file_name']) ? $validated['app_file_name'] : null,
            'download_code' => !empty($validated['app_file_path']) ? Str::random(20) : null,
            'sort_order' => 0,
        ]);

        $this->bumpVersion();

        return response()->json([
            'message' => 'Produk baru berhasil ditambahkan',
            'product' => $this->formatProduct($product),
        ], 201);
    }

    public function updateProduct(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'price' => ['required', 'string', 'max:60'],
            'badge' => ['nullable', 'string', 'max:30'],
            'tagline' => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'devices' => ['nullable', 'string', 'max:150'],
            'scope' => ['nullable', 'string', 'max:150'],
            'support' => ['nullable', 'string', 'max:150'],
            'thumbnail' => ['nullable', 'string', 'max:500'],
            'preview' => ['nullable', 'array'],
            'preview.*' => ['nullable', 'string', 'max:500'],
            'original_price' => ['nullable', 'string', 'max:60'],
            'duration_label' => ['nullable', 'string', 'max:60'],
            'duration_days' => ['nullable', 'integer', 'min:0', 'max:36500'],
            'app_file_path' => ['nullable', 'string', 'max:500'],
            'app_file_name' => ['nullable', 'string', 'max:255'],
        ]);

        $thumbnail = !empty($validated['thumbnail'])
            ? $validated['thumbnail']
            : $product->thumbnail;

        $previewList = array_values(array_filter($validated['preview'] ?? [], fn ($u) => !empty($u)));
        if (empty($previewList)) {
            $previewList = is_array($product->preview) && count($product->preview) > 0
                ? $product->preview
                : [$thumbnail];
            if (!empty($validated['thumbnail']) && $validated['thumbnail'] !== $product->thumbnail) {
                $previewList[0] = $thumbnail;
            }
        }

        $slugInput = !empty($validated['slug']) ? $validated['slug'] : $validated['name'];
        $slug = $this->uniqueProductSlug($slugInput, $product->id);

        $product->update([
            'slug' => $slug,
            'name' => $validated['name'],
            'category' => !empty($validated['category']) ? trim($validated['category']) : null,
            'badge' => !empty($validated['badge']) ? $validated['badge'] : null,
            'thumbnail' => $thumbnail,
            'preview' => $previewList,
            'tagline' => $validated['tagline'],
            'description' => !empty($validated['description']) ? $validated['description'] : null,
            'devices' => !empty($validated['devices']) ? $validated['devices'] : 'Web, Desktop, & Mobile',
            'scope' => !empty($validated['scope']) ? $validated['scope'] : 'Siap pakai & kustom',
            'support' => !empty($validated['support']) ? $validated['support'] : 'Panduan & konsultasi',
            'price' => $validated['price'],
            'original_price' => !empty($validated['original_price']) ? $validated['original_price'] : null,
            'duration_label' => array_key_exists('duration_label', $validated)
                ? (!empty($validated['duration_label']) ? trim($validated['duration_label']) : null)
                : $product->duration_label,
            'duration_days' => array_key_exists('duration_days', $validated)
                ? (!empty($validated['duration_days']) && (int) $validated['duration_days'] > 0 ? (int) $validated['duration_days'] : null)
                : $product->duration_days,
            'app_file_path' => array_key_exists('app_file_path', $validated)
                ? (!empty($validated['app_file_path']) ? $validated['app_file_path'] : null)
                : $product->app_file_path,
            'app_file_name' => array_key_exists('app_file_name', $validated)
                ? (!empty($validated['app_file_name']) ? $validated['app_file_name'] : null)
                : $product->app_file_name,
            'download_code' => $product->download_code ?: (!empty($validated['app_file_path']) || !empty($product->app_file_path) ? Str::random(20) : null),
        ]);

        $this->bumpVersion();

        return response()->json([
            'message' => "Produk {$product->name} berhasil diperbarui",
            'product' => $this->formatProduct($product),
        ]);
    }

    public function destroyProduct(Product $product): JsonResponse
    {
        $name = $product->name;
        $product->delete();
        $this->bumpVersion();

        return response()->json([
            'message' => "{$name} dihapus dari katalog",
        ]);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ]);

        $path = $request->file('image')->store('products', 'public');

        return response()->json([
            'url' => '/storage/' . $path,
            'message' => 'Foto berhasil diunggah',
        ], 201);
    }

    public function uploadAppFile(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:102400'],
        ], [
            'file.required' => 'File aplikasi wajib dipilih.',
            'file.max' => 'Ukuran file maksimal 100 MB.',
        ]);

        $uploaded = $request->file('file');
        $path = $uploaded->store('app-files', 'local');

        return response()->json([
            'path' => $path,
            'name' => $uploaded->getClientOriginalName(),
            'message' => 'File aplikasi berhasil diunggah',
        ], 201);
    }

    public function storeService(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:Gratis,Berlangganan'],
            'tagline' => ['required', 'string'],
            'url' => ['nullable', 'string', 'max:500'],
            'action_label' => ['nullable', 'string', 'max:60'],
        ]);

        $service = OnlineService::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'tagline' => $validated['tagline'],
            'url' => $validated['type'] === 'Gratis' ? ($validated['url'] ?: '#') : null,
            'action_label' => !empty($validated['action_label']) ? $validated['action_label'] : 'Coba Sekarang',
            'is_active' => true,
            'sort_order' => (OnlineService::query()->max('sort_order') ?? 0) + 1,
        ]);

        $this->bumpVersion();

        return response()->json([
            'message' => "Layanan {$service->name} berhasil ditambahkan",
            'service' => $this->formatService($service),
        ], 201);
    }

    public function updateService(Request $request, OnlineService $onlineService): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:Gratis,Berlangganan'],
            'tagline' => ['required', 'string'],
            'url' => ['nullable', 'string', 'max:500'],
            'action_label' => ['nullable', 'string', 'max:60'],
        ]);

        $onlineService->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'tagline' => $validated['tagline'],
            'url' => $validated['type'] === 'Gratis' ? ($validated['url'] ?: '#') : null,
            'action_label' => !empty($validated['action_label']) ? $validated['action_label'] : 'Coba Sekarang',
        ]);

        $this->bumpVersion();

        return response()->json([
            'message' => "Layanan {$onlineService->name} berhasil diperbarui",
            'service' => $this->formatService($onlineService),
        ]);
    }

    public function toggleService(OnlineService $onlineService): JsonResponse
    {
        $onlineService->update([
            'is_active' => !$onlineService->is_active,
        ]);
        $this->bumpVersion();

        $statusLabel = $onlineService->is_active ? 'Aktif' : 'Pemeliharaan';

        return response()->json([
            'message' => "{$onlineService->name} diubah ke {$statusLabel}",
            'service' => $this->formatService($onlineService),
        ]);
    }

    public function destroyService(OnlineService $onlineService): JsonResponse
    {
        $name = $onlineService->name;
        $onlineService->delete();
        $this->bumpVersion();

        return response()->json([
            'message' => "Layanan {$name} dihapus",
        ]);
    }

    public function storeReview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:100'],
            'author_role' => ['required', 'string', 'max:150'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'content' => ['required', 'string', 'max:250'],
        ]);

        $review = Review::create([
            'author_name' => $validated['author_name'],
            'author_role' => $validated['author_role'],
            'rating' => $validated['rating'],
            'content' => $validated['content'],
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->bumpVersion();

        return response()->json([
            'message' => 'Ulasan berhasil ditambahkan',
            'review' => $review,
        ], 201);
    }

    public function updateReview(Request $request, Review $review): JsonResponse
    {
        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:100'],
            'author_role' => ['required', 'string', 'max:150'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'content' => ['required', 'string', 'max:250'],
        ]);

        $review->update($validated);
        $this->bumpVersion();

        return response()->json([
            'message' => 'Ulasan berhasil diperbarui',
            'review' => $review,
        ]);
    }

    public function toggleReview(Review $review): JsonResponse
    {
        $review->update(['is_active' => !$review->is_active]);
        $this->bumpVersion();

        return response()->json([
            'message' => $review->is_active ? 'Ulasan disetujui & dipublikasikan' : 'Ulasan disembunyikan',
            'review' => $review->load('product:id,name,slug'),
        ]);
    }

    public function destroyReview(Review $review): JsonResponse
    {
        $review->delete();
        $this->bumpVersion();

        return response()->json([
            'message' => 'Ulasan dihapus',
        ]);
    }

    public function storeFaq(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
        ]);

        $faq = Faq::create([
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'is_active' => true,
            'sort_order' => (Faq::query()->max('sort_order') ?? 0) + 1,
        ]);

        $this->bumpVersion();

        return response()->json([
            'message' => 'FAQ berhasil ditambahkan',
            'faq' => $faq,
        ], 201);
    }

    public function updateFaq(Request $request, Faq $faq): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
        ]);

        $faq->update($validated);
        $this->bumpVersion();

        return response()->json([
            'message' => 'FAQ berhasil diperbarui',
            'faq' => $faq,
        ]);
    }

    public function toggleFaq(Faq $faq): JsonResponse
    {
        $faq->update(['is_active' => !$faq->is_active]);
        $this->bumpVersion();

        return response()->json([
            'message' => $faq->is_active ? 'FAQ ditampilkan' : 'FAQ disembunyikan',
            'faq' => $faq,
        ]);
    }

    public function destroyFaq(Faq $faq): JsonResponse
    {
        $faq->delete();
        $this->bumpVersion();

        return response()->json([
            'message' => 'FAQ dihapus',
        ]);
    }

    public function storeGuide(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string'],
            'content' => ['required', 'string'],
        ]);

        $slug = $this->uniqueGuideSlug(!empty($validated['slug']) ? $validated['slug'] : $validated['title']);

        $guide = Guide::create([
            'product_id' => $validated['product_id'],
            'slug' => $slug,
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'content' => $validated['content'],
            'is_active' => true,
            'sort_order' => (Guide::query()->max('sort_order') ?? 0) + 1,
        ]);
        $guide->load('product:id,code,name,slug');

        $this->bumpVersion();

        return response()->json([
            'message' => 'Panduan berhasil ditambahkan',
            'guide' => $this->formatGuide($guide),
        ], 201);
    }

    public function updateGuide(Request $request, Guide $guide): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string'],
            'content' => ['required', 'string'],
        ]);

        $slugInput = !empty($validated['slug']) ? $validated['slug'] : $validated['title'];
        $slug = $this->uniqueGuideSlug($slugInput, $guide->id);

        $guide->update([
            'product_id' => $validated['product_id'],
            'slug' => $slug,
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'content' => $validated['content'],
        ]);
        $guide->load('product:id,code,name,slug');

        $this->bumpVersion();

        return response()->json([
            'message' => 'Panduan berhasil diperbarui',
            'guide' => $this->formatGuide($guide),
        ]);
    }

    public function toggleGuide(Guide $guide): JsonResponse
    {
        $guide->update(['is_active' => !$guide->is_active]);
        $guide->load('product:id,code,name,slug');
        $this->bumpVersion();

        return response()->json([
            'message' => $guide->is_active ? 'Panduan ditampilkan' : 'Panduan disembunyikan',
            'guide' => $this->formatGuide($guide),
        ]);
    }

    public function destroyGuide(Guide $guide): JsonResponse
    {
        $guide->delete();
        $this->bumpVersion();

        return response()->json([
            'message' => 'Panduan dihapus',
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'brandName' => ['required', 'string', 'max:100'],
            'whatsappNumber' => ['required', 'string', 'max:30'],
            'officialEmail' => ['required', 'email', 'max:150'],
            'acceptCustomOrders' => ['required', 'boolean'],
        ]);

        $map = [
            'brand_name' => $validated['brandName'],
            'whatsapp_number' => $validated['whatsappNumber'],
            'official_email' => $validated['officialEmail'],
            'accept_custom_orders' => $validated['acceptCustomOrders'] ? '1' : '0',
        ];

        foreach ($map as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->bumpVersion();

        return response()->json([
            'message' => 'Pengaturan website berhasil disimpan',
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $storedHash = Setting::where('key', 'admin_password_hash')->value('value');
        $user = User::where('role', 'admin')->first() ?? User::first();

        $validCurrent = false;
        if ($storedHash) {
            $validCurrent = Hash::check($validated['current_password'], $storedHash);
        } elseif ($user && $user->password) {
            $validCurrent = Hash::check($validated['current_password'], $user->password);
        } else {
            $validCurrent = $validated['current_password'] === 'admin123';
        }

        if (!$validCurrent) {
            return response()->json([
                'message' => 'Password saat ini tidak sesuai.',
                'errors' => ['current_password' => ['Password saat ini tidak sesuai.']],
            ], 422);
        }

        $newHash = Hash::make($validated['password']);
        Setting::updateOrCreate(['key' => 'admin_password_hash'], ['value' => $newHash]);

        if ($user) {
            $user->forceFill(['password' => $newHash])->save();
        }

        return response()->json([
            'message' => 'Password admin berhasil diperbarui',
            'hasCustomPassword' => true,
        ]);
    }

    public function toggleMemberVerify(User $user): JsonResponse
    {
        if ($user->role === 'admin') {
            return response()->json(['message' => 'Akun admin tidak dapat diubah dari daftar member.'], 422);
        }

        $user->forceFill([
            'email_verified_at' => $user->email_verified_at ? null : now(),
        ])->save();

        $this->bumpVersion();

        return response()->json([
            'message' => $user->email_verified_at ? 'Akun member diaktifkan' : 'Aktivasi member dibatalkan',
            'member' => $this->formatMember($user->loadCount('orders')),
        ]);
    }

    public function destroyMember(User $user): JsonResponse
    {
        if ($user->role === 'admin') {
            return response()->json(['message' => 'Akun admin tidak dapat dihapus.'], 422);
        }

        $user->delete();
        $this->bumpVersion();

        return response()->json([
            'message' => 'Member berhasil dihapus',
        ]);
    }

    public function toggleOrderPayment(Order $order): JsonResponse
    {
        $isPaid = ($order->payment_status ?? 'Belum Dibayar') === 'Lunas';

        $nowJakarta = Carbon::now('Asia/Jakarta');
        $activeUntil = !$isPaid && ($order->duration_days ?? 0) > 0
            ? $nowJakarta->copy()->addDays((int) $order->duration_days)
            : null;

        $order->forceFill([
            'payment_status' => $isPaid ? 'Belum Dibayar' : 'Lunas',
            'payment_method' => $isPaid ? null : ($order->payment_method ?: 'Transfer Bank Manual'),
            'payment_reference' => $isPaid ? null : ($order->payment_reference ?: 'PAY-' . strtoupper(Str::random(8))),
            'paid_at' => $isPaid ? null : $nowJakarta,
            'active_until' => $isPaid ? null : $activeUntil,
            'status' => !$isPaid && $order->status === 'Baru' ? 'Proses' : $order->status,
        ])->save();

        $this->bumpVersion();

        return response()->json([
            'message' => $order->payment_status === 'Lunas' ? 'Pembayaran ditandai Lunas' : 'Status pembayaran dikembalikan ke Belum Dibayar',
            'order' => $this->formatOrder($order->fresh()),
        ]);
    }

    public function storePaymentAccount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:80'],
            'account_number' => ['required', 'string', 'max:60'],
            'account_holder' => ['required', 'string', 'max:120'],
        ]);

        $accounts = $this->getPaymentAccountsList();
        $newAccount = [
            'id' => (string) Str::uuid(),
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_holder' => $validated['account_holder'],
            'is_active' => true,
        ];
        $accounts[] = $newAccount;

        Setting::updateOrCreate(
            ['key' => 'payment_accounts'],
            ['value' => json_encode($accounts)]
        );
        $this->bumpVersion();

        return response()->json([
            'message' => 'Rekening pembayaran berhasil ditambahkan',
            'account' => $newAccount,
            'paymentAccounts' => $accounts,
        ], 201);
    }

    public function updatePaymentAccount(Request $request, string $accountId): JsonResponse
    {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:80'],
            'account_number' => ['required', 'string', 'max:60'],
            'account_holder' => ['required', 'string', 'max:120'],
        ]);

        $accounts = $this->getPaymentAccountsList();
        $found = false;
        foreach ($accounts as &$acc) {
            if (($acc['id'] ?? '') === $accountId) {
                $acc['bank_name'] = $validated['bank_name'];
                $acc['account_number'] = $validated['account_number'];
                $acc['account_holder'] = $validated['account_holder'];
                $found = true;
                break;
            }
        }
        unset($acc);

        if (!$found) {
            return response()->json(['message' => 'Rekening tidak ditemukan'], 404);
        }

        Setting::updateOrCreate(
            ['key' => 'payment_accounts'],
            ['value' => json_encode($accounts)]
        );
        $this->bumpVersion();

        return response()->json([
            'message' => 'Rekening pembayaran berhasil diperbarui',
            'paymentAccounts' => $accounts,
        ]);
    }

    public function togglePaymentAccount(string $accountId): JsonResponse
    {
        $accounts = $this->getPaymentAccountsList();
        $found = false;
        foreach ($accounts as &$acc) {
            if (($acc['id'] ?? '') === $accountId) {
                $acc['is_active'] = !($acc['is_active'] ?? true);
                $found = true;
                break;
            }
        }
        unset($acc);

        if (!$found) {
            return response()->json(['message' => 'Rekening tidak ditemukan'], 404);
        }

        Setting::updateOrCreate(
            ['key' => 'payment_accounts'],
            ['value' => json_encode($accounts)]
        );
        $this->bumpVersion();

        return response()->json([
            'message' => 'Status rekening diperbarui',
            'paymentAccounts' => $accounts,
        ]);
    }

    public function destroyPaymentAccount(string $accountId): JsonResponse
    {
        $accounts = $this->getPaymentAccountsList();
        $filtered = array_values(array_filter($accounts, fn ($acc) => ($acc['id'] ?? '') !== $accountId));

        if (count($filtered) === count($accounts)) {
            return response()->json(['message' => 'Rekening tidak ditemukan'], 404);
        }

        Setting::updateOrCreate(
            ['key' => 'payment_accounts'],
            ['value' => json_encode($filtered)]
        );
        $this->bumpVersion();

        return response()->json([
            'message' => 'Rekening pembayaran dihapus',
            'paymentAccounts' => $filtered,
        ]);
    }

    private function getPaymentAccountsList(?string $rawJson = null): array
    {
        if ($rawJson === null) {
            $rawJson = Setting::where('key', 'payment_accounts')->value('value');
        }

        if ($rawJson) {
            $decoded = json_decode($rawJson, true);
            if (is_array($decoded)) {
                return array_values($decoded);
            }
        }

        return [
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
    }

    private function formatMember(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'isVerified' => !is_null($u->email_verified_at),
            'ordersCount' => (int) ($u->orders_count ?? 0),
            'joinedAt' => $u->created_at
                ? $u->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y')
                : '-',
        ];
    }

    private function bumpVersion(): void
    {
        Setting::updateOrCreate(
            ['key' => 'data_version'],
            ['value' => (string) now()->format('Uv')]
        );
    }

    private function formatOrder(Order $o): array
    {
        return [
            'dbId' => $o->id,
            'id' => $o->code,
            'client' => $o->client,
            'product' => $o->product,
            'price' => $o->price,
            'priceNumeric' => $o->price_numeric,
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
            'durationLabel' => $o->duration_label,
            'durationDays' => $o->duration_days,
            'activeUntil' => $o->formatted_active_until,
            'date' => $o->formatted_date,
            'notes' => $o->notes,
        ];
    }

    private function formatProduct(Product $p): array
    {
        return [
            'dbId' => $p->id,
            'code' => $p->code,
            'slug' => $p->slug,
            'name' => $p->name,
            'category' => $p->category,
            'badge' => $p->badge,
            'thumbnail' => $p->thumbnail,
            'preview' => $p->preview ?: [$p->thumbnail],
            'tagline' => $p->tagline,
            'description' => $p->description,
            'devices' => $p->devices ?: 'Web, Desktop, & Mobile',
            'scope' => $p->scope ?: 'Siap pakai & kustom',
            'support' => $p->support ?: 'Panduan & konsultasi',
            'price' => $p->price,
            'originalPrice' => $p->original_price,
            'durationLabel' => $p->duration_label,
            'durationDays' => $p->duration_days,
            'appFilePath' => $p->app_file_path,
            'appFileName' => $p->app_file_name,
        ];
    }

    private function uniqueProductSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;
        $counter = 2;

        while (
            Product::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function formatGuide(Guide $g): array
    {
        return [
            'id' => $g->id,
            'product_id' => $g->product_id,
            'product_name' => $g->product?->name ?? '-',
            'product_code' => $g->product?->code ?? '',
            'product_slug' => $g->product?->slug ?? '',
            'slug' => $g->slug,
            'title' => $g->title,
            'summary' => $g->summary,
            'content' => $g->content,
            'is_active' => $g->is_active,
        ];
    }

    private function uniqueGuideSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'panduan';
        $slug = $base;
        $counter = 2;

        while (
            Guide::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function formatService(OnlineService $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'type' => $s->type,
            'active' => $s->is_active,
            'tagline' => $s->tagline,
            'url' => $s->url,
            'actionLabel' => $s->action_label,
        ];
    }

    private function formatShortRupiah(int $amount): string
    {
        if ($amount >= 1_000_000) {
            $millions = number_format($amount / 1_000_000, 1, ',', '.');
            return "Rp {$millions} jt";
        }

        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
