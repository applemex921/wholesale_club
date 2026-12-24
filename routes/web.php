<?php

/*
|--------------------------------------------------------------------------
| ওয়েব রুট
|--------------------------------------------------------------------------
| ১. পাবলিক রুট (হোমপেজ, ভাউচার ভেরিফাই, লোকেশন ড্রপডাউন, পেমেন্ট IPN)
| ২. দোকানদার: রেজিস্ট্রেশন/OTP/লগইন/পাসওয়ার্ড রিসেট (guest) এবং স্টোরফ্রন্ট (role:shopkeeper)
| ৩. /admin/* — অ্যাডমিন ও শপ ম্যানেজার প্যানেল
|    - role:super_admin,shop_manager → দুজনেই ঢুকতে পারে (ডাটা কন্ট্রোলারে শপ অনুযায়ী ফিল্টার হয়)
|    - role:super_admin,admin         → অ্যাডমিন (সুপার অ্যাডমিনের সহকারী)
|    - role:super_admin               → শুধু মালিক: ফাইন্যান্সিয়াল সেটিংস, পেমেন্ট গেটওয়ে, অ্যাডমিন তৈরি
| ৪. /admin/field/* — ফিল্ড ম্যানেজার ও ফিল্ড অফিসার (দোকানে গিয়ে ক্রেডিট যাচাই)
| throttle:5,1 মানে ১ মিনিটে সর্বোচ্চ ৫ বার (OTP/পেমেন্ট রুটে rate limiting, PDF Section 8)।
*/

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Field;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ShopkeeperLoginController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\AppController;
use App\Http\Controllers\PayLinkController;
use App\Http\Controllers\Payment\BkashController;
use App\Http\Controllers\Payment\GatewayController;
use App\Http\Controllers\Payment\SslCommerzController;
use App\Http\Controllers\Shopkeeper;
use App\Http\Controllers\VoucherVerifyController;
use Illuminate\Support\Facades\Route;

// ---------- পাবলিক ----------
Route::get('/', Shopkeeper\HomeController::class)->name('home');
Route::get('/verify/{voucherNo}/{token?}', [VoucherVerifyController::class, 'show'])->middleware('throttle:20,1')->name('voucher.verify');
Route::get('/locations/districts/{division}', [LocationController::class, 'districts'])->name('locations.districts');
Route::get('/locations/upazilas/{district}', [LocationController::class, 'upazilas'])->name('locations.upazilas');
// ভাষা বদল (হেডারের বাং/EN টগল) ও লগইন পেজের দেশ বাছাই
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->whereIn('locale', ['bn', 'en', 'hi'])->name('locale.switch');
Route::get('/locale/country/{country}', [LocaleController::class, 'country'])->name('locale.country');
Route::get('/locations/shops/{upazila}', [LocationController::class, 'shops'])->name('locations.shops');

// "অ্যাপ নিন" (সুপার অ্যাডমিনের আপলোড করা APK/ZIP), PWA, শর্তাবলী/প্রাইভেসি, SMS এর ছোট পেমেন্ট লিংক
Route::get('/app/download', [AppController::class, 'download'])->middleware('throttle:20,1')->name('app.download');
Route::get('/app/download/desktop', [AppController::class, 'downloadDesktop'])->middleware('throttle:20,1')->name('app.download.desktop');
Route::get('/manifest.webmanifest', [AppController::class, 'manifest'])->name('app.manifest');
Route::get('/sw.js', [AppController::class, 'sw'])->name('app.sw');
Route::get('/app-icon/{path}', [AppController::class, 'kitIcon'])->where('path', 'app-kit/.+')->name('app.icon');
Route::get('/.well-known/assetlinks.json', [AppController::class, 'assetlinks'])->name('app.assetlinks');
Route::get('/terms', [AppController::class, 'terms'])->name('terms');
Route::get('/privacy', [AppController::class, 'privacy'])->name('privacy');
Route::get('/p/{code}', PayLinkController::class)->where('code', '[A-Za-z0-9]{6,16}')->middleware('throttle:30,1')->name('pay.short');

// v6.1: পেজে ঢোকার আগে OTP (অ্যাডমিন → OTP ও SMS), SEO (robots.txt, sitemap.xml), পাবলিক প্রোডাক্ট পেজ, অ্যাপ থেকে ঢোকা চিহ্ন
Route::middleware('auth')->group(function () {
    Route::get('/otp-check', [\App\Http\Controllers\OtpGateController::class, 'show'])->name('otp-gate.show');
    Route::post('/otp-check', [\App\Http\Controllers\OtpGateController::class, 'verify'])->middleware('throttle:10,1')->name('otp-gate.verify');
    Route::post('/otp-check/resend', [\App\Http\Controllers\OtpGateController::class, 'resend'])->middleware('throttle:3,1')->name('otp-gate.resend');
});
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/shop', [\App\Http\Controllers\SeoController::class, 'shop'])->name('public.shop');
Route::get('/shop/{product}/{slug?}', [\App\Http\Controllers\SeoController::class, 'product'])->whereNumber('product')->where('slug', '[^/]*')->name('public.product');
Route::post('/app/seen', [AppController::class, 'seen'])->middleware('throttle:20,1')->name('app.seen');
Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store'))->middleware('throttle:60,1')->name('csrf.refresh');

