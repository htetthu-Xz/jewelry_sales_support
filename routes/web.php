<?php

use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\CustomerAccessController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\SaleCheckoutController;
use App\Http\Controllers\SaleHistoryController;
use App\Http\Controllers\SaleInventoryController;
use App\Http\Controllers\ShopGoldRateController;
use App\Http\Controllers\ShopReceiptProfileController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'show'])->name('storefront');
Route::get('/storefront/featured/{code}/photo', [StorefrontController::class, 'photo'])
    ->where('code', 'JSS-[A-F0-9]{12}')->name('storefront.featured-photo');
Route::get('/nine-gems', [StorefrontController::class, 'nawarat'])->name('storefront.nawarat');
Route::get('/nine-gems/{gem}', [StorefrontController::class, 'nawaratDetail'])->where('gem','ruby|emerald|diamond|cats-eye|sapphire|gaw-meik|topaz|coral|pearl')->name('storefront.nawarat.detail');
Route::get('/collections', [StorefrontController::class, 'collections'])->name('storefront.collections');
Route::get('/collections/{code}/photo/{view}', [StorefrontController::class, 'collectionPhoto'])
    ->where(['code' => 'JSS-[A-F0-9]{12}', 'view' => 'cover|detail|side'])->name('storefront.collection-photo');
Route::get('/collections/{code}', [StorefrontController::class, 'piece'])
    ->where('code', 'JSS-[A-F0-9]{12}')->name('storefront.piece');
Route::get('/admin/login', [AdminSessionController::class, 'show'])->middleware('guest')->name('login');
Route::post('/admin/login', [AdminSessionController::class, 'store'])->middleware('guest');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [CustomerAccessController::class, 'login'])->name('customer.login');
    Route::post('/login', [CustomerAccessController::class, 'authenticate'])->name('customer.login.store');
    Route::get('/register', [CustomerAccessController::class, 'register'])->name('customer.register');
    Route::post('/register', [CustomerAccessController::class, 'create'])->middleware('throttle:8,1,customer-registration:')->name('customer.register.store');
});

