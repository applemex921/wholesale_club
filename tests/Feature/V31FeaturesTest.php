<?php

namespace Tests\Feature;

use App\Models\CardGateway;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\User;
use App\Services\CreditService;
use App\Services\PaymentService;
use App\Services\StockService;
use App\Services\WalletService;
use Database\Seeders\CountrySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * v3.1: প্রোডাক্টে ছাড় % ও একাধিক ছবি, রেজিস্টারে দেশ, OTP স্ক্রিনে না দেখানো, অ্যাপের ভেতরে "অ্যাপ নিন" লুকানো,
 * ডেস্কটপ অ্যাপ ডাউনলোড, নগদ / aamarPay / shurjoPay / ব্যাংক কার্ড (MPGS) পেমেন্ট (গেটওয়ে Http::fake দিয়ে)।
 * চালাও: php artisan test --filter=V31FeaturesTest
 */
class V31FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;
    private Product $oil;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed([CountrySeeder::class, LocationSeeder::class, SettingSeeder::class]);

        $this->admin = User::create(['name' => 'Admin', 'phone' => '01700000000', 'password' => 'admin12345', 'role' => 'super_admin', 'status' => 'active']);
        $this->shop = Shop::create(['name' => 'Shop 1', 'upazila_id' => 1, 'is_default' => true]);
        $cat = Category::create(['name' => 'Oil', 'slug' => 'oil']);
        $this->oil = Product::create(['category_id' => $cat->id, 'name' => 'Soybean Oil', 'sku' => 'OIL', 'price' => 900, 'discount_percent' => 10]);
        app(StockService::class)->stockIn($this->shop->id, $this->oil->id, 20);
    }

    private function shopkeeper(string $phone = '01911111111'): User
    {
        $user = User::create(['name' => 'SK', 'phone' => $phone, 'password' => 'secret123', 'role' => 'shopkeeper', 'status' => 'active', 'phone_verified_at' => now()]);
        ShopkeeperProfile::create(['user_id' => $user->id, 'business_name' => 'B', 'owner_name' => 'O', 'address' => 'Bazar',
            'upazila_id' => 1, 'shop_id' => $this->shop->id, 'verification_status' => 'approved']);
        app(CreditService::class)->setLimit($user, 10000);
        ShopkeeperProfile::where('user_id', $user->id)->update(['credit_verified_at' => now(), 'nid_verified_at' => now()]); // v4: ফিল্ড যাচাই সম্পন্ন

        return $user;
    }

    public function test_product_discount_is_used_in_catalog_cart_and_order(): void
    {
        $this->assertSame('810.00', $this->oil->salePrice());
        $user = $this->shopkeeper();
        app(WalletService::class)->credit($user, 5000, 'admin_adjust');
        $this->actingAs($user);

        $this->get('/products')->assertOk()->assertSee('-10%')->assertSee('810.00');
        $this->post('/cart', ['product_id' => $this->oil->id, 'qty' => 2]);
        $this->post('/checkout', ['payment_type' => 'wallet', 'items' => [$this->oil->id => 2], 'customer_name' => 'C', 'business_name' => 'B', 'address' => 'Bazar', 'contact_phone' => '01911111111', 'terms' => '1'])
            ->assertSessionHasNoErrors();
        $order = $user->orders()->latest('id')->firstOrFail();
        $this->assertSame(0, \App\Support\Money::cmp($order->total, 1620));
        $this->assertSame(0, \App\Support\Money::cmp($order->items()->first()->unit_price, 810));
    }

    public function test_admin_uploads_multiple_product_images_and_reorders(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/products', [
            'name' => 'Ghee', 'sku' => 'GHEE', 'category_id' => $this->oil->category_id, 'price' => 1400, 'unit' => 'pcs', 'status' => 'active',
            'discount_percent' => 5, 'min_order_qty' => 1, 'qty_step' => 1,
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'), UploadedFile::fake()->image('c.jpg')],
        ])->assertRedirect(route('admin.products.index'));
        $p = Product::where('sku', 'GHEE')->firstOrFail();
        $this->assertSame(3, $p->images()->count());
        $this->assertSame($p->images()->orderBy('sort')->first()->path, $p->image);
        $this->assertSame('1330.00', $p->salePrice());

        [$a, $b, $c] = $p->images()->orderBy('sort')->get()->all();
        $this->put('/admin/products/' . $p->id, [
            'name' => 'Ghee', 'sku' => 'GHEE', 'category_id' => $p->category_id, 'price' => 1400, 'unit' => 'pcs', 'status' => 'active',
            'discount_percent' => 0, 'min_order_qty' => 1, 'qty_step' => 1,
            'remove_images' => [$a->id], 'image_order' => [$c->id, $b->id],
        ])->assertRedirect();
        $p->refresh();
        $this->assertSame([$c->id, $b->id], $p->images()->orderBy('sort')->pluck('id')->all());
        $this->assertSame($c->path, $p->image);
        Storage::disk('public')->assertMissing($a->path);
    }

    public function test_register_needs_country_first_and_shows_its_language(): void
    {
        $this->get('/register')->assertOk()->assertSee('lang="en"', false)->assertSee('Choose your country first to start registration.')
            ->assertDontSee('name="business_name"', false);
        $this->get('/locale/country/1');
        $this->get('/register')->assertOk()->assertSee('lang="bn"', false)->assertSee('name="business_name"', false);
        $this->post('/register', ['name' => 'X'])->assertSessionHasErrors('country_id');
    }

    public function test_otp_is_not_shown_on_screen_unless_test_switch_is_on(): void
    {
        Setting::set('sms_driver', 'log');
        $user = User::create(['name' => 'SK', 'phone' => '01955555555', 'password' => 'secret123', 'role' => 'shopkeeper', 'status' => 'active']);
        $this->post('/login', ['phone' => '01955555555', 'password' => 'secret123'])->assertSessionMissing('dev_otp')->assertSessionHas('sms_warning');

        Setting::set('otp_show_on_screen', '1');
        $this->travel(2)->minutes();
        $this->post('/forgot-password', ['phone' => $user->phone]);
        $this->assertNotNull(session('dev_otp'));
    }

    public function test_get_app_button_hidden_inside_app_and_desktop_download(): void
    {
        $this->actingAs($this->admin);
        $this->put('/admin/setup/app', [
            'app_playstore_url' => 'https://play.google.com/store/apps/details?id=x', 'app_button_enabled' => '1', 'app_ua_token' => 'WholesaleClubApp',
            'desktop' => UploadedFile::fake()->create('Wholesale Club Setup.exe', 300, 'application/octet-stream'), 'app_desktop_version' => '1.2.0',
            'apk' => UploadedFile::fake()->create('club.apk', 200, 'application/vnd.android.package-archive'),
        ])->assertRedirect();
        $this->assertNotSame('', Setting::get('app_desktop_path'));

        $user = $this->shopkeeper();
        $this->actingAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('get-app-btn', false)->assertSee('Phone app (Android APK)')->assertDontSee('Laptop / computer app');
        $this->get('/dashboard', ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) WholesaleClubApp/1.0'])->assertDontSee('get-app-btn', false);
        $this->get('/dashboard', ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel; wv) AppleWebKit/537.36'])->assertDontSee('get-app-btn', false);
        $this->get('/dashboard?app=1')->assertDontSee('get-app-btn', false)->assertCookie('wc_app', '1');
        $this->withCookie('wc_app', '1')->get('/dashboard')->assertDontSee('get-app-btn', false);

        $res = $this->get('/app/download/desktop')->assertOk();
        $this->assertStringContainsString('wholesale-club-setup.exe', $res->headers->get('content-disposition'));
        $this->get('/app/download')->assertOk()->assertHeader('content-type', 'application/vnd.android.package-archive');
    }

    public function test_nagad_payment_with_signed_request_and_server_verification(): void
    {
        $merchant = openssl_pkey_new(['private_key_bits' => 2048]);
        $nagadPg = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($merchant, $merchantPriv);
        $pgPub = openssl_pkey_get_details($nagadPg)['key'];
        $merchantPub = openssl_pkey_get_details($merchant)['key'];
        foreach (['nagad_enabled' => '1', 'nagad_sandbox' => '1', 'nagad_merchant_id' => '683002007104225', 'nagad_merchant_number' => '01711428036',
            'nagad_pg_public_key' => $pgPub, 'nagad_merchant_private_key' => $merchantPriv, 'sslc_enabled' => '0'] as $k => $v) {
            Setting::set($k, $v);
        }
        $this->assertArrayHasKey('nagad', PaymentService::onlineGateways());

        Http::fake(function ($request) use ($merchantPub) {
            $url = $request->url();
            if (str_contains($url, 'check-out/initialize')) {
                openssl_public_encrypt(json_encode(['paymentReferenceId' => 'REF123', 'challenge' => 'abc']), $enc, $merchantPub);

                return Http::response(['sensitiveData' => base64_encode($enc), 'signature' => 'x']);
            }
            if (str_contains($url, 'check-out/complete/REF123')) {
                return Http::response(['status' => 'Success', 'callBackUrl' => 'https://sandbox.mynagad.com/pay/REF123']);
            }
            if (str_contains($url, 'verify/payment/REF123')) {
                $tran = Payment::where('gateway', 'nagad')->value('tran_id');

                return Http::response(['status' => 'Success', 'amount' => '500.00', 'orderId' => $tran, 'issuerPaymentRefNo' => 'NG777']);
            }

            return Http::response([], 404);
        });

        $user = $this->shopkeeper();
        $this->actingAs($user)->post('/wallet/topup', ['amount' => 500, 'method' => 'online', 'online_gateway' => 'nagad'])
            ->assertRedirect('https://sandbox.mynagad.com/pay/REF123');
        $p = Payment::where('gateway', 'nagad')->firstOrFail();
        $this->assertSame('REF123', $p->gateway_ref);

        $this->get('/payment/nagad/callback?payment_ref_id=REF123&order_id=' . $p->tran_id . '&status=Success')->assertOk()->assertSee('Payment successful');
        $this->assertSame('success', $p->fresh()->status);
        $this->assertSame(0, \App\Support\Money::cmp($user->fresh()->wallet_balance, 500));
        // একই কলব্যাক আবার এলে টাকা দুবার যোগ হয় না
        $this->get('/payment/nagad/callback?payment_ref_id=REF123&order_id=' . $p->tran_id . '&status=Success');
        $this->assertSame(0, \App\Support\Money::cmp($user->fresh()->wallet_balance, 500));
    }

    public function test_aamarpay_and_shurjopay_verify_amount_before_crediting(): void
    {
        foreach (['aamarpay_enabled' => '1', 'aamarpay_store_id' => 'aamarpaytest', 'aamarpay_signature_key' => 'k',
            'shurjopay_enabled' => '1', 'shurjopay_username' => 'sp_sandbox', 'shurjopay_password' => 'p', 'sslc_enabled' => '0'] as $k => $v) {
            Setting::set($k, $v);
        }
        Http::fake([
            'sandbox.aamarpay.com/jsonpost.php' => Http::response(['result' => 'true', 'payment_url' => 'https://sandbox.aamarpay.com/paynow/x']),
            'sandbox.aamarpay.com/api/v1/trxcheck/*' => fn () => Http::response(['pay_status' => 'Successful', 'amount' => '300.00', 'pg_txnid' => 'AP1',
                'mer_txnid' => Payment::where('gateway', 'aamarpay')->value('tran_id')]),
            'sandbox.shurjopayment.com/api/get_token' => Http::response(['token' => 'T', 'store_id' => 1, 'token_type' => 'Bearer']),
            'sandbox.shurjopayment.com/api/secret-pay' => Http::response(['checkout_url' => 'https://sandbox.shurjopayment.com/spaycheckout/x', 'sp_order_id' => 'SP1']),
            // shurjoPay বলছে ১০০ টাকা এসেছে, কিন্তু পেমেন্ট ছিল ৪০০ → টাকা যোগ হবে না
            'sandbox.shurjopayment.com/api/verification' => fn () => Http::response([['sp_code' => 1000, 'amount' => '100.00', 'bank_trx_id' => 'B1',
                'customer_order_id' => Payment::where('gateway', 'shurjopay')->value('tran_id')]]),
        ]);
        $user = $this->shopkeeper();
        $this->actingAs($user);

        $this->post('/wallet/topup', ['amount' => 300, 'method' => 'online', 'online_gateway' => 'aamarpay'])->assertRedirect('https://sandbox.aamarpay.com/paynow/x');
        $ap = Payment::where('gateway', 'aamarpay')->firstOrFail();
        $this->post('/payment/aamarpay/success', ['mer_txnid' => $ap->tran_id, 'pay_status' => 'Successful'])->assertOk();
        $this->assertSame('success', $ap->fresh()->status);
        $this->assertSame(0, \App\Support\Money::cmp($user->fresh()->wallet_balance, 300));

        $this->post('/wallet/topup', ['amount' => 400, 'method' => 'online', 'online_gateway' => 'shurjopay'])->assertRedirect('https://sandbox.shurjopayment.com/spaycheckout/x');
        $sp = Payment::where('gateway', 'shurjopay')->firstOrFail();
        $this->get('/payment/shurjopay/' . $sp->tran_id . '?order_id=SP1')->assertOk();
        $this->assertSame('failed', $sp->fresh()->status);
        $this->assertSame(0, \App\Support\Money::cmp($user->fresh()->wallet_balance, 300));
    }

    public function test_bank_card_gateway_mpgs_flow(): void
    {
        Setting::set('sslc_enabled', '0');
        $this->actingAs($this->admin)->post('/admin/card-gateways', [
            'bank_name' => 'Eastern Bank PLC (EBL)', 'display_name' => 'Visa / Mastercard (EBL)', 'base_url' => 'https://test-gateway.mastercard.com',
            'merchant_id' => 'TESTEBL', 'api_password' => 'secret', 'api_version' => 72, 'operation' => 'PURCHASE', 'is_active' => '1',
        ])->assertRedirect();
        $card = CardGateway::firstOrFail();
        $this->assertNotSame('secret', \DB::table('card_gateways')->value('api_password')); // এনক্রিপ্ট করা
        $this->get('/admin/setup/payments')->assertOk()->assertSee('Eastern Bank PLC (EBL)');

        Http::fake([
            'test-gateway.mastercard.com/api/rest/version/72/merchant/TESTEBL/session' => Http::response(['result' => 'SUCCESS', 'session' => ['id' => 'SESSION0001'], 'successIndicator' => 'IND123']),
            'test-gateway.mastercard.com/api/rest/version/72/merchant/TESTEBL/order/*' => fn () => Http::response(['result' => 'SUCCESS', 'status' => 'CAPTURED',
                'amount' => 700, 'totalCapturedAmount' => 700, 'currency' => 'BDT', 'id' => Payment::where('gateway', 'card')->value('tran_id')]),
        ]);
        $user = $this->shopkeeper();
        $this->actingAs($user);
        $key = 'card_' . $card->id;
        $this->assertArrayHasKey($key, PaymentService::onlineGateways());

        $res = $this->post('/wallet/topup', ['amount' => 700, 'method' => 'online', 'online_gateway' => $key]);
        $p = Payment::where('gateway', 'card')->firstOrFail();
        $res->assertRedirect(route('payment.card.pay', $p->tran_id));
        $this->get(route('payment.card.pay', $p->tran_id))->assertOk()->assertSee('checkout.min.js', false)->assertSee('SESSION0001');

        $this->get(route('payment.card.return', $p->tran_id) . '?resultIndicator=WRONG')->assertOk();
        $this->get(route('payment.card.return', $p->tran_id) . '?resultIndicator=IND123')->assertOk();
        $this->assertSame('success', $p->fresh()->status);
        $this->assertSame($card->id, $p->fresh()->card_gateway_id);
        $this->assertSame(0, \App\Support\Money::cmp($user->fresh()->wallet_balance, 700));
    }

    public function test_setup_pages_and_custom_sms_provider(): void
    {
        $this->actingAs($this->admin);
        foreach (['payments', 'sms', 'app'] as $tab) {
            $this->get('/admin/setup/' . $tab)->assertOk();
        }
        $this->get('/admin/card-gateways/create')->assertOk()->assertSee('Dutch-Bangla Bank PLC');

        $this->put('/admin/setup/sms', [
            'sms_driver' => 'custom', 'sms_api_key' => 'KEY1', 'sms_sender_id' => 'CLUB', 'sms_custom_url' => 'https://sms.example.com/send',
            'sms_custom_method' => 'POST', 'sms_custom_body' => 'json', 'sms_custom_auth' => 'bearer',
            'sms_custom_params' => "to={phone}\nmessage={message}\nsender={sender_id}", 'sms_custom_headers' => 'X-Client: club', 'sms_custom_success' => 'queued',
            'sms_unicode' => '1',
        ])->assertRedirect();
        Http::fake(['sms.example.com/*' => Http::response('{"status":"queued"}')]);
        $this->assertTrue(app(\App\Services\SmsService::class)->send('01911111111', 'Hello', 'test', null, true));
        Http::assertSent(fn ($r) => $r->url() === 'https://sms.example.com/send' && $r['to'] === '8801911111111'
            && $r['sender'] === 'CLUB' && $r->hasHeader('Authorization', 'Bearer KEY1') && $r->hasHeader('X-Client', 'club'));
    }
}