// ---------- SSLCommerz (CSRF মুক্ত, bootstrap/app.php দেখো) ----------
Route::post('/payment/ipn', [SslCommerzController::class, 'ipn'])->name('payment.ipn');
Route::match(['get', 'post'], '/payment/success', [SslCommerzController::class, 'success'])->name('payment.success');
Route::match(['get', 'post'], '/payment/fail', [SslCommerzController::class, 'fail'])->name('payment.fail');
Route::match(['get', 'post'], '/payment/cancel', [SslCommerzController::class, 'cancel'])->name('payment.cancel');
// সরাসরি বিকাশ (Tokenized Checkout) — বিকাশ পেজ থেকে ফেরত
Route::get('/payment/bkash/callback', [BkashController::class, 'callback'])->middleware('throttle:30,1')->name('payment.bkash.callback');
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/payment/nagad/callback', [GatewayController::class, 'nagad'])->name('payment.nagad.callback');
    Route::match(['get', 'post'], '/payment/aamarpay/{type}', [GatewayController::class, 'aamarpay'])->name('payment.aamarpay.return');
    Route::match(['get', 'post'], '/payment/shurjopay/{tran}', [GatewayController::class, 'shurjopay'])->name('payment.shurjopay.return');
    Route::match(['get', 'post'], '/payment/paystation/{tran}', [GatewayController::class, 'paystation'])->where('tran', '[A-Za-z0-9\-]+')->name('payment.paystation.return');
    Route::match(['get', 'post'], '/payment/eps/{tran}/{type}', [GatewayController::class, 'eps'])->where(['tran' => '[A-Za-z0-9\-]+', 'type' => 'success|fail|cancel'])->name('payment.eps.return');
    Route::get('/payment/stripe/{tran}/return', [GatewayController::class, 'stripe'])->name('payment.stripe.return');
    Route::get('/payment/card/{tran}/return', [GatewayController::class, 'cardReturn'])->name('payment.card.return');
    Route::get('/payment/card/{tran}', [GatewayController::class, 'cardPay'])->middleware('auth')->name('payment.card.pay');
});

Route::post('/payment/paystation-ipn', [GatewayController::class, 'paystationIpn'])->middleware('throttle:120,1')->name('payment.paystation.ipn');
Route::post('/payment/stripe-webhook', [GatewayController::class, 'stripeWebhook'])->middleware('throttle:120,1')->name('payment.stripe.webhook');