Route::middleware(['auth', 'can:access-customer'])->group(function (): void {
    Route::get('/account', [CustomerAccessController::class, 'account'])->name('customer.account');
    Route::get('/account/orders', [\App\Http\Controllers\CustomerOrderHistoryController::class, 'show'])->name('customer.orders.history');
    Route::get('/account/orders/{reference}', [\App\Http\Controllers\CustomerOrderHistoryController::class, 'show'])
        ->whereUlid('reference')->name('customer.orders.history.show');
    Route::post('/account/orders/{reference}/cancel-request', [\App\Http\Controllers\OrderExceptionController::class, 'requestCancel'])->whereUlid('reference')->middleware('throttle:12,1,order-cancellation:')->name('customer.orders.cancel');
    Route::post('/account/orders/{reference}/pickup-payment', [\App\Http\Controllers\PickupPaymentController::class, 'submit'])->whereUlid('reference')->middleware('throttle:12,1,pickup-payment:')->name('customer.orders.pickup.submit');
    Route::post('/account/orders/{reference}/accept', [\App\Http\Controllers\CustomerQuoteAcceptanceController::class, 'store'])
        ->whereUlid('reference')->middleware('throttle:20,1,customer-quote-accept:')->name('customer.orders.accept');
    Route::post('/account/orders/{reference}/request-new-quote', [\App\Http\Controllers\CustomerQuoteRenewalController::class, 'store'])
        ->whereUlid('reference')->middleware('throttle:20,1,customer-quote-renewal:')->name('customer.orders.renew');
    Route::post('/account/notifications/{id}/open', [\App\Http\Controllers\CustomerInboxController::class, 'open'])
        ->where('id', '[a-f0-9]{64}')->name('customer.notifications.open');
    Route::get('/email/verify/{id}/{hash}', [CustomerAccessController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1,customer-verification-link:'])->name('verification.verify');
    Route::get('/email/verify', [CustomerAccessController::class, 'account'])->name('verification.notice');
    Route::post('/email/verification-notification', [CustomerAccessController::class, 'resend'])
        ->middleware('throttle:3,1,customer-verification-resend:')->name('verification.send');
    Route::patch('/account/password', [CustomerAccessController::class, 'changePassword'])
        ->middleware('throttle:6,1,customer-password-change:')->name('customer.password.update');
    Route::get('/order/review', [CustomerOrderController::class, 'show'])->name('customer.orders.review');
    Route::post('/order/pieces/{code}', [CustomerOrderController::class, 'add'])
        ->where('code', 'JSS-[A-F0-9]{12}')->block(10, 10)->middleware('throttle:60,1,customer-order-add:')->name('customer.orders.add');
    Route::delete('/order/pieces/{code}', [CustomerOrderController::class, 'remove'])
        ->where('code', 'JSS-[A-F0-9]{12}')->block(10, 10)->name('customer.orders.remove');
    Route::post('/order/review', [CustomerOrderController::class, 'store'])
        ->block(15, 10)->middleware('throttle:10,1,customer-order-submit:')->name('customer.orders.store');
    Route::post('/customer/logout', [CustomerAccessController::class, 'logout'])->name('customer.logout');
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'internal.session', 'can:access-admin'])->name('dashboard');
Route::post('/dashboard/gold-rates/refresh', [DashboardController::class, 'refresh'])->middleware(['auth', 'internal.session', 'can:access-admin'])->name('dashboard.gold-rates.refresh');
Route::middleware(['auth', 'internal.session', 'can:access-admin'])->group(function (): void {
    Route::get('/admin/change-password',[\App\Http\Controllers\InternalPasswordController::class,'show'])->name('admin.password.show');
    Route::patch('/admin/change-password',[\App\Http\Controllers\InternalPasswordController::class,'update'])->middleware('throttle:6,1,internal-password:')->name('admin.password.update');
    Route::get('/admin/team',[\App\Http\Controllers\InternalAccountController::class,'index'])->middleware('can:manage-internal')->name('admin.team.index');
    Route::post('/admin/team',[\App\Http\Controllers\InternalAccountController::class,'create'])->middleware('can:manage-internal')->name('admin.team.create');
    Route::patch('/admin/team/{id}',[\App\Http\Controllers\InternalAccountController::class,'update'])->whereNumber('id')->middleware('can:manage-internal')->name('admin.team.update');
    Route::patch('/admin/team/{id}/status',[\App\Http\Controllers\InternalAccountController::class,'status'])->whereNumber('id')->middleware('can:manage-internal')->name('admin.team.status');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/register', [InventoryController::class, 'create'])->middleware('can:manage-operations')->name('inventory.create');
    Route::post('/inventory', [InventoryController::class, 'store'])->middleware('can:manage-operations')->name('inventory.store');
    Route::get('/inventory/{code}/edit', [InventoryController::class, 'edit'])->middleware('can:manage-operations')->name('inventory.edit');
    Route::put('/inventory/{code}', [InventoryController::class, 'update'])->middleware('can:manage-operations')->name('inventory.update');
    Route::patch('/inventory/{code}/availability', [InventoryController::class, 'availability'])->middleware('can:manage-operations')->name('inventory.availability');
    Route::delete('/inventory/{code}', [InventoryController::class, 'destroy'])->middleware('can:manage-operations')->name('inventory.destroy');
    Route::get('/inventory/{code}/photo/{photo}', [InventoryController::class, 'photo'])->whereUuid('photo')->name('inventory.photo');
    Route::get('/inventory/{code}/label', [InventoryController::class, 'label'])->name('inventory.label');
    Route::get('/inventory/{code}', [InventoryController::class, 'show'])->name('inventory.show');
    Route::get('/shop-settings', [ShopReceiptProfileController::class, 'show'])->middleware('can:manage-internal')->name('shop-settings.show');
    Route::patch('/shop-settings', [ShopReceiptProfileController::class, 'update'])->middleware('can:manage-internal')->name('shop-settings.update');
    Route::patch('/shop-settings/wallets', [ShopReceiptProfileController::class, 'wallets'])->middleware('can:manage-internal')->name('shop-settings.wallets');
    Route::patch('/shop-settings/wallets/{method}', [ShopReceiptProfileController::class, 'wallet'])->whereIn('method', ['wavepay', 'kbzpay'])->middleware('can:manage-internal')->name('shop-settings.wallet');
    Route::get('/shop-rates', [ShopGoldRateController::class, 'show'])->name('shop-rates.show');
    Route::patch('/shop-rates', [ShopGoldRateController::class, 'daily'])->middleware('can:manage-operations')->name('shop-rates.daily');
    Route::patch('/shop-rates/local', [ShopGoldRateController::class, 'follow'])->middleware('can:manage-operations')->name('shop-rates.local');
    Route::get('/shop-rates/purities', [ShopGoldRateController::class, 'purities'])->middleware('can:manage-internal')->name('shop-rates.purities.show');
    Route::post('/shop-rates/purities', [ShopGoldRateController::class, 'createPurity'])->middleware('can:manage-internal')->name('shop-rates.purities.create');
    Route::patch('/shop-rates/purities/{grade}', [ShopGoldRateController::class, 'purityStatus'])->whereNumber('grade')->middleware('can:manage-internal')->name('shop-rates.purities.status');
    Route::post('/sales/rates', [ShopGoldRateController::class, 'forSale'])->name('sales.rates');
    Route::get('/admin/orders', [\App\Http\Controllers\AdminOrderController::class, 'index'])->middleware('can:manage-operations')->name('admin.orders.index');
    Route::get('/admin/orders/{reference}', [\App\Http\Controllers\AdminOrderController::class, 'show'])->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.show');
    Route::post('/admin/orders/{reference}/quote', [\App\Http\Controllers\AdminOrderController::class, 'send'])->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.quote');
    Route::get('/admin/orders/{reference}/delivery-slip', [\App\Http\Controllers\AdminCodDeliveryController::class, 'slip'])
        ->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.cod.slip');
    Route::post('/admin/orders/{reference}/dispatch', [\App\Http\Controllers\AdminCodDeliveryController::class, 'dispatch'])
        ->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.cod.dispatch');
    Route::post('/admin/orders/{reference}/complete-cod', [\App\Http\Controllers\AdminCodDeliveryController::class, 'complete'])
        ->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.cod.complete');
    Route::post('/admin/orders/{reference}/cancel-decision', [\App\Http\Controllers\OrderExceptionController::class, 'decide'])->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.cancel');
    Route::post('/admin/orders/{reference}/payment-issue', [\App\Http\Controllers\OrderExceptionController::class, 'paymentIssue'])->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.payment-issue');
    Route::post('/admin/orders/{reference}/close', [\App\Http\Controllers\OrderExceptionController::class, 'close'])->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.close');
    Route::post('/admin/orders/{reference}/delivery-change', [\App\Http\Controllers\OrderExceptionController::class, 'delivery'])->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.delivery');
    Route::post('/admin/orders/{reference}/reopen', [\App\Http\Controllers\OrderExceptionController::class, 'reopen'])->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.reopen');
    Route::post('/admin/orders/{reference}/pickup-review', [\App\Http\Controllers\PickupPaymentController::class, 'review'])->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.pickup.review');
    Route::post('/admin/orders/{reference}/pickup-cash', [\App\Http\Controllers\PickupPaymentController::class, 'cash'])->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.pickup.cash');
    Route::post('/admin/orders/{reference}/pickup-collect', [\App\Http\Controllers\PickupPaymentController::class, 'collect'])->whereUlid('reference')->middleware('can:manage-operations')->name('admin.orders.pickup.collect');
    Route::get('/sales/history', [SaleHistoryController::class, 'show'])->name('sales.history');
    Route::post('/sales/history/search', [SaleHistoryController::class, 'search'])->name('sales.history.search');
    Route::get('/sales/history/receipts/{code}', [SaleCheckoutController::class, 'historyReceipt'])->whereUlid('code')->name('sales.history.receipt');
    Route::post('/sales/checkout', [SaleCheckoutController::class, 'confirm'])->name('sales.checkout');
    Route::get('/sales/receipts/{code}', [SaleCheckoutController::class, 'receipt'])->whereUlid('code')->name('sales.receipt');
    Route::get('/sales/new', [SaleInventoryController::class, 'show'])->name('sales.new');
    Route::get('/sales/inventory', [SaleInventoryController::class, 'index'])->name('sales.inventory.index');
    Route::get('/sales/inventory/{code}', [SaleInventoryController::class, 'lookup'])
        ->where('code', 'JSS-[A-F0-9]{12}')->name('sales.inventory.lookup');
});
Route::post('/logout', [AdminSessionController::class, 'destroy'])->middleware('auth')->name('logout');
