<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'create'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'destroy'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::patch('products/{product}/toggle', [Admin\ProductController::class, 'toggle'])->name('products.toggle');
        Route::post('products/{product}/move', [Admin\ProductController::class, 'move'])->name('products.move');

        Route::resource('posts', Admin\PostController::class)->except('show');
        Route::patch('posts/{post}/toggle', [Admin\PostController::class, 'toggle'])->name('posts.toggle');
        Route::get('posts/{post}/preview', [Admin\PostController::class, 'preview'])->name('posts.preview');

        Route::resource('slides', Admin\HeroSlideController::class)->except('show');
        Route::patch('slides/{slide}/toggle', [Admin\HeroSlideController::class, 'toggle'])->name('slides.toggle');
        Route::post('slides/{slide}/move', [Admin\HeroSlideController::class, 'move'])->name('slides.move');

        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::patch('categories/{category}/toggle', [Admin\CategoryController::class, 'toggle'])->name('categories.toggle');
        Route::post('categories/{category}/move', [Admin\CategoryController::class, 'move'])->name('categories.move');

        Route::resource('sales', Admin\SaleController::class)->except('show');
        Route::patch('sales/{sale}/toggle', [Admin\SaleController::class, 'toggle'])->name('sales.toggle');
        Route::post('sales-check', [Admin\SaleController::class, 'check'])->name('sales.check');

        Route::get('pages', [Admin\PageController::class, 'index'])->name('pages.index');
        Route::get('pages/{page}/edit', [Admin\PageController::class, 'edit'])->name('pages.edit');
        Route::post('pages/{page}', [Admin\PageController::class, 'update'])->name('pages.update');
        Route::delete('pages/{page}', [Admin\PageController::class, 'reset'])->name('pages.reset');

        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status', [Admin\OrderController::class, 'status'])->name('orders.status');

        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::post('messages/read-all', [Admin\MessageController::class, 'markAllRead'])->name('messages.read-all');
        Route::get('messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
        Route::patch('messages/{message}/read', [Admin\MessageController::class, 'toggleRead'])->name('messages.toggle-read');
        Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');

        Route::get('subscribers', [Admin\SubscriberController::class, 'index'])->name('subscribers.index');
        Route::get('subscribers/export', [Admin\SubscriberController::class, 'export'])->name('subscribers.export');
        Route::delete('subscribers/{subscriber}', [Admin\SubscriberController::class, 'destroy'])->name('subscribers.destroy');

        Route::get('appearance', [Admin\AppearanceController::class, 'edit'])->name('appearance.edit');
        Route::put('appearance', [Admin\AppearanceController::class, 'update'])->name('appearance.update');

        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    });
});
