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
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::query()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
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
            ]);

        $services = OnlineService::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (OnlineService $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'type' => $s->type,
                'tagline' => $s->tagline,
                'actionLabel' => $s->action_label,
                'url' => $s->url,
            ]);

        $reviews = Review::query()
            ->with('product:id,name,slug')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Review $r) => [
                'id' => $r->id,
                'product_id' => $r->product_id,
                'productName' => $r->product?->name,
                'productSlug' => $r->product?->slug,
                'author_name' => $r->author_name,
                'author_role' => $r->author_role,
                'rating' => $r->rating,
                'content' => $r->content,
                'is_active' => $r->is_active,
            ]);

        $faqs = Faq::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $settings = Setting::getAllMap();
        $rawAccounts = $settings['payment_accounts'] ?? null;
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
            'version' => $settings['data_version'] ?? '1',
            'products' => $products,
            'onlineServices' => $services,
            'reviews' => $reviews,
            'faqs' => $faqs,
            'paymentAccounts' => $activeAccounts,
            'settings' => [
                'brandName' => $settings['brand_name'] ?? 'Projekrisk',
                'whatsappNumber' => $settings['whatsapp_number'] ?? '6281234567890',
                'officialEmail' => $settings['official_email'] ?? 'admin@projekrisk.id',
                'acceptCustomOrders' => ($settings['accept_custom_orders'] ?? '1') === '1',
            ],
        ]);
    }

    public function productsCatalog(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 8), 1), 24);
        $q = trim((string) $request->query('q', ''));

        $paginator = Product::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('tagline', 'like', "%{$q}%")
                        ->orWhere('category', 'like', "%{$q}%");
                });
            })
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = collect($paginator->items())->map(fn (Product $p) => [
            'id' => $p->id,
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
        ]);

        return response()->json([
            'data' => $items,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function servicesCatalog(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 8), 1), 24);
        $type = trim((string) $request->query('type', ''));
        $q = trim((string) $request->query('q', ''));

        $paginator = OnlineService::query()
            ->where('is_active', true)
            ->when(in_array($type, ['Gratis', 'Berlangganan'], true), fn ($query) => $query->where('type', $type))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('tagline', 'like', "%{$q}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($perPage);

        $items = collect($paginator->items())->map(fn (OnlineService $s) => [
            'id' => $s->id,
            'name' => $s->name,
            'type' => $s->type,
            'tagline' => $s->tagline,
            'actionLabel' => $s->action_label,
            'url' => $s->url,
        ]);

        return response()->json([
            'data' => $items,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function showProduct(Request $request, string $slug): JsonResponse
    {
        $product = Product::query()->where('slug', $slug)->firstOrFail();
        $settings = Setting::getAllMap();
        $guides = $product->guides()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Guide $g) => [
                'id' => $g->id,
                'slug' => $g->slug,
                'title' => $g->title,
                'summary' => $g->summary,
                'content' => $g->content,
                'updatedAt' => $g->updated_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y'),
            ]);

        $reviews = Review::query()
            ->where('product_id', $product->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Review $r) => [
                'id' => $r->id,
                'authorName' => $r->author_name,
                'authorRole' => $r->author_role,
                'rating' => $r->rating,
                'content' => $r->content,
                'createdAt' => $r->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y'),
            ]);

        $authUser = $request->user();
        $canReview = false;
        $userReview = null;
        if ($authUser) {
            $existingUserReview = Review::query()
                ->where('user_id', $authUser->id)
                ->where('product_id', $product->id)
                ->first();

            if ($existingUserReview) {
                $userReview = [
                    'id' => $existingUserReview->id,
                    'rating' => $existingUserReview->rating,
                    'authorRole' => $existingUserReview->author_role,
                    'content' => $existingUserReview->content,
                    'isActive' => (bool) $existingUserReview->is_active,
                    'statusLabel' => $existingUserReview->is_active ? 'Dipublikasikan' : 'Menunggu Persetujuan Admin',
                ];
            } else {
                $hasPaidOrder = Order::query()
                    ->where('user_id', $authUser->id)
                    ->where('payment_status', 'Lunas')
                    ->get()
                    ->contains(fn (Order $o) => stripos((string) $o->product, $product->name) !== false);
                $canReview = $hasPaidOrder;
            }
        }

        return response()->json([
            'version' => $settings['data_version'] ?? '1',
            'product' => [
                'id' => $product->id,
                'code' => $product->code,
                'slug' => $product->slug,
                'name' => $product->name,
                'category' => $product->category,
                'badge' => $product->badge,
                'thumbnail' => $product->thumbnail,
                'preview' => $product->preview ?: [$product->thumbnail],
                'tagline' => $product->tagline,
                'description' => $product->description ?: $product->tagline,
                'devices' => $product->devices ?: 'Web, Desktop, & Mobile',
                'scope' => $product->scope ?: 'Siap pakai & kustom',
                'support' => $product->support ?: 'Panduan & konsultasi',
                'price' => $product->price,
                'originalPrice' => $product->original_price,
                'durationLabel' => $product->duration_label,
                'durationDays' => $product->duration_days,
                'guides' => $guides,
                'reviews' => $reviews,
                'canReview' => $canReview,
                'userReview' => $userReview,
            ],
            'settings' => [
                'brandName' => $settings['brand_name'] ?? 'Projekrisk',
                'whatsappNumber' => $settings['whatsapp_number'] ?? '6281234567890',
                'officialEmail' => $settings['official_email'] ?? 'admin@projekrisk.id',
                'acceptCustomOrders' => ($settings['accept_custom_orders'] ?? '1') === '1',
            ],
        ]);
    }

    public function guidesIndex(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $productSlug = trim((string) $request->query('produk', ''));

        $guides = Guide::query()
            ->with('product')
            ->where('is_active', true)
            ->whereHas('product')
            ->when($productSlug !== '', fn ($query) => $query->whereHas('product', fn ($p) => $p->where('slug', $productSlug)))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('summary', 'like', "%{$q}%")
                        ->orWhere('content', 'like', "%{$q}%")
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$q}%"));
                });
            })
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Guide $g) => [
                'id' => $g->id,
                'slug' => $g->slug,
                'title' => $g->title,
                'summary' => $g->summary,
                'product' => [
                    'id' => $g->product->id,
                    'code' => $g->product->code,
                    'slug' => $g->product->slug,
                    'name' => $g->product->name,
                    'thumbnail' => $g->product->thumbnail,
                ],
            ]);

        $productsWithGuides = Product::query()
            ->whereHas('guides', fn ($query) => $query->where('is_active', true))
            ->orderBy('sort_order')
            ->get(['id', 'slug', 'name']);

        return response()->json([
            'guides' => $guides,
            'products' => $productsWithGuides,
        ]);
    }

    public function showGuide(string $slug): JsonResponse
    {
        $guide = Guide::query()
            ->with('product')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $related = Guide::query()
            ->where('product_id', $guide->product_id)
            ->where('id', '!=', $guide->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'slug', 'title', 'summary']);

        $settings = Setting::getAllMap();

        return response()->json([
            'version' => $settings['data_version'] ?? '1',
            'guide' => [
                'id' => $guide->id,
                'slug' => $guide->slug,
                'title' => $guide->title,
                'summary' => $guide->summary,
                'content' => $guide->content,
                'updatedAt' => $guide->updated_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y'),
                'product' => $guide->product ? [
                    'id' => $guide->product->id,
                    'code' => $guide->product->code,
                    'slug' => $guide->product->slug,
                    'name' => $guide->product->name,
                    'thumbnail' => $guide->product->thumbnail,
                    'price' => $guide->product->price,
                ] : null,
            ],
            'related' => $related,
        ]);
    }

    public function syncVersion(): JsonResponse
    {
        $version = Setting::query()->where('key', 'data_version')->value('value') ?? '1';

        return response()->json([
            'version' => $version,
        ]);
    }

    public function storePublicOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client' => ['required', 'string', 'max:255'],
            'product' => ['required', 'string', 'max:255'],
            'price' => ['nullable', 'string', 'max:60'],
            'price_numeric' => ['nullable', 'integer', 'min:0'],
            'duration_label' => ['nullable', 'string', 'max:60'],
            'duration_days' => ['nullable', 'integer', 'min:0', 'max:36500'],
            'unique_code' => ['nullable', 'integer', 'min:0', 'max:999'],
            'notes' => ['nullable', 'string'],
            'payment_method' => ['nullable', 'string', 'max:80'],
            'payment_account_bank' => ['nullable', 'string', 'max:80'],
            'payment_account_number' => ['nullable', 'string', 'max:60'],
            'payment_account_holder' => ['nullable', 'string', 'max:120'],
        ]);

        $lastId = Order::query()->max('id') ?? 0;
        $code = 'ORD-' . (201 + $lastId);
        while (Order::query()->where('code', $code)->exists()) {
            $lastId++;
            $code = 'ORD-' . (201 + $lastId);
        }

        $priceText = !empty($validated['price']) ? $validated['price'] : 'Konsultasi';
        $numeric = isset($validated['price_numeric'])
            ? (int) $validated['price_numeric']
            : (int) preg_replace('/\D+/', '', $priceText);

        $uniqueCode = isset($validated['unique_code'])
            ? (int) $validated['unique_code']
            : ($numeric > 0 ? random_int(100, 999) : 0);
        $totalAmount = $numeric > 0 ? $numeric + $uniqueCode : 0;

        $durationLabel = !empty($validated['duration_label']) ? trim($validated['duration_label']) : null;
        $durationDays = isset($validated['duration_days']) ? (int) $validated['duration_days'] : null;
        if ($durationLabel === null && $durationDays === null) {
            $firstProductName = trim(preg_replace('/\s+x\d+$/', '', explode(',', $validated['product'])[0] ?? ''));
            if ($firstProductName !== '') {
                $matchedProduct = Product::query()->where('name', $firstProductName)->first();
                if ($matchedProduct) {
                    $durationLabel = $matchedProduct->duration_label;
                    $durationDays = $matchedProduct->duration_days;
                }
            }
        }

        $order = Order::create([
            'user_id' => $request->user()?->id,
            'code' => $code,
            'download_token' => Str::random(24),
            'client' => $validated['client'],
            'product' => $validated['product'],
            'price' => $priceText,
            'price_numeric' => $numeric,
            'duration_label' => $durationLabel,
            'duration_days' => $durationDays && $durationDays > 0 ? $durationDays : null,
            'unique_code' => $uniqueCode,
            'total_amount' => $totalAmount,
            'status' => 'Baru',
            'payment_status' => 'Menunggu Pembayaran',
            'payment_method' => $validated['payment_method'] ?? ($validated['payment_account_bank'] ?? null),
            'payment_account_bank' => $validated['payment_account_bank'] ?? null,
            'payment_account_number' => $validated['payment_account_number'] ?? null,
            'payment_account_holder' => $validated['payment_account_holder'] ?? null,
            'ordered_at' => Carbon::now('Asia/Jakarta'),
            'notes' => $validated['notes'] ?? null,
        ]);

        Setting::updateOrCreate(
            ['key' => 'data_version'],
            ['value' => (string) now()->format('Uv')]
        );

        return response()->json([
            'message' => 'Pesanan tercatat',
            'code' => $order->code,
            'invoiceCode' => $order->download_token,
            'order' => [
                'dbId' => $order->id,
                'id' => $order->code,
                'invoiceCode' => $order->download_token,
                'product' => $order->product,
                'price' => $order->price,
                'priceNumeric' => $order->price_numeric,
                'uniqueCode' => $order->unique_code,
                'totalAmount' => $order->total_amount,
                'totalAmountFormatted' => $order->total_amount_formatted,
                'status' => $order->status,
                'paymentStatus' => $order->payment_status,
                'date' => $order->formatted_date,
            ],
        ], 201);
    }
}
