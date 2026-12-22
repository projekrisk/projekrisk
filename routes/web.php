<?php

use App\Http\Controllers\Api\AuthController;
use App\Models\Guide;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->name('verification.verify');

Route::get('/sitemap.xml', function () {
    $staticPaths = ['/', '/produk', '/layanan', '/panduan', '/kontak', '/privasi', '/ketentuan'];
    $products = Product::query()->select(['slug', 'updated_at'])->get();
    $guides = Guide::query()->where('is_active', true)->select(['slug', 'updated_at'])->get();

    $urls = [];
    foreach ($staticPaths as $path) {
        $urls[] = [
            'loc' => url($path),
            'lastmod' => now()->toAtomString(),
            'priority' => $path === '/' ? '1.0' : '0.8',
        ];
    }
    foreach ($products as $p) {
        $urls[] = [
            'loc' => url('/produk/' . $p->slug),
            'lastmod' => optional($p->updated_at)->toAtomString() ?? now()->toAtomString(),
            'priority' => '0.9',
        ];
    }
    foreach ($guides as $g) {
        $urls[] = [
            'loc' => url('/panduan/' . $g->slug),
            'lastmod' => optional($g->updated_at)->toAtomString() ?? now()->toAtomString(),
            'priority' => '0.7',
        ];
    }

    $xml = view('sitemap', ['urls' => $urls])->render();
    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
});

Route::view('/{any?}', 'app')->where('any', '^(?!api|email/verify|sitemap\.xml).*$');
