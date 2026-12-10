<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\StoresController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\InventoryController as AdminInventoryController;
use App\Http\Controllers\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\Admin\WishlistController as AdminWishlistController;
use App\Http\Controllers\Admin\SalesReportController;
use App\Http\Controllers\POS\POSController;
use App\Http\Controllers\POS\POSSaleController;
use App\Http\Controllers\Staff\ShiftSessionController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public Storefront Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/san-pham', [ProductController::class, 'index'])->name('products.index');
Route::get('/san-pham/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::post('/san-pham/{product}/review', [ReviewController::class, 'store'])->name('products.reviews.store');
Route::post('/chatbot/message', [ChatbotController::class, 'chat'])
    ->middleware('throttle:10,1')
    ->name('chatbot.message');
// Blog/Posts Routes
Route::get('/tin-tuc', [PostController::class, 'index'])->name('posts.index');
Route::get('/tin-tuc/{slug}', [PostController::class, 'show'])->name('posts.show');

// Promotions, Stores, About & Contact
Route::view('/uu-dai', 'promotions.index')->name('promotions.index');
Route::get('/he-thong-cua-hang', [StoresController::class, 'index'])->name('stores.index');
Route::view('/gioi-thieu', 'about')->name('about');
Route::view('/lien-he', 'contact')->name('contact');
Route::view('/privacy-policy', 'privacy-policy')->name('privacy.policy');
Route::view('/terms-of-service', 'terms-of-service')->name('terms.service');

// Cart Routes
Route::get('/gio-hang', [CartController::class, 'index'])->name('cart.index');
Route::post('/gio-hang/them', [CartController::class, 'add'])->name('cart.add');
Route::post('/gio-hang/cap-nhat', [CartController::class, 'update'])->name('cart.update');
Route::delete('/gio-hang/xoa/{id}', [CartController::class, 'remove'])->name('cart.remove');

// Checkout Routes (Require Authentication)
Route::middleware('auth')->group(function () {
    Route::get('/thanh-toan', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/thanh-toan', [CheckoutController::class, 'process'])->name('checkout.process');
    Route::get('/thanh-toan/vnpay-return', [CheckoutController::class, 'vnpayReturn'])->name('checkout.vnpay.return');
    Route::get('/dat-hang-thanh-cong/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::get('/thanh-toan/kiem-tra-trang-thai/{order}', [\App\Http\Controllers\PaymentWebhookController::class, 'checkStatus'])->name('checkout.payment-status');
    Route::post('/thanh-toan/bao-da-chuyen-khoan/{order}', [\App\Http\Controllers\PaymentWebhookController::class, 'markTransferred'])->name('checkout.mark-transferred');
    Route::get('/tai-khoan/don-hang', [CustomerOrderController::class, 'index'])->name('customer.orders.index');
    Route::get('/tai-khoan/don-hang/{order}', [CustomerOrderController::class, 'show'])->name('customer.orders.show');
    Route::post('/tai-khoan/don-hang/{order}/huy', [CustomerOrderController::class, 'cancel'])->name('customer.orders.cancel');
    Route::get('/don-hang/{order}/in-hoa-don', [CustomerOrderController::class, 'printInvoice'])->name('orders.invoice.print');
});

// Voucher/Coupon Wallet Routes (Protected)
Route::middleware('auth')->group(function () {
    Route::get('/vi-voucher', [VoucherController::class, 'index'])->name('voucher.index');
    Route::post('/vi-voucher/luu', [VoucherController::class, 'save'])->name('voucher.save');
    Route::post('/vi-voucher/bo-luu', [VoucherController::class, 'remove'])->name('voucher.remove');
    
    // Wishlist Routes
    Route::get('/yeu-thich', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/yeu-thich/them/{product}', [WishlistController::class, 'add'])->name('wishlist.add');
    Route::delete('/yeu-thich/xoa/{product}', [WishlistController::class, 'remove'])->name('wishlist.remove');
});

// Authentication Routes
Auth::routes(['reset' => false]);

// Quên mật khẩu & Đặt lại mật khẩu bằng mã OTP
Route::get('/password/reset', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'showForgotForm'])->name('password.request');
Route::post('/password/email', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendOtp'])->name('password.email');
Route::get('/password/verify-code', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'showVerifyCodeForm'])->name('password.reset.code');
Route::get('/password/reset/{token?}', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'showVerifyCodeForm'])->name('password.reset');
Route::post('/password/verify-code', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'verifyCodeAndReset'])->name('password.verify.code');
Route::post('/password/reset', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'verifyCodeAndReset'])->name('password.update');
Route::post('/password/resend-otp', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'resendOtp'])->name('password.resend.otp');

// Social Login Routes
Route::get('/auth/{provider}/redirect', [\App\Http\Controllers\Auth\SocialLoginController::class, 'redirect'])->name('social.redirect');
Route::get('/auth/{provider}/callback', [\App\Http\Controllers\Auth\SocialLoginController::class, 'callback'])->name('social.callback');

// ==========================================
// POS Routes (Bán hàng tại quầy)
// ==========================================
Route::middleware(['auth'])->prefix('pos')->name('pos.')->group(function () {
    Route::get('/', [POSController::class, 'index'])->name('index');
    Route::get('/products', [POSController::class, 'products'])->name('products');
    Route::get('/barcode', [POSController::class, 'barcodeLookup'])->name('barcode');
    Route::get('/customer-search', [POSController::class, 'searchCustomer'])->name('customer.search');
    
    // Giao dịch bán hàng & In hóa đơn
    Route::post('/sales', [POSSaleController::class, 'store'])->name('sales.store');
    Route::get('/sales/{order}', [POSSaleController::class, 'show'])->name('sales.show');
    Route::get('/sales/{order}/receipt', [POSSaleController::class, 'receipt'])->name('sales.receipt');
    Route::post('/sales/{order}/refund', [POSSaleController::class, 'refund'])->name('sales.refund');
});

