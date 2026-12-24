<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Models\CashbackOffer;
use App\Models\Category;
use App\Models\FieldVerification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProfitDistribution;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\User;
use App\Models\Voucher;
use App\Models\WalletTransaction;
use App\Services\CreditService;
use App\Services\OrderService;
use App\Services\ProfitService;
use App\Services\StockService;
use App\Services\WalletService;
use App\Support\Money;
use Database\Seeders\CountrySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * v4.0: ফিল্ড অফিসারের যাচাই → অ্যাডমিন অনুমোদন → ক্রেডিট, একটাই বকেয়া ক্রেডিট, সব কেনায় ভাউচার + চার্জ,
 * ক্যাশব্যাক, প্রফিট, শিপড/ট্র্যাকিং, একই অর্ডার দুবার নয় (client_key), গেটওয়ে চার্জ/লিমিট, Stripe, রোল পারমিশন।
 * চালাও: php artisan test --filter=V40FeaturesTest
 */
class V40FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;
    private Product $oil;
    private Product $rice;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed([CountrySeeder::class, LocationSeeder::class, SettingSeeder::class]);

        $this->owner = User::create(['name' => 'Owner', 'phone' => '01700000000', 'password' => 'admin12345', 'role' => 'super_admin', 'status' => 'active']);
        $this->shop = Shop::create(['name' => 'Shop 1', 'upazila_id' => 1, 'is_default' => true]);
        $cat = Category::create(['name' => 'Food', 'slug' => 'food']);
        $this->oil = Product::create(['category_id' => $cat->id, 'name' => 'Oil', 'sku' => 'OIL', 'price' => 1000, 'delivery_days_cash' => 1, 'delivery_days_credit' => 5]);
        $this->rice = Product::create(['category_id' => $cat->id, 'name' => 'Rice', 'sku' => 'RICE', 'price' => 2000]);
        app(StockService::class)->stockIn($this->shop->id, $this->oil->id, 50);
        app(StockService::class)->stockIn($this->shop->id, $this->rice->id, 50);
    }

    private function shopkeeper(string $phone = '01911111111', bool $fieldVerified = false): User
    {
        $user = User::create(['name' => 'SK', 'phone' => $phone, 'password' => 'secret123', 'role' => 'shopkeeper', 'status' => 'active', 'phone_verified_at' => now()]);
        ShopkeeperProfile::create(['user_id' => $user->id, 'business_name' => 'B', 'owner_name' => 'O', 'address' => 'Bazar',
            'upazila_id' => 1, 'shop_id' => $this->shop->id, 'verification_status' => 'approved', 'verified_at' => now()]);
        if ($fieldVerified) {
            app(CreditService::class)->setLimit($user, 10000);
            ShopkeeperProfile::where('user_id', $user->id)->update(['credit_verified_at' => now(), 'nid_verified_at' => now()]);
        }

        return $user->fresh();
    }

    private function staff(string $role, string $phone, ?User $supervisor = null): User
    {
        return User::create(['name' => ucfirst($role), 'phone' => $phone, 'password' => 'field12345', 'role' => $role, 'status' => 'active', 'supervisor_id' => $supervisor?->id]);
    }

    private function creditExtra(): array
    {
        $img = imagecreatetruecolor(40, 40);
        ob_start();
        imagepng($img);
        $png = 'data:image/png;base64,' . base64_encode(ob_get_clean());

        return ['daily_amount' => 200, 'photo_path' => \App\Support\PrivateImage::fromDataUri($png, 'orders/photos'),
            'signature_path' => \App\Support\PrivateImage::fromDataUri($png, 'orders/signatures'), 'terms_accepted' => true];
    }

    public function test_field_officer_visit_and_admin_approval_unlock_credit(): void
    {
        $sk = $this->shopkeeper();
        $fm = $this->staff(User::ROLE_FIELD_MANAGER, '01611111111');
        $fo = $this->staff(User::ROLE_FIELD_OFFICER, '01622222222', $fm);
        $admin = $this->staff(User::ROLE_ADMIN, '01711111111');

        // v6.0: NID যাচাই আগে (এই টেস্ট ফিল্ড যাচাইয়ের ধাপ দেখে)
        ShopkeeperProfile::where('user_id', $sk->id)->update(['nid_verified_at' => now()]);
        // ক্রেডিট লিমিট থাকলেও যাচাই ছাড়া ক্রেডিটে কেনা যাবে না
        app(CreditService::class)->setLimit($sk, 5000);
        $e = app(CreditService::class)->eligibility($sk->fresh());
        $this->assertFalse($e['ok']);
        $this->assertSame('field', $e['code']);

        // দোকানদার নিজেই লিমিটের আবেদন করে
        $this->actingAs($sk)->get('/credit')->assertOk();
        $this->actingAs($sk)->post('/credit/apply', ['requested_limit' => 5000])->assertSessionHasNoErrors();
        $fv = FieldVerification::where('shopkeeper_id', $sk->id)->firstOrFail();
        $this->assertSame('requested', $fv->status);

        // ফিল্ড ম্যানেজার নিজের অফিসারকে কাজ দেন
        $this->actingAs($fm)->post(route('admin.field.verifications.assign', $fv), ['officer_id' => $fo->id, 'due_date' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('assigned', $fv->fresh()->status);

        // অফিসার: GPS ও ছবি ছাড়া রিপোর্ট জমা হবে না
        $this->actingAs($fo)->get(route('admin.field.dashboard'))->assertOk();
        $this->actingAs($fo)->post(route('admin.field.verifications.visit.store', $fv), ['result' => 'recommend', 'recommended_limit' => 5000])->assertSessionHas('error');
        $this->actingAs($fo)->post(route('admin.field.verifications.visit.store', $fv), [
            'lat' => 23.85, 'lng' => 90.26, 'gps_accuracy' => 10, 'shop_exists' => 1, 'owner_present' => 1, 'nid_matched' => 1,
            'result' => 'recommend', 'recommended_limit' => 5000, 'rating' => 4, 'photos' => [UploadedFile::fake()->image('shop.jpg', 400, 300)],
        ])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $fv->fresh()->status);
        $this->actingAs($fo)->get(route('admin.field.verifications.show', $fv))->assertOk()->assertSee('5,000');

        // ফিল্ড অফিসার অনুমোদন দিতে পারে না
        $this->actingAs($fo)->post(route('admin.field.verifications.approve', $fv), ['approved_limit' => 5000])->assertForbidden();

        $this->actingAs($fm)->post(route('admin.field.verifications.forward', $fv), ['note' => 'ok'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.field.verifications.approve', $fv), ['approved_limit' => 5000])->assertSessionHasNoErrors();

        $this->assertSame('approved', $fv->fresh()->status);
        $this->assertNotNull($sk->profile()->first()->credit_verified_at);
        $this->assertSame(0, Money::cmp($sk->creditAccount()->first()->credit_limit, 5000));
        $this->assertTrue(app(CreditService::class)->eligibility($sk->fresh())['ok']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'field.approved']);

        // প্রত্যাহার করলে আবার বন্ধ
        $this->actingAs($admin)->post(route('admin.shopkeepers.credit-revoke', $sk), ['reason' => 'Shop closed'])->assertSessionHasNoErrors();
        $this->assertFalse(app(CreditService::class)->eligibility($sk->fresh())['ok']);
    }

    public function test_field_officer_cannot_open_financial_or_gateway_settings(): void
    {
        $fm = $this->staff(User::ROLE_FIELD_MANAGER, '01611111111');
        $fo = $this->staff(User::ROLE_FIELD_OFFICER, '01622222222', $fm);
        $admin = $this->staff(User::ROLE_ADMIN, '01711111111');

        foreach ([$fo, $fm] as $u) {
            $this->actingAs($u)->get('/admin')->assertRedirect(route('admin.field.dashboard'));
            foreach (['/admin/settings', '/admin/setup/payments', '/admin/cashback', '/admin/profit', '/admin/orders', '/admin/gateway-report', '/admin/admins'] as $url) {
                $this->actingAs($u)->get($url)->assertForbidden();
            }
        }
        $this->actingAs($fm)->get(route('admin.field.team.index'))->assertOk();
        $this->actingAs($fo)->get(route('admin.field.team.index'))->assertForbidden();

        // অ্যাডমিন: ক্যাশব্যাক/প্রফিট/রিপোর্ট দেখতে পারেন, কিন্তু সেটিং/গেটওয়ে কী শুধু সুপার অ্যাডমিন
        foreach (['/admin', '/admin/cashback', '/admin/profit', '/admin/gateway-report', '/admin/field', '/admin/field/performance'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        foreach (['/admin/settings', '/admin/setup/payments', '/admin/admins'] as $url) {
            $this->actingAs($admin)->get($url)->assertForbidden();
        }
        $this->actingAs($admin)->put('/admin/profit/settings', ['profit_enabled' => 1])->assertForbidden();
        $this->actingAs($this->owner)->get('/admin/admins')->assertOk();
        $this->actingAs($this->owner)->get('/admin/settings')->assertOk();
    }

    public function test_credit_limit_is_reusable_until_used_up(): void
    {
        // v6.1: ডিফল্টে লিমিট শেষ না হওয়া পর্যন্ত যতবার খুশি ক্রেডিটে কেনা যায়
        $sk = $this->shopkeeper(fieldVerified: true);
        $orders = app(OrderService::class);
        $orders->place($sk, [$this->rice->id => 1], 'credit', $this->creditExtra());
        $orders->place($sk->fresh(), [$this->oil->id => 1], 'credit', $this->creditExtra());
        $this->assertSame(2, $sk->orders()->where('payment_type', 'credit')->count());
        $this->assertTrue(app(CreditService::class)->eligibility($sk->fresh())['ok']);

        // পুরো লিমিট শেষ → বন্ধ, অ্যাডমিন লিমিট বাড়ালে আবার চালু
        $acc = app(CreditService::class)->account($sk->fresh());
        $acc->update(['credit_limit' => $acc->credit_used]);
        $e = app(CreditService::class)->eligibility($sk->fresh());
        $this->assertSame('used_up', $e['code']);
        $this->assertStringContainsString(__('আপনার :limit টাকার ক্রেডিট পুরোটা ব্যবহার হয়ে গেছে। অ্যাডমিন আরো ক্রেডিট দিলে (বা কিস্তি শোধ করলে) আবার কিনতে পারবেন।', ['limit' => \App\Support\Money::format($acc->credit_limit)]), $e['reason']);
        $acc->update(['credit_limit' => $acc->credit_used + 5000]);
        $this->assertTrue(app(CreditService::class)->eligibility($sk->fresh())['ok']);
    }

    public function test_next_credit_purchase_blocked_until_previous_is_fully_paid(): void
    {
        Setting::set('credit_single_open_purchase', '1'); // ঐচ্ছিক পুরনো নিয়ম (সেটিংস থেকে চালু করলে)
        $sk = $this->shopkeeper(fieldVerified: true);
        $orders = app(OrderService::class);
        $orders->place($sk, [$this->rice->id => 1], 'credit', $this->creditExtra());

        // লিমিট বাকি থাকলেও দ্বিতীয় ক্রেডিট কেনা বন্ধ
        try {
            $orders->place($sk->fresh(), [$this->oil->id => 1], 'credit', $this->creditExtra());
            $this->fail('second credit order should be blocked');
        } catch (BusinessException $e) {
            $this->assertStringContainsString('ORD-', $e->getMessage());
        }
        $this->assertSame('open', app(CreditService::class)->eligibility($sk->fresh())['code']);

        // পুরো বকেয়া শোধ হলে আবার কেনা যায়
        $plan = $sk->installmentPlans()->first();
        app(\App\Services\PaymentService::class)->recordManual($plan, $plan->remaining(), 'R-1', 'full');
        $this->assertSame('completed', $plan->fresh()->status);
        $this->assertTrue(app(CreditService::class)->eligibility($sk->fresh())['ok']);
        $orders->place($sk->fresh(), [$this->oil->id => 1], 'credit', $this->creditExtra());
        $this->assertSame(2, $sk->orders()->where('payment_type', 'credit')->count());
    }

    public function test_wallet_order_has_charges_voucher_cashback_and_tracking(): void
    {
        foreach (['cash_service_charge_type' => 'percent', 'cash_service_charge_percent' => '1', 'delivery_charge_cash' => '50', 'delivery_charge_credit' => '80',
            'delivery_free_above' => '0', 'delivery_days_cash' => '2', 'delivery_otp_mode' => 'none'] as $k => $v) {
            Setting::set($k, $v);
        }
        CashbackOffer::create(['name' => 'MB 2%', 'type' => 'percent', 'value' => 2, 'min_purchase' => 500, 'payment_scope' => 'wallet', 'all_products' => true, 'is_active' => true]);
        $sk = $this->shopkeeper(fieldVerified: true);
        app(WalletService::class)->credit($sk, 5000, 'admin_adjust');

        $this->actingAs($sk)->get('/checkout?mode=buy')->assertRedirect(); // খালি
        $this->actingAs($sk)->post('/cart', ['product_id' => $this->oil->id, 'qty' => 2]);
        $this->actingAs($sk)->get('/checkout')->assertOk()->assertSee('client_key', false);

        $form = ['payment_type' => 'wallet', 'items' => [$this->oil->id => 2], 'customer_name' => 'C', 'business_name' => 'B', 'address' => 'Bazar',
            'contact_phone' => '01911111111', 'client_key' => 'abc-123'];
        $this->actingAs($sk)->post('/checkout', $form)->assertSessionHasNoErrors();
        // একই ফর্ম আবার সাবমিট (ডাবল ক্লিক) → নতুন অর্ডার হয় না, টাকাও দুবার কাটে না
        $this->actingAs($sk)->post('/cart', ['product_id' => $this->oil->id, 'qty' => 2]);
        $this->actingAs($sk)->post('/checkout', $form);
        $this->assertSame(1, $sk->orders()->count());

        $order = $sk->orders()->firstOrFail();
        $this->assertSame('20.00', (string) $order->service_charge);   // 2000 এর 1%
        $this->assertSame('50.00', (string) $order->delivery_charge);
        $this->assertSame('2070.00', (string) $order->total);
        $this->assertSame(0, Money::cmp($sk->fresh()->wallet_balance, 5000 - 2070));
        $this->assertSame(today()->addDay()->toDateString(), $order->expected_delivery_at->toDateString()); // প্রোডাক্টের নিজের ১ দিন
        $this->assertSame('40.00', (string) $order->cashback_amount);
        $this->assertSame(1, Voucher::where('order_id', $order->id)->count()); // ওয়ালেট অর্ডারেও ভাউচার
        $this->actingAs($sk)->get(route('orders.show', $order))->assertOk()->assertSee('2,070.00');

        $admin = $this->staff(User::ROLE_ADMIN, '01711111111');
        $this->actingAs($admin)->post(route('admin.orders.status', $order), ['status' => 'confirmed']);
        $this->actingAs($admin)->post(route('admin.orders.status', $order), ['status' => 'processing']);
        $this->actingAs($admin)->post(route('admin.orders.status', $order), ['status' => 'shipped', 'courier_name' => 'Van', 'tracking_no' => 'TRK-9'])->assertSessionHasNoErrors();
        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertSame('TRK-9', $order->fresh()->tracking_no);
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('TRK-9');

        $this->actingAs($admin)->post(route('admin.orders.status', $order), ['status' => 'delivered'])->assertSessionHasNoErrors();
        $this->assertSame('credited', $order->cashbackAward()->first()->status);
        // v5.0: ক্যাশব্যাক (৪০) + কেনাকাটার রিওয়ার্ড (২০০০ এর ০.৫% = ১০) রিওয়ার্ড ব্যালেন্সে, মেইন ব্যালেন্স অপরিবর্তিত
        $this->assertSame(0, Money::cmp($sk->fresh()->wallet_balance, 5000 - 2070));
        $this->assertSame(0, Money::cmp($sk->fresh()->reward_balance, 50));
        $this->assertTrue(\App\Models\RewardTransaction::where('user_id', $sk->id)->where('source', 'cashback')->exists());
        $this->assertNotEmpty(WalletTransaction::where('user_id', $sk->id)->value('txn_no'));
    }

    public function test_cashback_not_given_on_credit_purchase_unless_enabled(): void
    {
        CashbackOffer::create(['name' => 'All 5%', 'type' => 'percent', 'value' => 5, 'min_purchase' => 0, 'payment_scope' => 'all', 'all_products' => true, 'is_active' => true]);
        $sk = $this->shopkeeper(fieldVerified: true);
        $order = app(OrderService::class)->place($sk, [$this->oil->id => 1], 'credit', $this->creditExtra());
        $this->assertSame('0.00', (string) $order->fresh()->cashback_amount);
        $this->assertSame(2, Voucher::where('order_id', $order->id)->count()); // v5.0: ইনভয়েস + ক্রেডিট এগ্রিমেন্ট
    }

    public function test_profit_distribution_is_once_per_period(): void
    {
        foreach (['profit_enabled' => '1', 'profit_mode' => 'per_thousand', 'profit_per_thousand' => '5', 'profit_frequency' => 'monthly',
            'profit_basis' => 'min', 'profit_min_balance' => '1000', 'profit_max_per_user' => '0', 'profit_only_approved' => '1'] as $k => $v) {
            Setting::set($k, $v);
        }
        $sk = $this->shopkeeper();
        $this->travelTo(now()->subMonth()->startOfMonth()->subDay());
        app(WalletService::class)->credit($sk, 20000, 'admin_adjust');
        $this->travelBack();

        $run = app(ProfitService::class)->distribute($this->owner);
        $this->assertNotNull($run);
        $this->assertSame(0, Money::cmp(ProfitDistribution::where('user_id', $sk->id)->value('amount'), 100)); // 20,000 → প্রতি হাজারে ৫ = ১০০
        // v5.0: মেইন ব্যালেন্সে টাকা রাখার রিওয়ার্ড → রিওয়ার্ড ব্যালেন্সে
        $this->assertSame(0, Money::cmp($sk->fresh()->wallet_balance, 20000));
        $this->assertSame(0, Money::cmp($sk->fresh()->reward_balance, 100));

        $this->expectException(BusinessException::class);
        app(ProfitService::class)->distribute($this->owner);
    }

    public function test_gateway_fee_and_deposit_limits(): void
    {
        Setting::set('gateway_fee_payer', 'shopkeeper');
        Setting::set('gw_sslcommerz_fee_percent', '2');
        Setting::set('gw_sslcommerz_min', '1000');
        Http::fake(['*' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay'])]);
        $sk = $this->shopkeeper();

        $this->actingAs($sk)->post('/wallet/topup', ['amount' => 500, 'method' => 'online', 'online_gateway' => 'sslcommerz'])->assertSessionHas('error');
        $this->assertSame(0, Payment::count());

        $this->actingAs($sk)->post('/wallet/topup', ['amount' => 1000, 'method' => 'online', 'online_gateway' => 'sslcommerz'])->assertRedirect('https://sandbox.sslcommerz.com/pay');
        $p = Payment::firstOrFail();
        $this->assertSame('1020.00', (string) $p->amount);
        $this->assertSame('20.00', (string) $p->gateway_fee);
    }

    public function test_stripe_checkout_verified_by_webhook_signature(): void
    {
        foreach (['stripe_enabled' => '1', 'stripe_secret_key' => 'sk_test_abc', 'stripe_webhook_secret' => 'whsec_test', 'stripe_currency' => 'bdt', 'sslc_enabled' => '0'] as $k => $v) {
            Setting::set($k, $v);
        }
        $this->assertArrayHasKey('stripe', \App\Services\PaymentService::onlineGateways());
        Http::fake(function ($request) {
            if ($request->method() === 'POST' && str_contains($request->url(), 'checkout/sessions')) {
                return Http::response(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_1']);
            }
            if (str_contains($request->url(), 'checkout/sessions/cs_test_1')) {
                return Http::response(['id' => 'cs_test_1', 'status' => 'complete', 'payment_status' => 'paid', 'amount_total' => 150000, 'currency' => 'bdt',
                    'client_reference_id' => Payment::where('gateway', 'stripe')->value('tran_id'), 'payment_intent' => 'pi_1']);
            }

            return Http::response([], 404);
        });
        $sk = $this->shopkeeper();
        $this->actingAs($sk)->post('/wallet/topup', ['amount' => 1500, 'method' => 'online', 'online_gateway' => 'stripe'])
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');
        $p = Payment::where('gateway', 'stripe')->firstOrFail();

        $body = json_encode(['id' => 'evt_1', 'type' => 'checkout.session.completed', 'data' => ['object' => ['client_reference_id' => $p->tran_id]]]);
        $t = time();
        $this->call('POST', '/payment/stripe-webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => "t={$t},v1=bad", 'CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);
        $this->assertSame('initiated', $p->fresh()->status);

        $sig = hash_hmac('sha256', $t . '.' . $body, 'whsec_test');
        $this->call('POST', '/payment/stripe-webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => "t={$t},v1={$sig}", 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->assertSame('success', $p->fresh()->status);
        $this->assertSame(0, Money::cmp($sk->fresh()->wallet_balance, 1500));

        // একই ইভেন্ট আবার এলে দ্বিতীয়বার টাকা যোগ হয় না
        $this->call('POST', '/payment/stripe-webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => "t={$t},v1={$sig}", 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->get('/payment/stripe/' . $p->tran_id . '/return?session_id=cs_test_1');
        $this->assertSame(0, Money::cmp($sk->fresh()->wallet_balance, 1500));
    }

    public function test_admin_dashboard_shows_business_overview(): void
    {
        $sk = $this->shopkeeper(fieldVerified: true);
        app(WalletService::class)->credit($sk, 3000, 'admin_adjust');
        $this->actingAs($this->owner)->get('/admin')->assertOk()
            ->assertSee(__('ব্যবসার সারসংক্ষেপ'))->assertSee('3,000');
        $this->actingAs($this->owner)->get('/admin/gateway-report')->assertOk();
        $this->actingAs($this->owner)->get('/admin/cashback/create')->assertOk();
    }
    public function test_district_shops_and_shop_manager_monthly_report(): void
    {
        $admin = $this->staff(User::ROLE_ADMIN, '01711111111');
        // ৬৪ জেলার প্রতিটিতে একটা করে শপ
        $this->actingAs($admin)->post(route('admin.shops.districts'))->assertSessionHas('success');
        $districts = \App\Models\District::count();
        $covered = Shop::join('upazilas', 'upazilas.id', '=', 'shops.upazila_id')->distinct()->count('upazilas.district_id');
        $this->assertSame($districts, $covered);
        $before = Shop::count();
        $this->actingAs($admin)->post(route('admin.shops.districts'));
        $this->assertSame($before, Shop::count()); // দ্বিতীয়বার কিছু তৈরি হয় না

        // শপ ম্যানেজার: নিজের শপের রিপোর্ট দেখে, অন্যের নয়
        $m1 = $this->staff(User::ROLE_SHOP_MANAGER, '01811111111');
        $this->shop->update(['manager_user_id' => $m1->id]);
        $other = Shop::where('id', '!=', $this->shop->id)->firstOrFail();

        $sk = $this->shopkeeper(fieldVerified: true);
        app(WalletService::class)->credit($sk, 5000, 'admin_adjust');
        app(OrderService::class)->place($sk, [$this->oil->id => 2], 'wallet');
        app(StockService::class)->stockIn($this->shop->id, $this->rice->id, 7, 'New stock');

        $this->actingAs($m1)->get('/admin/shop-reports')->assertRedirect(route('admin.shop-reports.show', $this->shop));
        $this->actingAs($m1)->get(route('admin.shop-reports.show', $this->shop))->assertOk()->assertSee('Oil')->assertSee('Rice')->assertSee(Order::first()->order_no);
        $this->actingAs($m1)->get(route('admin.shop-reports.print', ['shop' => $this->shop, 'month' => now()->format('Y-m')]))->assertOk()->assertSee('window.print()', false)->assertSee(Order::first()->order_no);
        $this->actingAs($m1)->get(route('admin.shop-reports.show', ['shop' => $this->shop, 'from' => now()->subYear()->toDateString(), 'to' => now()->toDateString()]))->assertOk();
        $this->actingAs($m1)->get(route('admin.shop-reports.show', $other))->assertForbidden();
        $this->actingAs($m1)->get(route('admin.shop-reports.print', $other))->assertForbidden();
        // আগের মাসে কিছু ছিল না
        $this->actingAs($m1)->get(route('admin.shop-reports.show', ['shop' => $this->shop, 'month' => now()->subMonths(2)->format('Y-m')]))->assertOk()->assertDontSee(Order::first()->order_no);

        // অ্যাডমিন: সব শপের তুলনা
        $this->actingAs($admin)->get('/admin/shop-reports')->assertOk()->assertSee('Shop 1')->assertSee($districts . '/' . $districts);
        $this->actingAs($this->staff(User::ROLE_FIELD_OFFICER, '01622222222'))->get('/admin/shop-reports')->assertForbidden();
    }
}