// ---------- দোকানদার: লগইন / রেজিস্ট্রেশন / OTP / পাসওয়ার্ড রিসেট ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [ShopkeeperLoginController::class, 'show'])->name('login');
    Route::post('/login', [ShopkeeperLoginController::class, 'login'])->middleware('throttle:20,1')->name('login.submit');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.submit');
    Route::get('/verify-otp', [RegisterController::class, 'otpForm'])->name('otp.show');
    Route::post('/verify-otp', [RegisterController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('otp.verify');
    Route::post('/verify-otp/resend', [RegisterController::class, 'resendOtp'])->middleware('throttle:3,1')->name('otp.resend');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendOtp'])->middleware('throttle:3,1')->name('password.otp');
    Route::get('/reset-password', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

// ---------- দোকানদার স্টোরফ্রন্ট ----------
Route::middleware(['auth', 'role:shopkeeper'])->group(function () {
    Route::post('/logout', [ShopkeeperLoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', Shopkeeper\DashboardController::class)->name('dashboard');

    // feature:sk.* = সুপার অ্যাডমিন "ফিচার পারমিশন" পেজ থেকে বন্ধ করলে এই পেজগুলো আর খুলবে না
    Route::middleware('feature:sk.catalog')->group(function () {
        Route::get('/products', [Shopkeeper\CatalogController::class, 'index'])->name('catalog');
        Route::get('/cart', [Shopkeeper\CartController::class, 'index'])->name('cart.index');
        Route::post('/cart', [Shopkeeper\CartController::class, 'add'])->name('cart.add');
        Route::patch('/cart/{product}', [Shopkeeper\CartController::class, 'update'])->whereNumber('product')->name('cart.update');
        Route::delete('/cart/{product}', [Shopkeeper\CartController::class, 'remove'])->whereNumber('product')->name('cart.remove');
        Route::get('/checkout', [Shopkeeper\CheckoutController::class, 'show'])->name('checkout.show');
        Route::post('/buy-now', [Shopkeeper\CheckoutController::class, 'buyNow'])->middleware('feature:sk.buy_now')->name('checkout.buy-now');
        Route::post('/checkout/coupon', [Shopkeeper\CheckoutController::class, 'coupon'])->middleware(['feature:sk.coupons', 'throttle:15,1'])->name('checkout.coupon');
        Route::post('/checkout', [Shopkeeper\CheckoutController::class, 'place'])->middleware('throttle:10,1')->name('checkout.place');
    });
    Route::get('/categories', [Shopkeeper\AccountController::class, 'categories'])->middleware('feature:sk.categories')->name('categories');

    Route::middleware('feature:sk.orders')->group(function () {
        Route::get('/orders', [Shopkeeper\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Shopkeeper\OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/invoice', [Shopkeeper\OrderController::class, 'invoice'])->name('orders.invoice');
        Route::post('/orders/{order}/cancel', [Shopkeeper\OrderController::class, 'cancel'])->middleware('feature:sk.order_cancel')->name('orders.cancel');
        Route::post('/orders/{order}/pay', [Shopkeeper\OrderController::class, 'pay'])->middleware('throttle:5,1')->name('orders.pay');
        Route::post('/orders/{order}/proof', [Shopkeeper\OrderController::class, 'submitProof'])->middleware('throttle:5,1')->name('orders.proof');
        Route::post('/orders/{order}/reorder', [Shopkeeper\OrderController::class, 'reorder'])->middleware('feature:sk.catalog')->name('orders.reorder');
    });

    Route::get('/wallet', [Shopkeeper\WalletController::class, 'index'])->middleware('feature:sk.wallet')->name('wallet.index');
    Route::post('/wallet/topup', [Shopkeeper\WalletController::class, 'topup'])->middleware(['feature:sk.wallet,sk.wallet_topup', 'throttle:5,1'])->name('wallet.topup');
    // v5.0: রিওয়ার্ড ব্যালেন্স (রিওয়ার্ড → মেইন ব্যালেন্স)
    Route::get('/rewards', [Shopkeeper\RewardController::class, 'index'])->middleware('feature:sk.rewards')->name('rewards.index');
    Route::post('/rewards/convert', [Shopkeeper\RewardController::class, 'convert'])->middleware(['feature:sk.rewards', 'throttle:6,1'])->name('rewards.convert');
    Route::get('/statement', [Shopkeeper\AccountController::class, 'statement'])->middleware('feature:sk.statement')->name('statement');

    Route::middleware('feature:sk.installments')->group(function () {
        Route::get('/installments', [Shopkeeper\InstallmentController::class, 'index'])->name('installments.index');
        Route::get('/installments/{plan}', [Shopkeeper\InstallmentController::class, 'show'])->name('installments.show');
        Route::post('/installments/{plan}/pay', [Shopkeeper\InstallmentController::class, 'pay'])->middleware('throttle:5,1')->name('installments.pay');
        Route::get('/pay', [Shopkeeper\InstallmentController::class, 'payLink'])->name('pay'); // রিমাইন্ডার SMS এর লিংক
        Route::get('/receipts/{payment}', [Shopkeeper\InstallmentController::class, 'receipt'])->name('receipts.show');
    });

    // ক্রেডিট অ্যাকাউন্ট: লিমিট, যাচাইয়ের অবস্থা, ক্রেডিট আবেদন, পরিশোধের হিস্টরি
    Route::get('/credit', [Shopkeeper\CreditController::class, 'index'])->middleware('feature:sk.credit')->name('credit.index');
    Route::post('/credit/apply', [Shopkeeper\CreditController::class, 'apply'])->middleware(['feature:sk.credit', 'throttle:3,1'])->name('credit.apply');
    // v6.0: ক্রেডিট/কিস্তির জন্য NID জমা (অ্যাডমিন অনুমোদন দিলে চালু)
    Route::post('/credit/nid', [Shopkeeper\CreditController::class, 'submitNid'])->middleware(['feature:sk.credit', 'throttle:3,1'])->name('credit.nid');

    Route::get('/vouchers/{voucher}/download', [Shopkeeper\VoucherController::class, 'download'])->middleware('feature:sk.voucher_download')->name('vouchers.download');
    Route::get('/my-vouchers', [Shopkeeper\VoucherController::class, 'index'])->middleware('feature:sk.voucher_download')->name('vouchers.mine'); // v6.0

    Route::get('/my-shop', [Shopkeeper\AccountController::class, 'myShop'])->middleware('feature:sk.my_shop')->name('my-shop');
    Route::get('/settings', [Shopkeeper\AccountController::class, 'settings'])->middleware('feature:sk.settings')->name('settings');
    Route::put('/settings', [Shopkeeper\AccountController::class, 'updateSettings'])->middleware('feature:sk.settings')->name('settings.update');

    // সহায়তা (সাপোর্ট টিকেট) → শপ ম্যানেজার + অ্যাডমিন দেখে
    Route::middleware('feature:sk.support')->group(function () {
        Route::get('/support', [Shopkeeper\SupportController::class, 'index'])->name('support.index');
        Route::get('/support/new', [Shopkeeper\SupportController::class, 'create'])->name('support.create');
        Route::post('/support', [Shopkeeper\SupportController::class, 'store'])->middleware('throttle:10,1')->name('support.store');
        Route::get('/support/{ticket}', [Shopkeeper\SupportController::class, 'show'])->name('support.show');
        Route::post('/support/{ticket}/reply', [Shopkeeper\SupportController::class, 'reply'])->middleware('throttle:20,1')->name('support.reply');
        Route::post('/support/{ticket}/close', [Shopkeeper\SupportController::class, 'close'])->name('support.close');
    });

    Route::get('/profile', [Shopkeeper\ProfileController::class, 'show'])->name('profile');
    Route::put('/profile/password', [Shopkeeper\ProfileController::class, 'password'])->name('profile.password');
});

// ---------- অ্যাডমিন / শপ ম্যানেজার ----------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminLoginController::class, 'show'])->name('login');
        Route::post('/login', [AdminLoginController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
        Route::get('/login/verify', [AdminLoginController::class, 'twoFactorForm'])->name('2fa');
        Route::post('/login/verify', [AdminLoginController::class, 'twoFactor'])->middleware('throttle:10,1')->name('2fa.submit');
    });

    // সব স্টাফ (ফিল্ড টিমসহ): লগআউট ও ড্যাশবোর্ড (ফিল্ড টিম নিজের ড্যাশবোর্ডে যায়)
    Route::middleware(['auth', 'role:super_admin,admin,shop_manager,field_manager,field_officer,zonal_manager,delivery_man,supplier'])->group(function () {
        Route::post('/logout', [AdminLoginController::class, 'logout'])->name('logout');
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    });

    // ---------- ফিল্ড টিম: ক্রেডিট যাচাই (অ্যাডমিন + ফিল্ড ম্যানেজার + ফিল্ড অফিসার) ----------
    Route::prefix('field')->name('field.')->middleware(['auth', 'role:super_admin,admin,field_manager,field_officer'])->group(function () {
        Route::get('/', [Field\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/verifications', [Field\VerificationController::class, 'index'])->name('verifications.index');
        Route::post('/verifications', [Field\VerificationController::class, 'store'])->name('verifications.store');
        Route::get('/verifications/{fieldVerification}', [Field\VerificationController::class, 'show'])->name('verifications.show');
        Route::post('/verifications/{fieldVerification}/assign', [Field\VerificationController::class, 'assign'])->name('verifications.assign');
        Route::get('/verifications/{fieldVerification}/visit', [Field\VerificationController::class, 'visitForm'])->name('verifications.visit');
        Route::post('/verifications/{fieldVerification}/visit', [Field\VerificationController::class, 'storeVisit'])->middleware('throttle:10,1')->name('verifications.visit.store');
        Route::post('/verifications/{fieldVerification}/forward', [Field\VerificationController::class, 'forward'])->name('verifications.forward');
        Route::post('/verifications/{fieldVerification}/send-back', [Field\VerificationController::class, 'sendBack'])->name('verifications.send-back');
        Route::post('/verifications/{fieldVerification}/approve', [Field\VerificationController::class, 'approve'])->middleware('role:super_admin,admin')->name('verifications.approve');
        Route::post('/verifications/{fieldVerification}/reject', [Field\VerificationController::class, 'reject'])->middleware('role:super_admin,admin')->name('verifications.reject');
        Route::get('/visits/{fieldVisit}/photo/{index}', [Field\VerificationController::class, 'photo'])->whereNumber('index')->name('visits.photo');
        Route::get('/kyc/{kycRequest}/{side}', [Field\VerificationController::class, 'kycFile'])->whereIn('side', ['front', 'back', 'selfie'])->name('kyc.file'); // v6.0: গ্রাহকের জমা দেওয়া NID ছবি
        Route::get('/team', [Field\TeamController::class, 'index'])->middleware('role:super_admin,admin,field_manager')->name('team.index');
        Route::post('/team', [Field\TeamController::class, 'store'])->middleware('role:super_admin,admin,field_manager')->name('team.store');
        Route::put('/team/{member}', [Field\TeamController::class, 'update'])->middleware('role:super_admin,admin,field_manager')->name('team.update');
        Route::get('/performance', [Field\TeamController::class, 'performance'])->middleware('role:super_admin,admin,field_manager')->name('performance');
    });

    // ---------- v5.0: প্রোডাক্ট (অ্যাডমিন, শপ ম্যানেজার নিজের, জোনাল ম্যানেজার নিজের জেলার) ----------
    Route::middleware(['auth', 'role:super_admin,admin,shop_manager,zonal_manager'])->group(function () {
        Route::get('/products', [Admin\ProductController::class, 'index'])->middleware('feature:mg.products')->name('products.index');
        Route::get('/products/create', [Admin\ProductController::class, 'create'])->middleware('feature:mg.products,mg.product_add')->name('products.create');
        Route::post('/products', [Admin\ProductController::class, 'store'])->middleware('feature:mg.products,mg.product_add')->name('products.store');
        Route::get('/products/{product}/edit', [Admin\ProductController::class, 'edit'])->middleware('feature:mg.products,mg.product_add')->name('products.edit');
        Route::put('/products/{product}', [Admin\ProductController::class, 'update'])->middleware('feature:mg.products,mg.product_add')->name('products.update');
    });

    // ---------- v5.0: জোনাল ম্যানেজার (একটা জেলার প্যানেল) ----------
    Route::prefix('zone')->name('zone.')->middleware(['auth', 'role:zonal_manager,super_admin,admin'])->group(function () {
        Route::get('/', [Admin\ZoneController::class, 'dashboard'])->name('dashboard');
        Route::get('/orders', [Admin\ZoneController::class, 'orders'])->name('orders');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('/vouchers/{voucher}/download', [Admin\VoucherController::class, 'download'])->name('vouchers.download');
        Route::post('/orders/{order}/status', [Admin\ZoneController::class, 'status'])->name('orders.status');
        Route::get('/shopkeepers', [Admin\ZoneController::class, 'shopkeepers'])->name('shopkeepers');
        Route::get('/team', [Admin\ZoneController::class, 'team'])->name('team');
        Route::post('/team', [Admin\ZoneController::class, 'storeMember'])->name('team.store');
        Route::put('/team/{member}', [Admin\ZoneController::class, 'updateMember'])->name('team.update');
        Route::get('/suppliers', [Admin\ZoneController::class, 'suppliers'])->name('suppliers');
    });

    // ---------- v5.0: ডেলিভারি (ডেলিভারি ম্যানের প্যানেল + অ্যাডমিন/জোনাল/শপ ম্যানেজারের অ্যাসাইন) ----------
    Route::prefix('delivery')->name('delivery.')->middleware(['auth', 'role:delivery_man'])->group(function () {
        Route::get('/', [Admin\DeliveryController::class, 'dashboard'])->name('dashboard');
        Route::post('/{order}/pickup', [Admin\DeliveryController::class, 'pickup'])->name('pickup');
        Route::post('/{order}/otp', [Admin\DeliveryController::class, 'otp'])->middleware('throttle:6,1')->name('otp');
        Route::post('/{order}/deliver', [Admin\DeliveryController::class, 'deliver'])->middleware('throttle:20,1')->name('deliver');
    });
    Route::middleware(['auth', 'role:super_admin,admin,shop_manager,zonal_manager'])->group(function () {
        Route::get('/deliveries', [Admin\DeliveryController::class, 'index'])->name('deliveries.index');
        Route::post('/orders/{order}/assign-delivery', [Admin\DeliveryController::class, 'assign'])->name('orders.assign-delivery');
    });

    // ---------- v5.0: সাপ্লায়ারের নিজের প্যানেল ----------
    Route::prefix('supplier')->name('supplier.')->middleware(['auth', 'role:supplier'])->group(function () {
        Route::get('/', [Admin\SupplierPanelController::class, 'dashboard'])->name('dashboard');
        Route::get('/orders', [Admin\SupplierPanelController::class, 'orders'])->name('orders');
        Route::get('/orders/{supplyOrder}', [Admin\SupplierPanelController::class, 'show'])->name('orders.show');
        Route::post('/orders/{supplyOrder}/accept', [Admin\SupplierPanelController::class, 'accept'])->name('orders.accept');
        Route::post('/orders/{supplyOrder}/ready', [Admin\SupplierPanelController::class, 'ready'])->name('orders.ready');
        Route::get('/accounts', [Admin\SupplierPanelController::class, 'accounts'])->name('accounts');
        Route::post('/accounts', [Admin\SupplierPanelController::class, 'storeAccount'])->name('accounts.store');
        Route::post('/accounts/{account}/default', [Admin\SupplierPanelController::class, 'defaultAccount'])->name('accounts.default');
        Route::delete('/accounts/{account}', [Admin\SupplierPanelController::class, 'destroyAccount'])->name('accounts.destroy');
        Route::get('/payouts', [Admin\SupplierPanelController::class, 'payouts'])->name('payouts');
        Route::post('/payouts/withdraw', [Admin\SupplierPanelController::class, 'withdraw'])->middleware('throttle:6,1')->name('payouts.withdraw');
        Route::post('/payouts/{payout}/account', [Admin\SupplierPanelController::class, 'payoutAccount'])->name('payouts.account');
    });

    Route::middleware(['auth', 'role:super_admin,admin,shop_manager'])->group(function () {

        // v6.1: ভিজিটর ও অর্ডার রিপোর্ট (শপ ম্যানেজার নিজের শপের), অর্ডার "ফেক" চিহ্ন
        Route::get('/analytics', [Admin\AnalyticsController::class, 'index'])->name('analytics.index');
        Route::post('/orders/{order}/fake', [Admin\AnalyticsController::class, 'markFake'])->middleware('feature:mg.orders')->name('orders.fake');

        // দোকানদার: তালিকা, ভেরিফিকেশন, ক্রেডিট
        Route::get('/search', Admin\SearchController::class)->middleware('feature:mg.search')->name('search');

        Route::get('/shopkeepers', [Admin\ShopkeeperController::class, 'index'])->middleware('feature:mg.shopkeepers')->name('shopkeepers.index');
        Route::get('/shopkeepers/{user}', [Admin\ShopkeeperController::class, 'show'])->middleware('feature:mg.shopkeepers')->withTrashed()->name('shopkeepers.show'); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো লিংকও খোলে
        Route::middleware('feature:mg.shopkeepers,mg.shopkeeper_verify')->group(function () {
            Route::post('/shopkeepers/{user}/approve', [Admin\ShopkeeperController::class, 'approve'])->name('shopkeepers.approve');
            Route::post('/shopkeepers/{user}/reject', [Admin\ShopkeeperController::class, 'reject'])->name('shopkeepers.reject');
            Route::post('/shopkeepers/{user}/recommend', [Admin\ShopkeeperController::class, 'recommend'])->name('shopkeepers.recommend');
        });
        Route::get('/files/{type}/{id}', [Admin\PrivateFileController::class, 'show'])->name('files.show');

        // শপ ম্যানেজার রিপোর্ট: চার্ট, বিক্রি, স্টক, আদায়, রসিদ (মাসিক/যেকোনো সময়, প্রিন্টযোগ্য)
        Route::get('/shop-reports', [Admin\ShopReportController::class, 'index'])->middleware('feature:mg.shop_report')->name('shop-reports.index');
        Route::get('/shop-reports/{shop}', [Admin\ShopReportController::class, 'show'])->middleware('feature:mg.shop_report')->name('shop-reports.show');
        Route::get('/shop-reports/{shop}/print', [Admin\ShopReportController::class, 'print'])->middleware('feature:mg.shop_report')->name('shop-reports.print');

        // v4.1: ক্রয় হিসাব (কোন প্রোডাক্ট কত দিয়ে কেনা), শপ ম্যানেজারের প্রফিট ও উইথড্র, PDF স্টেটমেন্ট
        Route::get('/purchases', [Admin\PurchaseController::class, 'index'])->middleware('feature:mg.purchases')->name('purchases.index');
        Route::post('/purchases', [Admin\PurchaseController::class, 'store'])->middleware('feature:mg.purchases,mg.stock_edit')->name('purchases.store');
        Route::get('/purchases/print', [Admin\PurchaseController::class, 'print'])->middleware('feature:mg.purchases')->name('purchases.print');
        Route::get('/earnings', [Admin\EarningController::class, 'index'])->middleware(['role:shop_manager', 'feature:mg.earnings'])->name('earnings.index');
        Route::post('/earnings/withdraw', [Admin\EarningController::class, 'withdraw'])->middleware(['role:shop_manager', 'feature:mg.earnings', 'throttle:6,1'])->name('earnings.withdraw');
        Route::get('/earnings/statement.pdf', [Admin\EarningController::class, 'pdf'])->middleware('feature:mg.earnings')->name('earnings.pdf');
        // প্রোডাক্ট/ক্যাটাগরি (ম্যানেজার শুধু দেখতে পারে)
        Route::get('/categories', [Admin\CategoryController::class, 'index'])->middleware('feature:mg.categories')->name('categories.index');

        // স্টক
        Route::get('/stocks', [Admin\StockController::class, 'index'])->middleware('feature:mg.stocks')->name('stocks.index');
        Route::post('/stocks/in', [Admin\StockController::class, 'stockIn'])->middleware('feature:mg.stocks,mg.stock_edit')->name('stocks.in');
        Route::post('/stocks/adjust', [Admin\StockController::class, 'adjust'])->middleware('feature:mg.stocks,mg.stock_edit')->name('stocks.adjust');
        Route::get('/stocks/movements', [Admin\StockController::class, 'movements'])->middleware('feature:mg.stocks')->name('stocks.movements');

        // অর্ডার
        Route::get('/orders', [Admin\OrderController::class, 'index'])->middleware('feature:mg.orders')->name('orders.index');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->middleware('feature:mg.orders')->name('orders.show');
        Route::get('/orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->middleware('feature:mg.orders')->name('orders.invoice');
        Route::post('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->middleware('feature:mg.orders,mg.order_status')->name('orders.status');
        Route::post('/orders/{order}/delivery-otp', [Admin\OrderController::class, 'sendDeliveryOtp'])->middleware(['feature:mg.orders,mg.order_status,mg.delivery_otp', 'throttle:6,1'])->name('orders.delivery-otp');
        Route::post('/orders/{order}/cancel', [Admin\OrderController::class, 'cancel'])->middleware('feature:mg.orders,mg.order_status')->name('orders.cancel');

        // কিস্তি / ডিউ লিস্ট / ম্যানুয়াল কালেকশন
        Route::get('/installments', [Admin\InstallmentController::class, 'index'])->middleware('feature:mg.installments')->name('installments.index');
        Route::get('/plans', [Admin\InstallmentController::class, 'plans'])->middleware('feature:mg.plans')->name('plans.index');
        Route::get('/plans/{plan}', [Admin\InstallmentController::class, 'show'])->middleware('feature:mg.plans')->name('plans.show');
        Route::post('/plans/{plan}/manual-payment', [Admin\InstallmentController::class, 'manualPayment'])
            ->middleware(['feature:mg.manual_payment', 'throttle:20,1'])->name('plans.manual-payment');
        Route::post('/plans/{plan}/notes', [Admin\InstallmentController::class, 'note'])->middleware('feature:mg.collection_notes')->name('plans.notes');
        Route::post('/payments/{payment}/reversal', [Admin\InstallmentController::class, 'requestReversal'])->middleware('feature:mg.reversal_request')->name('payments.reversal');
        Route::get('/payments/{payment}/receipt', [Admin\InstallmentController::class, 'receipt'])->name('payments.receipt');
        Route::get('/due-print', [Admin\InstallmentController::class, 'printDue'])->middleware('feature:mg.due_print')->name('installments.print');

        // দিনশেষে ক্যাশ জমা
        Route::get('/cash-handovers', [Admin\CashHandoverController::class, 'index'])->middleware('feature:mg.cash_handover')->name('cash-handovers.index');
        Route::post('/cash-handovers', [Admin\CashHandoverController::class, 'store'])->middleware('feature:mg.cash_handover')->name('cash-handovers.store');

        // পেমেন্ট ও ওয়ালেট লেনদেন
        Route::get('/payments', [Admin\PaymentController::class, 'index'])->middleware('feature:mg.payments')->name('payments.index');
        Route::get('/wallet-transactions', [Admin\PaymentController::class, 'walletTransactions'])->middleware('feature:mg.wallet')->name('wallet.index');

        // ভাউচার
        Route::get('/vouchers', [Admin\VoucherController::class, 'index'])->middleware('feature:mg.vouchers')->name('vouchers.index');
        Route::get('/vouchers/{voucher}/download', [Admin\VoucherController::class, 'download'])->middleware('feature:mg.vouchers')->name('vouchers.download');

        // রিপোর্ট (?export=csv দিলে CSV ডাউনলোড)
        Route::get('/reports', [Admin\ReportController::class, 'index'])->middleware('feature:mg.reports')->name('reports.index');
        Route::get('/reports/{report}', [Admin\ReportController::class, 'show'])
            ->whereIn('report', ['sales', 'collection', 'overdue', 'credit-exposure', 'shop-performance', 'wallet-statement'])
            ->middleware('feature:mg.reports')->name('reports.show');

        // সাপোর্ট টিকেট (ম্যানেজার নিজের শপের, অ্যাডমিন সব)
        Route::middleware('feature:mg.support')->group(function () {
            Route::get('/support', [Admin\SupportController::class, 'index'])->name('support.index');
            Route::get('/support/{ticket}', [Admin\SupportController::class, 'show'])->name('support.show');
            Route::post('/support/{ticket}/reply', [Admin\SupportController::class, 'reply'])->middleware('throttle:30,1')->name('support.reply');
            Route::post('/support/{ticket}/status', [Admin\SupportController::class, 'status'])->name('support.status');
        });

        // ---------- সুপার অ্যাডমিন + অ্যাডমিন ----------
        Route::middleware('role:super_admin,admin')->group(function () {
            Route::post('/shopkeepers/{user}/credit-revoke', [Field\VerificationController::class, 'revoke'])->name('shopkeepers.credit-revoke');
            // v6.0: NID যাচাই (ক্রেডিট/কিস্তি চালুর আগে) — দোকানদার + সাধারণ কাস্টমার
            Route::get('/kyc', [Admin\KycController::class, 'index'])->name('kyc.index');
            Route::get('/kyc/{kyc}', [Admin\KycController::class, 'show'])->name('kyc.show');
            Route::get('/kyc/{kyc}/file/{type}', [Admin\KycController::class, 'file'])->whereIn('type', ['front', 'back', 'selfie'])->name('kyc.file');
            Route::post('/kyc/{kyc}/approve', [Admin\KycController::class, 'approve'])->name('kyc.approve');
            Route::post('/kyc/{kyc}/reject', [Admin\KycController::class, 'reject'])->name('kyc.reject');
            Route::resource('cashback', Admin\CashbackController::class)->except(['show'])->parameters(['cashback' => 'offer']);
            Route::post('/cashback/{offer}/toggle', [Admin\CashbackController::class, 'toggle'])->name('cashback.toggle');
            Route::get('/profit', [Admin\ProfitController::class, 'index'])->name('profit.index');
            Route::get('/manager-commissions', [Admin\ManagerCommissionController::class, 'index'])->name('manager-commissions.index');
            Route::get('/gateway-report', [Admin\PaymentController::class, 'gatewayReport'])->name('payments.gateway-report');
            Route::post('/shopkeepers/{user}/credit-limit', [Admin\ShopkeeperController::class, 'updateCreditLimit'])->name('shopkeepers.credit-limit');
            Route::post('/shopkeepers/{user}/credit-status', [Admin\ShopkeeperController::class, 'toggleCreditStatus'])->name('shopkeepers.credit-status');
            Route::post('/shopkeepers/{user}/account-status', [Admin\ShopkeeperController::class, 'toggleAccountStatus'])->name('shopkeepers.account-status');
            Route::post('/shopkeepers/{user}/assign-shop', [Admin\ShopkeeperController::class, 'assignShop'])->name('shopkeepers.assign-shop');

            Route::resource('categories', Admin\CategoryController::class)->except(['index', 'show']);
            Route::delete('/products/{product}', [Admin\ProductController::class, 'destroy'])->name('products.destroy');
            Route::post('/shops/districts', [Admin\ShopController::class, 'createDistrictShops'])->name('shops.districts');
            Route::resource('shops', Admin\ShopController::class)->except(['show']);
            Route::resource('managers', Admin\ManagerController::class)->except(['show']);

            Route::post('/vouchers/{voucher}/regenerate', [Admin\VoucherController::class, 'regenerate'])->name('vouchers.regenerate');

            // ---------- v5.0: সাপ্লায়ার, সাপ্লাই অর্ডার, সাপ্লায়ার পেমেন্ট, জোনাল/ডেলিভারি টিম, রিওয়ার্ড ----------
            Route::get('/supply-orders', [Admin\SupplierController::class, 'orders'])->name('supply-orders.index');
            Route::get('/supplier-payouts', [Admin\SupplierController::class, 'payouts'])->name('supplier-payouts.index');
            Route::post('/supplier-payouts/settle', [Admin\SupplierController::class, 'settle'])->name('supplier-payouts.settle');
            Route::post('/supplier-payouts/{payout}/pay', [Admin\SupplierController::class, 'pay'])->name('supplier-payouts.pay');
            Route::post('/supplier-payouts/{payout}/reject', [Admin\SupplierController::class, 'reject'])->name('supplier-payouts.reject');
            Route::get('/supplier-payouts/print', [Admin\SupplierController::class, 'printPayouts'])->name('supplier-payouts.print');
            Route::resource('suppliers', Admin\SupplierController::class)->except(['destroy']);
            Route::get('/team', [Admin\TeamController::class, 'index'])->name('team.index');
            Route::post('/team', [Admin\TeamController::class, 'store'])->name('team.store');
            Route::put('/team/{member}', [Admin\TeamController::class, 'update'])->name('team.update');
            Route::get('/rewards', [Admin\RewardController::class, 'index'])->name('rewards.index');

            Route::get('/activity-logs', [Admin\ActivityLogController::class, 'index'])->name('activity-logs.index');
            Route::get('/sms-logs', [Admin\ActivityLogController::class, 'sms'])->name('sms-logs.index');


            // ---------- v1.1 / নতুন ----------
            Route::resource('banners', Admin\BannerController::class)->except(['show']);
            Route::post('/banners/{banner}/toggle', [Admin\BannerController::class, 'toggle'])->name('banners.toggle');
            Route::post('/banner-settings', [Admin\BannerController::class, 'settings'])->name('banners.settings');
            Route::resource('coupons', Admin\CouponController::class)->except(['show']);
            Route::get('/payment-requests', [Admin\PaymentRequestController::class, 'index'])->name('payment-requests.index');
            Route::post('/payment-requests/{paymentRequest}/approve', [Admin\PaymentRequestController::class, 'approve'])->name('payment-requests.approve');
            Route::post('/payment-requests/{paymentRequest}/reject', [Admin\PaymentRequestController::class, 'reject'])->name('payment-requests.reject');
            Route::get('/payment-requests/{paymentRequest}/proof', [Admin\PaymentRequestController::class, 'proof'])->name('payment-requests.proof');
            Route::get('/notices', [Admin\NoticeController::class, 'index'])->name('notices.index');
            Route::post('/notices', [Admin\NoticeController::class, 'store'])->name('notices.store');
            Route::post('/notices/{notice}/toggle', [Admin\NoticeController::class, 'toggle'])->name('notices.toggle');
            Route::delete('/notices/{notice}', [Admin\NoticeController::class, 'destroy'])->name('notices.destroy');
            Route::post('/cash-handovers/{cashHandover}/receive', [Admin\CashHandoverController::class, 'receive'])->name('cash-handovers.receive');
            Route::post('/installments/{installment}/waive', [Admin\InstallmentController::class, 'waive'])->name('installments.waive');
            Route::post('/plans/{plan}/reschedule', [Admin\InstallmentController::class, 'reschedule'])->name('plans.reschedule');
            Route::post('/payments/{payment}/reversal/decide', [Admin\InstallmentController::class, 'decideReversal'])->name('payments.reversal.decide');
            Route::get('/reversals', [Admin\PaymentController::class, 'reversals'])->name('reversals.index');
            Route::get('/login-logs', [Admin\ActivityLogController::class, 'logins'])->name('login-logs.index');
            Route::get('/ipn-logs', [Admin\ActivityLogController::class, 'ipn'])->name('ipn-logs.index');

            // ---------- শুধু সুপার অ্যাডমিন (মালিক): ফাইন্যান্সিয়াল সেটিংস, পেমেন্ট গেটওয়ে, অ্যাডমিন তৈরি ----------
            Route::middleware('role:super_admin')->group(function () {
                Route::post('/shopkeepers/{user}/wallet-adjust', [Admin\PaymentController::class, 'walletAdjust'])->name('shopkeepers.wallet-adjust');
                Route::delete('/shopkeepers/{user}', [Admin\ShopkeeperController::class, 'destroy'])->name('shopkeepers.destroy'); // v6.1: অ্যাকাউন্ট পুরোপুরি ডিলিট
                Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
                // v5.0: লোন মেয়াদ (১০/২০/৩০ দিন), রিওয়ার্ড, মিনিমাম অর্ডার, ক্রেডিট বৃদ্ধি, জেলাভিত্তিক প্রোডাক্ট
                Route::get('/business-settings', [Admin\BusinessSettingController::class, 'edit'])->name('business.edit');
                Route::put('/business-settings', [Admin\BusinessSettingController::class, 'update'])->name('business.update');
                Route::post('/rewards/adjust/{user}', [Admin\RewardController::class, 'adjust'])->name('rewards.adjust');
                Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
                // ফিচার পারমিশন (দোকানদার/ম্যানেজারের প্রতিটা অপশন অন-অফ) + টেস্ট SMS
                Route::get('/features', [Admin\FeatureController::class, 'edit'])->name('features.edit');
                Route::put('/features', [Admin\FeatureController::class, 'update'])->name('features.update');
                Route::post('/sms-test', [Admin\FeatureController::class, 'testSms'])->middleware('throttle:5,1')->name('sms-test');
                Route::resource('payment-methods', Admin\PaymentMethodController::class)->except(['show']);
                // v6.1: OTP ও SMS নিয়ন্ত্রণ, এগ্রিমেন্ট এডিটর, SEO + Pixel, প্রোডাক্টের ছবির সাইজ
                Route::get('/otp-sms', [Admin\SiteController::class, 'otp'])->name('otp.edit');
                Route::put('/otp-sms', [Admin\SiteController::class, 'saveOtp'])->name('otp.update');
                Route::get('/agreement', [Admin\SiteController::class, 'agreement'])->name('agreement.edit');
                Route::put('/agreement', [Admin\SiteController::class, 'saveAgreement'])->name('agreement.update');
                Route::get('/agreement/preview', [Admin\SiteController::class, 'agreementPreview'])->name('agreement.preview');
                Route::get('/seo', [Admin\SiteController::class, 'seo'])->name('seo.edit');
                Route::put('/seo', [Admin\SiteController::class, 'saveSeo'])->name('seo.update');
                Route::get('/product-display', [Admin\SiteController::class, 'display'])->name('display.edit');
                Route::put('/product-display', [Admin\SiteController::class, 'saveDisplay'])->name('display.update');
                Route::get('/setup/{tab?}', [Admin\IntegrationController::class, 'edit'])->name('integrations.edit');
                Route::put('/setup/{tab}', [Admin\IntegrationController::class, 'update'])->name('integrations.update');
                Route::post('/setup/test/{gateway}', [Admin\IntegrationController::class, 'test'])->middleware('throttle:10,1')->name('integrations.test');
                // v6.0: ওয়েব অ্যাপ কিট টুকরো টুকরো আপলোড (১ MB করে) — XAMPP এর ২ MB আপলোড সীমা থাকলেও যত বড় কিটই হোক আপলোড হয়
                Route::post('/setup/app/kit-chunk', [Admin\IntegrationController::class, 'kitChunk'])->middleware('throttle:3000,1')->name('integrations.kit-chunk');
                Route::resource('card-gateways', Admin\CardGatewayController::class)->except(['show', 'index']);
                Route::post('/card-gateways/{card_gateway}/test', [Admin\CardGatewayController::class, 'test'])->middleware('throttle:10,1')->name('card-gateways.test');
                Route::put('/profit/settings', [Admin\ProfitController::class, 'settings'])->name('profit.settings');
                Route::post('/profit/run', [Admin\ProfitController::class, 'run'])->middleware('throttle:5,1')->name('profit.run');
                // v4.1: দোকানদারভিত্তিক আলাদা প্রফিট রেট
                Route::put('/profit/rates', [Admin\ProfitController::class, 'saveRates'])->name('profit.rates');
                Route::post('/profit/top-sellers', [Admin\ProfitController::class, 'topSellers'])->name('profit.top-sellers');
                Route::post('/shopkeepers/{user}/profit-rate', [Admin\ProfitController::class, 'saveRate'])->name('shopkeepers.profit-rate');
                // v4.1: শপ ম্যানেজারের প্রফিট সেটিং, মাসের প্রফিট জমা, উইথড্র পরিশোধ
                Route::put('/manager-commissions/settings', [Admin\ManagerCommissionController::class, 'settings'])->name('manager-commissions.settings');
                Route::post('/manager-commissions/run', [Admin\ManagerCommissionController::class, 'run'])->middleware('throttle:10,1')->name('manager-commissions.run');
                Route::post('/manager-commissions/rate/{user}', [Admin\ManagerCommissionController::class, 'rate'])->name('manager-commissions.rate');
                Route::post('/manager-withdrawals/{withdrawal}/pay', [Admin\ManagerCommissionController::class, 'pay'])->name('manager-withdrawals.pay');
                Route::post('/manager-withdrawals/{withdrawal}/reject', [Admin\ManagerCommissionController::class, 'reject'])->name('manager-withdrawals.reject');
                Route::resource('admins', Admin\StaffController::class)->except(['show'])->parameters(['admins' => 'admin']);
            });
        });
    });
});