// ==========================================
// Staff Shift & Attendance Routes (Mở/đóng ca & Chấm công)
// ==========================================
Route::middleware(['auth'])->prefix('staff/shifts')->name('staff.shifts.')->group(function () {
    Route::get('/', [ShiftSessionController::class, 'index'])->name('index');
    Route::post('/open', [ShiftSessionController::class, 'open'])->name('open');
    Route::post('/{session}/close', [ShiftSessionController::class, 'close'])->name('close');
    Route::post('/{session}/cash-movement', [ShiftSessionController::class, 'cashMovement'])->name('cash-movement');
    Route::post('/attendance', [ShiftSessionController::class, 'attendance'])->name('attendance');
});

// ==========================================
// Admin Routes (Protected by auth and admin middleware)
// phân quyền quản trị
// ==========================================
Route::prefix('admin')->middleware(['auth', 'admin'])->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Reports: Omnichannel Sales & Staff Performance
    Route::get('reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
    Route::get('reports/sales/export', [SalesReportController::class, 'exportCsv'])->name('reports.sales.export');

    // Category Management
    Route::resource('categories', AdminCategoryController::class);

    // Product Management
    Route::post('products/{product}/quick-edit', [AdminProductController::class, 'quickEdit'])->name('products.quick-edit');
    Route::resource('products', AdminProductController::class);

    // Order Management
    Route::get('orders/export', [AdminOrderController::class, 'exportCsv'])->name('orders.export');
    Route::get('orders/{order}/print', [AdminOrderController::class, 'print'])->name('orders.print');
    Route::post('orders/{order}/confirm-payment', [AdminOrderController::class, 'confirmPayment'])->name('orders.confirm-payment');
    Route::post('orders/{order}/confirm-refund', [AdminOrderController::class, 'confirmRefund'])->name('orders.confirm-refund');
    Route::resource('orders', AdminOrderController::class)->only(['index', 'show', 'update']);

    // Employee Management
    Route::resource('employees', App\Http\Controllers\Admin\EmployeeController::class);

    // Shift (Ca làm việc) Management
    Route::resource('shifts', App\Http\Controllers\Admin\ShiftController::class)->except(['show']);

    // Shift Schedule (Lịch xếp ca) Management
    Route::get('schedules', [App\Http\Controllers\Admin\ShiftScheduleController::class, 'index'])->name('schedules.index');
    Route::post('schedules', [App\Http\Controllers\Admin\ShiftScheduleController::class, 'store'])->name('schedules.store');
    Route::post('schedules/bulk', [App\Http\Controllers\Admin\ShiftScheduleController::class, 'bulkStore'])->name('schedules.bulk');
    Route::post('schedules/copy-week', [App\Http\Controllers\Admin\ShiftScheduleController::class, 'copyWeek'])->name('schedules.copy-week');
    Route::post('schedules/swap', [App\Http\Controllers\Admin\ShiftScheduleController::class, 'swap'])->name('schedules.swap');
    Route::post('schedules/check-conflict', [App\Http\Controllers\Admin\ShiftScheduleController::class, 'checkConflict'])->name('schedules.check-conflict');
    Route::get('schedules/export', [App\Http\Controllers\Admin\ShiftScheduleController::class, 'export'])->name('schedules.export');
    Route::get('schedules/print', [App\Http\Controllers\Admin\ShiftScheduleController::class, 'print'])->name('schedules.print');
    Route::put('schedules/{schedule}', [App\Http\Controllers\Admin\ShiftScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('schedules/{schedule}', [App\Http\Controllers\Admin\ShiftScheduleController::class, 'destroy'])->name('schedules.destroy');

    // Customer Management
    Route::resource('customers', App\Http\Controllers\Admin\CustomerController::class);

    // Inventory Management (Multi-store & transfers)
    Route::get('inventory', [AdminInventoryController::class, 'index'])->name('inventory.index');
    Route::get('inventory/history', [AdminInventoryController::class, 'history'])->name('inventory.history');
    Route::post('inventory/update', [AdminInventoryController::class, 'update'])->name('inventory.update');
    Route::post('inventory/transfer', [AdminInventoryController::class, 'transfer'])->name('inventory.transfer');

    // Voucher (Coupon) Management
    Route::get('vouchers', [AdminVoucherController::class, 'index'])->name('vouchers.index');
    Route::middleware('admin.only')->group(function () {
        Route::get('vouchers/create', [AdminVoucherController::class, 'create'])->name('vouchers.create');
        Route::post('vouchers', [AdminVoucherController::class, 'store'])->name('vouchers.store');
        Route::get('vouchers/{voucher}/edit', [AdminVoucherController::class, 'edit'])->name('vouchers.edit');
        Route::put('vouchers/{voucher}', [AdminVoucherController::class, 'update'])->name('vouchers.update');
        Route::delete('vouchers/{voucher}', [AdminVoucherController::class, 'destroy'])->name('vouchers.destroy');
    });

    // Wishlist (Favorites) Management
    Route::get('wishlist', [AdminWishlistController::class, 'index'])->name('wishlist.index');
    Route::delete('wishlist/{wishlist}', [AdminWishlistController::class, 'destroy'])->name('wishlist.destroy');
});
