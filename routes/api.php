<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\UserDashboardController;
use App\Http\Middleware\EnsureAdminUser;
use Illuminate\Support\Facades\Route;

Route::get('/home', [HomeController::class, 'index']);
Route::get('/products', [HomeController::class, 'productsCatalog']);
Route::get('/products/{slug}', [HomeController::class, 'showProduct']);
Route::get('/services', [HomeController::class, 'servicesCatalog']);
Route::get('/guides', [HomeController::class, 'guidesIndex']);
Route::get('/guides/{slug}', [HomeController::class, 'showGuide']);
Route::get('/sync-version', [HomeController::class, 'syncVersion']);

Route::middleware('web')->group(function () {
    Route::post('/orders', [HomeController::class, 'storePublicOrder']);

    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/resend-verification', [AuthController::class, 'resendVerification'])->middleware('throttle:10,1');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:10,1');
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::prefix('user')->group(function () {
        Route::get('/dashboard', [UserDashboardController::class, 'index']);
        Route::get('/orders/{code}', [UserDashboardController::class, 'showOrder']);
        Route::get('/orders/{code}/invoice-pdf', [UserDashboardController::class, 'downloadInvoicePdf']);
        Route::post('/orders/{order}/pay', [UserDashboardController::class, 'pay']);
        Route::post('/orders/{order}/proof', [UserDashboardController::class, 'uploadProof']);
        Route::post('/reviews', [UserDashboardController::class, 'submitReview']);
        Route::get('/download/{downloadToken}/{downloadCode}', [UserDashboardController::class, 'downloadOrderFile']);
    });
});

Route::prefix('admin')->middleware(['web', EnsureAdminUser::class])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'index']);

    Route::post('/orders', [AdminController::class, 'storeOrder']);
    Route::put('/orders/{order}', [AdminController::class, 'updateOrder']);
    Route::patch('/orders/{order}/status', [AdminController::class, 'cycleOrderStatus']);
    Route::delete('/orders/{order}', [AdminController::class, 'destroyOrder']);

    Route::post('/products', [AdminController::class, 'storeProduct']);
    Route::put('/products/{product}', [AdminController::class, 'updateProduct']);
    Route::delete('/products/{product}', [AdminController::class, 'destroyProduct']);
    Route::post('/upload-image', [AdminController::class, 'uploadImage']);
    Route::post('/upload-app-file', [AdminController::class, 'uploadAppFile']);

    Route::post('/services', [AdminController::class, 'storeService']);
    Route::put('/services/{onlineService}', [AdminController::class, 'updateService']);
    Route::patch('/services/{onlineService}/toggle', [AdminController::class, 'toggleService']);
    Route::delete('/services/{onlineService}', [AdminController::class, 'destroyService']);

    Route::post('/reviews', [AdminController::class, 'storeReview']);
    Route::put('/reviews/{review}', [AdminController::class, 'updateReview']);
    Route::patch('/reviews/{review}/toggle', [AdminController::class, 'toggleReview']);
    Route::delete('/reviews/{review}', [AdminController::class, 'destroyReview']);

    Route::post('/faqs', [AdminController::class, 'storeFaq']);
    Route::put('/faqs/{faq}', [AdminController::class, 'updateFaq']);
    Route::patch('/faqs/{faq}/toggle', [AdminController::class, 'toggleFaq']);
    Route::delete('/faqs/{faq}', [AdminController::class, 'destroyFaq']);

    Route::post('/guides', [AdminController::class, 'storeGuide']);
    Route::put('/guides/{guide}', [AdminController::class, 'updateGuide']);
    Route::patch('/guides/{guide}/toggle', [AdminController::class, 'toggleGuide']);
    Route::delete('/guides/{guide}', [AdminController::class, 'destroyGuide']);

    Route::patch('/members/{user}/verify', [AdminController::class, 'toggleMemberVerify']);
    Route::delete('/members/{user}', [AdminController::class, 'destroyMember']);

    Route::patch('/orders/{order}/payment', [AdminController::class, 'toggleOrderPayment']);
    Route::post('/payment-accounts', [AdminController::class, 'storePaymentAccount']);
    Route::put('/payment-accounts/{accountId}', [AdminController::class, 'updatePaymentAccount']);
    Route::patch('/payment-accounts/{accountId}/toggle', [AdminController::class, 'togglePaymentAccount']);
    Route::delete('/payment-accounts/{accountId}', [AdminController::class, 'destroyPaymentAccount']);

    Route::put('/settings', [AdminController::class, 'updateSettings']);
    Route::put('/password', [AdminController::class, 'updatePassword']);
});
