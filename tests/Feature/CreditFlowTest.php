<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\User;
use App\Services\CreditService;
use App\Services\InstallmentService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\StockService;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PDF Section 11 এর গুরুত্বপূর্ণ টেস্ট কেসগুলো (টাকা/ক্রেডিট/কিস্তি)।
 * চালাও: php artisan test
 */
class CreditFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $shopkeeper;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([LocationSeeder::class, SettingSeeder::class]);

        $shop = Shop::create(['name' => 'Test Shop', 'upazila_id' => 1]);
        $cat = Category::create(['name' => 'Cat', 'slug' => 'cat']);
        $this->product = Product::create(['category_id' => $cat->id, 'name' => 'চাল', 'sku' => 'R1', 'price' => 2500]);
        app(StockService::class)->stockIn($shop->id, $this->product->id, 10);

        $this->shopkeeper = User::create(['name' => 'Test', 'phone' => '01911111111', 'password' => 'x', 'role' => 'shopkeeper', 'status' => 'active']);
        ShopkeeperProfile::create(['user_id' => $this->shopkeeper->id, 'business_name' => 'B', 'owner_name' => 'O', 'upazila_id' => 1, 'shop_id' => $shop->id, 'verification_status' => 'approved']);
        app(CreditService::class)->setLimit($this->shopkeeper, 10000);
        ShopkeeperProfile::where('user_id', $this->shopkeeper->id)->update(['credit_verified_at' => now(), 'nid_verified_at' => now()]); // v4: ফিল্ড যাচাই সম্পন্ন
        $this->shopkeeper->refresh();
    }

    private function creditOrder(int $qty = 2, int $daily = 200)
    {
        Storage::disk('local')->put('p.png', 'x');

        return app(OrderService::class)->place($this->shopkeeper, [$this->product->id => $qty], 'credit', [
            'daily_amount' => $daily, 'photo_path' => 'p.png', 'signature_path' => 'p.png', 'terms_accepted' => true,
        ]);
    }

    public function test_installment_calculation_with_service_charge(): void
    {
        Setting::set('service_charge_percent', 5);
        $calc = app(InstallmentService::class)->calculate(5000, 200);
        $this->assertSame('5250.00', $calc['total_payable']);
        $this->assertSame(27, $calc['count']);
        $this->assertSame('50.00', end($calc['amounts']));
    }

    /** Test case 5 + 8: ৫,০০০ ক্রেডিট, দৈনিক ২০০ → ২৫ কিস্তি; ৬০০ দিলে ৩টা paid, used ৪,৪০০ */
    public function test_credit_order_and_payment_allocation(): void
    {
        $order = $this->creditOrder();
        $plan = $order->plan;
        $this->assertSame(25, $plan->total_installments);
        $this->assertSame('5000.00', $this->shopkeeper->creditAccount->fresh()->credit_used);
        $this->assertNotNull($order->currentVoucher);

        app(PaymentService::class)->recordManual($plan, 600, 'R1', null);
        $this->assertSame(3, $plan->installments()->where('status', 'paid')->count());
        $this->assertSame('4400.00', $this->shopkeeper->creditAccount->fresh()->credit_used);
    }

    /** Test case 6: লিমিটের বেশি অর্ডার বাধা পায় */
    public function test_order_over_credit_limit_is_blocked(): void
    {
        $this->expectException(BusinessException::class);
        $this->creditOrder(5); // 12,500 > 10,000
    }

    /** Test case 7: ছবি/সিগনেচার ছাড়া বাধা */
    public function test_credit_order_needs_photo_and_signature(): void
    {
        $this->expectException(BusinessException::class);
        app(OrderService::class)->place($this->shopkeeper, [$this->product->id => 1], 'credit', ['daily_amount' => 200]);
    }

    /** Test case 13: ক্যানসেলে স্টক ও ক্রেডিট ফেরত */
    public function test_cancel_returns_stock_and_credit(): void
    {
        $order = $this->creditOrder();
        app(OrderService::class)->cancel($order, 'test');
        $this->assertSame('0.00', $this->shopkeeper->creditAccount->fresh()->credit_used);
        $this->assertSame(10, $this->product->stocks()->first()->quantity);
        $this->assertSame('cancelled', $order->plan->fresh()->status);
    }

    /** Test case 9 + 10: একই IPN দুবার → টাকা একবার; ভুল amount → failed */
    public function test_ipn_is_idempotent_and_checks_amount(): void
    {
        $pay = Payment::create(['user_id' => $this->shopkeeper->id, 'purpose' => 'wallet_topup', 'amount' => 500, 'gateway' => 'sslcommerz', 'tran_id' => 'T1']);
        Http::fake(['*' => Http::response(['status' => 'VALID', 'tran_id' => 'T1', 'currency_type' => 'BDT', 'currency_amount' => '500.00'])]);
        $svc = app(PaymentService::class);
        $svc->handleIpn(['tran_id' => 'T1', 'val_id' => 'V1', 'status' => 'VALID']);
        $svc->handleIpn(['tran_id' => 'T1', 'val_id' => 'V1', 'status' => 'VALID']);
        $this->assertSame('500.00', $this->shopkeeper->fresh()->wallet_balance);
        $this->assertSame('success', $pay->fresh()->status);

        Payment::create(['user_id' => $this->shopkeeper->id, 'purpose' => 'wallet_topup', 'amount' => 900, 'gateway' => 'sslcommerz', 'tran_id' => 'T2']);
        Http::fake(['*' => Http::response(['status' => 'VALID', 'tran_id' => 'T2', 'currency_type' => 'BDT', 'currency_amount' => '9.00'])]);
        $svc->handleIpn(['tran_id' => 'T2', 'val_id' => 'V2', 'status' => 'VALID']);
        $this->assertSame('failed', Payment::where('tran_id', 'T2')->value('status'));
        $this->assertSame('500.00', $this->shopkeeper->fresh()->wallet_balance);
    }

    /** Test case 11 + 12: overdue মার্ক ও সীমা পার হলে ক্রেডিট বন্ধ */
    public function test_overdue_blocks_credit(): void
    {
        $order = $this->creditOrder();
        // v5.0: কিস্তি শুরু হয় ডেলিভারির পরে — ডেলিভারির আগে overdue হয় না
        $this->travel(6)->days();
        app(InstallmentService::class)->markOverdue();
        $this->assertSame(0, $order->plan->installments()->where('status', 'overdue')->count());
        $order->update(['status' => 'delivered', 'delivered_at' => now()->subDays(6)]);
        app(InstallmentService::class)->onOrderStatusChanged($order->fresh());
        app(InstallmentService::class)->markOverdue();
        $this->assertGreaterThan(0, $order->plan->installments()->where('status', 'overdue')->count());
        $this->assertSame('blocked', $this->shopkeeper->creditAccount->fresh()->status);
    }
}
