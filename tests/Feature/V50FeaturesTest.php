<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\InstallmentPlan;
use App\Models\Order;
use App\Models\Product;
use App\Models\RewardTransaction;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\Supplier;
use App\Models\SupplierPayout;
use App\Models\SupplyOrder;
use App\Models\Upazila;
use App\Models\User;
use App\Models\Voucher;
use App\Services\CreditService;
use App\Services\InstallmentService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\RewardService;
use App\Services\StockService;
use App\Services\SupplyService;
use App\Services\WalletService;
use Database\Seeders\CountrySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * v5.0: জেলাভিত্তিক প্রোডাক্ট/কুপন, লোনের মেয়াদ (১০/২০/৩০ দিন), ডেলিভারির পরে কিস্তি, মিনিমাম অর্ডার,
 * সাপ্লায়ার (সাপ্লাই অর্ডার → দৈনিক হিসাব → পরিশোধ), রিওয়ার্ড, ইনভয়েস + এগ্রিমেন্ট, জোনাল/ডেলিভারি/সাপ্লায়ার প্যানেল।
 * চালাও: php artisan test --filter=V50FeaturesTest
 */
class V50FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;
    private Product $oil;
    private Product $rice;
    private User $owner;
    private int $district;
    private int $otherDistrict;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed([CountrySeeder::class, LocationSeeder::class, SettingSeeder::class]);

        $this->owner = User::create(['name' => 'Owner', 'phone' => '01700000000', 'password' => 'admin12345', 'role' => 'super_admin', 'status' => 'active']);
        $this->shop = Shop::create(['name' => 'Shop 1', 'upazila_id' => 1, 'is_default' => true]);
        $this->district = (int) Upazila::find(1)->district_id;
        $this->otherDistrict = (int) Upazila::where('district_id', '!=', $this->district)->value('district_id');
        $cat = Category::create(['name' => 'Food', 'slug' => 'food']);
        $this->oil = Product::create(['category_id' => $cat->id, 'name' => 'Oil', 'sku' => 'OIL', 'price' => 1000]);
        $this->rice = Product::create(['category_id' => $cat->id, 'name' => 'Rice', 'sku' => 'RICE', 'price' => 2000]);
        app(StockService::class)->stockIn($this->shop->id, $this->oil->id, 50);
        app(StockService::class)->stockIn($this->shop->id, $this->rice->id, 50);
        Setting::set('delivery_otp_mode', 'none');
    }

    private function shopkeeper(string $phone = '01911111111', bool $credit = false): User
    {
        $user = User::create(['name' => 'SK', 'phone' => $phone, 'password' => 'secret123', 'role' => 'shopkeeper', 'status' => 'active', 'phone_verified_at' => now()]);
        ShopkeeperProfile::create(['user_id' => $user->id, 'business_name' => 'B', 'owner_name' => 'O', 'address' => 'Bazar', 'district_id' => $this->district,
            'upazila_id' => 1, 'shop_id' => $this->shop->id, 'verification_status' => 'approved', 'verified_at' => now()]);
        if ($credit) {
            app(CreditService::class)->setLimit($user, 20000);
            ShopkeeperProfile::where('user_id', $user->id)->update(['credit_verified_at' => now(), 'nid_verified_at' => now()]);
        }

        return $user->fresh();
    }

    private function creditExtra(array $more = []): array
    {
        $img = imagecreatetruecolor(40, 40);
        ob_start();
        imagepng($img);
        $png = 'data:image/png;base64,' . base64_encode(ob_get_clean());

        return $more + ['photo_path' => \App\Support\PrivateImage::fromDataUri($png, 'orders/photos'),
            'signature_path' => \App\Support\PrivateImage::fromDataUri($png, 'orders/signatures'), 'terms_accepted' => true];
    }

    private function deliver(Order $order): Order
    {
        $orders = app(OrderService::class);
        foreach (['confirmed', 'processing', 'shipped'] as $s) {
            $orders->changeStatus($order->fresh(), $s);
        }
        $code = $orders->needsDeliveryOtp($order->fresh()) ? $orders->sendDeliveryOtp($order->fresh()) : null;

        return $orders->changeStatus($order->fresh(), 'delivered', $code)->fresh();
    }

    private function supplier(): Supplier
    {
        $u = User::create(['name' => 'Sup', 'phone' => '01533333333', 'password' => 'supply12345', 'role' => 'supplier', 'status' => 'active', 'district_id' => $this->district]);
        $s = Supplier::create(['user_id' => $u->id, 'business_name' => 'Depot', 'district_id' => $this->district, 'upazila_id' => 1, 'shop_id' => $this->shop->id, 'status' => 'active']);
        $s->accounts()->create(['type' => 'bkash', 'account_name' => 'Sup', 'account_no' => '01533333333', 'is_default' => true]);

        return $s;
    }

    public function test_customer_sees_only_own_district_and_nationwide_products(): void
    {
        $sk = $this->shopkeeper();
        $this->rice->syncAreas('custom', [$this->otherDistrict]);

        $this->actingAs($sk)->get('/products')->assertOk()->assertSee('Oil')->assertDontSee('>Rice<', false);
        $this->expectException(BusinessException::class);
        app(OrderService::class)->place($sk, [$this->rice->id => 1], 'wallet');
    }

    public function test_district_with_no_products_shows_unavailable(): void
    {
        $sk = $this->shopkeeper();
        $this->oil->syncAreas('custom', [$this->otherDistrict]);
        $this->rice->syncAreas('custom', [$this->otherDistrict]);
        $this->actingAs($sk)->get('/products')->assertOk()->assertSee(__('Unavailable — পাওয়া যাচ্ছে না'));
    }

    public function test_area_coupon_only_works_in_its_district(): void
    {
        $sk = $this->shopkeeper();
        app(WalletService::class)->credit($sk, 5000, 'admin_adjust');
        $c = Coupon::create(['code' => 'OTHER50', 'type' => 'fixed', 'value' => 50, 'min_order' => 0, 'usage_limit' => 10, 'is_active' => true, 'created_by' => $this->owner->id]);
        $c->syncAreas('custom', [$this->otherDistrict]);
        try {
            app(OrderService::class)->couponDiscount('OTHER50', '1000.00', false, $sk);
            $this->fail('coupon should be rejected');
        } catch (BusinessException) {
        }
        $c->syncAreas('custom', [$this->district]);
        [, $discount] = app(OrderService::class)->couponDiscount('OTHER50', '1000.00', false, $sk);
        $this->assertSame('50.00', (string) $discount);
    }

    public function test_minimum_order_amount(): void
    {
        $sk = $this->shopkeeper();
        app(WalletService::class)->credit($sk, 5000, 'admin_adjust');
        Setting::set('min_order_amount', '1500');
        try {
            app(OrderService::class)->place($sk, [$this->oil->id => 1], 'wallet');
            $this->fail('min order should block');
        } catch (BusinessException $e) {
            $this->assertStringContainsString('1,500', $e->getMessage());
        }
        $order = app(OrderService::class)->place($sk->fresh(), [$this->oil->id => 2], 'wallet');
        $this->assertNotNull($order->id);
    }

    public function test_tenor_loan_starts_after_delivery_and_early_repayment_earns_reward(): void
    {
        Setting::set('loan_tenors', json_encode([['days' => 10, 'percent' => 2, 'reward' => 0.5], ['days' => 20, 'percent' => 4, 'reward' => 1]]));
        $sk = $this->shopkeeper(credit: true);
        $orders = app(OrderService::class);

        try {
            $orders->place($sk, [$this->rice->id => 2], 'credit', $this->creditExtra());
            $this->fail('tenor required');
        } catch (BusinessException $e) {
            $this->assertStringContainsString(__('লোনের মেয়াদ বেছে নিন।'), $e->getMessage());
        }

        $order = $orders->place($sk->fresh(), [$this->rice->id => 2], 'credit', $this->creditExtra(['tenor_days' => 20]));
        $plan = $order->plan;
        $this->assertSame(20, (int) $plan->tenor_days);
        $principal = (float) $plan->principal;
        $this->assertEqualsWithDelta(ceil($principal * 0.04), (float) $plan->service_charge, 0.01);
        $this->assertEqualsWithDelta(ceil(($principal + (float) $plan->service_charge) / 20), (float) $plan->daily_amount, 0.01);

        // দুটো ভাউচার: ইনভয়েস + এগ্রিমেন্ট (এগ্রিমেন্টে ছবি ও সিগনেচার)
        $this->assertEqualsCanonicalizing(['invoice', 'agreement'], Voucher::where('order_id', $order->id)->pluck('kind')->all());

        // ডেলিভারির আগে কোনো কিস্তি "শুরু" হয়নি → ওভারডিউ হয় না
        $this->travel(5)->days();
        app(InstallmentService::class)->markOverdue();
        $this->assertSame(0, $plan->installments()->where('status', 'overdue')->count());
        $this->travelBack();

        $this->deliver($order);
        $this->assertSame(1, $plan->installments()->started()->count() > 0 ? 1 : 0);

        // আগেই পুরো শোধ → ১% রিওয়ার্ড
        app(PaymentService::class)->recordManual($plan->fresh(), $plan->fresh()->remaining(), 'R-1', 'full');
        $this->assertSame('completed', $plan->fresh()->status);
        $early = RewardTransaction::where('user_id', $sk->id)->where('source', 'early_installment')->first();
        $this->assertNotNull($early);
        $this->assertEqualsWithDelta(floor($principal) / 100, (float) $early->amount, 0.01);
    }

    public function test_wallet_order_has_invoice_only_and_purchase_reward_can_convert(): void
    {
        Setting::set('reward_purchase_percent', '1');
        Setting::set('reward_min_convert', '10');
        $sk = $this->shopkeeper();
        app(WalletService::class)->credit($sk, 5000, 'admin_adjust');
        $order = app(OrderService::class)->place($sk, [$this->rice->id => 2], 'wallet');
        $this->assertSame(['invoice'], Voucher::where('order_id', $order->id)->pluck('kind')->all());

        $this->deliver($order);
        $this->assertSame('40.00', (string) $sk->fresh()->reward_balance);
        // একই অর্ডারে দ্বিতীয়বার রিওয়ার্ড নয়
        app(RewardService::class)->onPurchase($order->fresh());
        $this->assertSame('40.00', (string) $sk->fresh()->reward_balance);

        $before = (float) $sk->fresh()->wallet_balance;
        $this->actingAs($sk->fresh())->get('/rewards')->assertOk();
        $this->actingAs($sk->fresh())->post('/rewards/convert', ['amount' => 40])->assertRedirect()->assertSessionHas('success');
        $this->assertSame('0.00', (string) $sk->fresh()->reward_balance);
        $this->assertEqualsWithDelta($before + 40, (float) $sk->fresh()->wallet_balance, 0.01);
    }

    public function test_supply_order_flow_daily_settlement_and_payment(): void
    {
        $supplier = $this->supplier();
        $this->oil->update(['supplier_id' => $supplier->id, 'supplier_price' => 800]);
        $sk = $this->shopkeeper();
        app(WalletService::class)->credit($sk, 10000, 'admin_adjust');

        $order = app(OrderService::class)->place($sk, [$this->oil->id => 3, $this->rice->id => 1], 'wallet');
        $so = SupplyOrder::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('new', $so->status);
        $this->assertSame('2400.00', (string) $so->amount); // শুধু সাপ্লায়ারের প্রোডাক্ট, সাপ্লায়ারের দামে
        $this->assertSame(1, SupplyOrder::count());

        // সাপ্লায়ার প্যানেল: শুধু নিজের অর্ডার, গ্রহণ ও রেডি
        $su = $supplier->user;
        $this->actingAs($su)->get('/admin/supplier')->assertOk();
        $this->actingAs($su)->post("/admin/supplier/orders/{$so->id}/accept")->assertRedirect();
        $this->actingAs($su)->post("/admin/supplier/orders/{$so->id}/ready")->assertRedirect();
        $this->assertSame('ready', $so->fresh()->status);
        $this->actingAs($this->shopkeeper('01922222222'))->get('/admin/supplier')->assertForbidden();

        $this->deliver($order);
        $this->assertSame('delivered', $so->fresh()->status);

        // রাতের হিসাব → পেন্ডিং; একই দিনে দ্বিতীয়বার কিছু হয় না
        $this->artisan('supplier:settle')->assertSuccessful();
        $this->artisan('supplier:settle')->assertSuccessful();
        $payout = SupplierPayout::sole();
        $this->assertSame('pending', $payout->status);
        $this->assertSame('2400.00', (string) $payout->amount);
        $this->assertSame($payout->id, $so->fresh()->payout_id);

        // অ্যাডমিন পরিশোধ → Completed
        app(SupplyService::class)->markPaid($payout, 'BK123', 'sent', $this->owner);
        $this->assertSame('paid', $payout->fresh()->status);
        $this->actingAs($this->owner)->get('/admin/supplier-payouts?status=paid')->assertOk()->assertSee('BK123');
    }

    public function test_supplier_can_request_withdraw_and_cancel_releases_supply(): void
    {
        Setting::set('supplier_min_withdraw', '500');
        $supplier = $this->supplier();
        $this->oil->update(['supplier_id' => $supplier->id, 'supplier_price' => 900]);
        $sk = $this->shopkeeper();
        app(WalletService::class)->credit($sk, 10000, 'admin_adjust');

        $cancelled = app(OrderService::class)->place($sk, [$this->oil->id => 1], 'wallet');
        app(OrderService::class)->cancel($cancelled, 'test');
        $this->assertSame('cancelled', SupplyOrder::where('order_id', $cancelled->id)->value('status'));

        $order = app(OrderService::class)->place($sk->fresh(), [$this->oil->id => 1], 'wallet');
        $this->deliver($order);
        $this->actingAs($supplier->user)->post('/admin/supplier/payouts/withdraw')->assertRedirect()->assertSessionHas('success');
        $this->assertSame('900.00', (string) SupplierPayout::sole()->amount);
        $this->assertSame('request', SupplierPayout::sole()->source);
    }

    public function test_zonal_manager_sees_only_own_district(): void
    {
        $zonal = User::create(['name' => 'Z', 'phone' => '01511111111', 'password' => 'staff12345', 'role' => 'zonal_manager', 'status' => 'active', 'district_id' => $this->district]);
        $otherZonal = User::create(['name' => 'Z2', 'phone' => '01511111112', 'password' => 'staff12345', 'role' => 'zonal_manager', 'status' => 'active', 'district_id' => $this->otherDistrict]);
        $sk = $this->shopkeeper();
        app(WalletService::class)->credit($sk, 5000, 'admin_adjust');
        $order = app(OrderService::class)->place($sk, [$this->oil->id => 1], 'wallet');

        $this->actingAs($zonal)->get('/admin/zone/orders')->assertOk()->assertSee($order->order_no);
        $this->actingAs($zonal)->get("/admin/zone/orders/{$order->id}")->assertOk();
        $this->actingAs($otherZonal)->get('/admin/zone/orders')->assertOk()->assertDontSee($order->order_no);
        $this->actingAs($otherZonal)->get("/admin/zone/orders/{$order->id}")->assertForbidden();
        $this->actingAs($zonal)->get('/admin/settings')->assertForbidden();
    }

    public function test_delivery_man_assignment_and_delivery(): void
    {
        $man = User::create(['name' => 'D', 'phone' => '01522222222', 'password' => 'staff12345', 'role' => 'delivery_man', 'status' => 'active', 'district_id' => $this->district]);
        $sk = $this->shopkeeper();
        app(WalletService::class)->credit($sk, 5000, 'admin_adjust');
        $order = app(OrderService::class)->place($sk, [$this->oil->id => 1], 'wallet');

        $this->actingAs($this->owner)->post("/admin/orders/{$order->id}/assign-delivery", ['delivery_man_id' => $man->id])->assertRedirect();
        $this->assertSame($man->id, $order->fresh()->delivery_man_id);
        $this->actingAs($man)->get('/admin/delivery')->assertOk()->assertSee($order->order_no);
        $this->actingAs($man)->get('/admin/orders')->assertForbidden();
    }

    public function test_admin_business_settings_save_tenors(): void
    {
        $this->actingAs($this->owner)->get('/admin/business-settings')->assertOk();
        $this->actingAs($this->owner)->put('/admin/business-settings', [
            'tenors' => [['days' => 30, 'percent' => 6, 'reward' => 1], ['days' => 15, 'percent' => 3, 'reward' => 0.5], ['days' => '', 'percent' => 1]],
            'loan_tenor_enabled' => '1', 'loan_early_days' => 2, 'reward_hold_hours' => 24, 'reward_purchase_percent' => 0.5, 'reward_min_convert' => 100,
            'credit_grow_percent' => 5, 'credit_grow_cap' => 100000, 'min_order_amount' => 300, 'min_order_credit' => 1000, 'supplier_min_withdraw' => 500,
            'installment_start' => 'after_delivery', 'home_getapp_title' => 'Get our app',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame([15, 30], array_column(InstallmentService::tenors(), 'days'));
        $this->assertSame('300', (string) Setting::get('min_order_amount'));
        $this->assertSame('0', (string) Setting::get('reward_enabled')); // চেকবক্স না দিলে বন্ধ
        $this->get('/')->assertOk()->assertSee('Get our app');
    }
}
