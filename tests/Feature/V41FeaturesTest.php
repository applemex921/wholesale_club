<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ManagerCommission;
use App\Models\ManagerWithdrawal;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProfitDistribution;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ManagerCommissionService;
use App\Services\ProfitService;
use App\Services\WalletService;
use Database\Seeders\CountrySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * v4.1: শপ ম্যানেজারের প্রোডাক্ট যোগ ও ক্রয় হিসাব, বিক্রির উপর ম্যানেজারের প্রফিট (ধাপ) ও উইথড্র + PDF,
 * দোকানদারভিত্তিক আলাদা ওয়ালেট প্রফিট রেট।
 * চালাও: php artisan test --filter=V41FeaturesTest
 */
class V41FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;
    private Shop $shop2;
    private User $owner;
    private User $manager;
    private User $manager2;
    private Category $cat;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed([CountrySeeder::class, LocationSeeder::class, SettingSeeder::class]);
        $this->owner = User::create(['name' => 'Owner', 'phone' => '01700000000', 'password' => 'admin12345', 'role' => 'super_admin', 'status' => 'active']);
        $this->manager = User::create(['name' => 'Manager One', 'phone' => '01811111111', 'password' => 'manager123', 'role' => 'shop_manager', 'status' => 'active']);
        $this->manager2 = User::create(['name' => 'Manager Two', 'phone' => '01822222222', 'password' => 'manager123', 'role' => 'shop_manager', 'status' => 'active']);
        $this->shop = Shop::create(['name' => 'Shop 1', 'upazila_id' => 1, 'is_default' => true, 'manager_user_id' => $this->manager->id]);
        $this->shop2 = Shop::create(['name' => 'Shop 2', 'upazila_id' => 2, 'manager_user_id' => $this->manager2->id]);
        $this->cat = Category::create(['name' => 'Food', 'slug' => 'food']);
    }

    private function deliveredOrder(Shop $shop, float $subtotal, $when, float $discount = 0): Order
    {
        static $n = 0;
        $n++;
        $sk = User::firstOrCreate(['phone' => '0191111111' . ($n % 10)], ['name' => 'SK', 'password' => 'secret123', 'role' => 'shopkeeper', 'status' => 'active']);

        return Order::forceCreate(['order_no' => 'ORD-T-' . $n, 'shopkeeper_id' => $sk->id, 'shop_id' => $shop->id, 'payment_type' => 'wallet', 'payment_status' => 'paid',
            'subtotal' => $subtotal, 'discount' => $discount, 'service_charge' => 50, 'delivery_charge' => 80, 'total' => $subtotal - $discount + 130,
            'status' => 'delivered', 'placed_at' => $when, 'delivered_at' => $when]);
    }

    public function test_manager_adds_own_product_with_first_stock_and_purchase_cost(): void
    {
        $this->actingAs($this->manager)->post(route('admin.products.store'), [
            'category_id' => $this->cat->id, 'name' => 'Dal', 'sku' => 'DAL', 'price' => 125, 'unit' => 'kg', 'status' => 'active',
            'cost_price' => 98, 'initial_qty' => 80, 'supplier' => 'Pulse Traders', 'invoice_no' => 'PT-1',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $p = Product::where('sku', 'DAL')->firstOrFail();
        $this->assertSame($this->manager->id, (int) $p->created_by);
        $this->assertSame($this->shop->id, (int) $p->shop_id);
        $m = StockMovement::where('type', 'in')->latest('id')->firstOrFail();
        $this->assertSame('98.00', (string) $m->unit_cost);
        $this->assertSame('Pulse Traders', $m->supplier);
        $this->assertSame(80, (int) $p->stocks()->where('shop_id', $this->shop->id)->value('quantity'));

        // নিজের প্রোডাক্ট এডিট করা যায়, অন্যের (অ্যাডমিনের) প্রোডাক্ট না
        $this->actingAs($this->manager)->get(route('admin.products.edit', $p))->assertOk();
        $adminProduct = Product::create(['category_id' => $this->cat->id, 'name' => 'Oil', 'sku' => 'OIL', 'price' => 900]);
        $this->actingAs($this->manager)->get(route('admin.products.edit', $adminProduct))->assertForbidden();
        $this->actingAs($this->manager)->put(route('admin.products.update', $adminProduct), ['category_id' => $this->cat->id, 'name' => 'X', 'sku' => 'OIL', 'price' => 1, 'unit' => 'pcs', 'status' => 'active'])->assertForbidden();
        $this->actingAs($this->manager)->delete(route('admin.products.destroy', $p))->assertForbidden();

        // নতুন ক্রয়: অন্য শপে না, নিজের শপে হ্যাঁ — ক্রয় হিসাবে মোট খরচ
        $this->actingAs($this->manager)->post(route('admin.purchases.store'), ['shop_id' => $this->shop2->id, 'product_id' => $p->id, 'qty' => 5, 'unit_cost' => 100])->assertForbidden();
        $this->actingAs($this->manager)->post(route('admin.purchases.store'), ['shop_id' => $this->shop->id, 'product_id' => $p->id, 'qty' => 20, 'unit_cost' => 100, 'supplier' => 'Pulse Traders'])->assertRedirect()->assertSessionHas('success');
        $this->assertSame('100.00', (string) $p->fresh()->cost_price);
        $this->actingAs($this->manager)->get(route('admin.purchases.index'))->assertOk()->assertSee('9,840.00'); // 80×98 + 20×100
        $this->actingAs($this->manager)->get(route('admin.purchases.print'))->assertOk()->assertSee('Pulse Traders');
        $this->actingAs($this->manager2)->get(route('admin.purchases.index'))->assertOk()->assertDontSee('Pulse Traders'); // অন্য শপের ম্যানেজার দেখে না
    }

    public function test_manager_commission_uses_admin_tiers_once_per_month(): void
    {
        Setting::set('mgr_comm_tiers', json_encode([['min' => 0, 'rate' => 1, 'bonus' => 0], ['min' => 100000, 'rate' => 2, 'bonus' => 500]]));
        $last = now()->subMonthNoOverflow()->startOfMonth()->addDays(5);
        $this->deliveredOrder($this->shop, 80000, $last);
        $this->deliveredOrder($this->shop, 30000, $last, 2000);   // মোট বিক্রি 108,000 → ২% + ৫০০ বোনাস
        $this->deliveredOrder($this->shop2, 50000, $last);        // 50,000 → ১%
        $this->deliveredOrder($this->shop, 999999, now()->subMonthsNoOverflow(3)); // অন্য মাস, গোনা হবে না

        $svc = app(ManagerCommissionService::class);
        $rows = $svc->creditMonth();
        $this->assertCount(2, $rows);
        $c1 = ManagerCommission::where('user_id', $this->manager->id)->firstOrFail();
        $this->assertSame('108000.00', (string) $c1->sales_amount);
        $this->assertSame('2660.00', (string) $c1->amount); // 2160 + 500
        $this->assertSame('500.00', (string) ManagerCommission::where('user_id', $this->manager2->id)->value('amount'));

        // একই মাস দুবার না
        $this->assertCount(0, $svc->creditMonth());
        $this->assertSame(2, ManagerCommission::count());

        // অ্যাডমিন একজনের আলাদা হার দিতে পারে
        $this->actingAs($this->owner)->post(route('admin.manager-commissions.rate', $this->manager2), ['commission_rate' => 3])->assertSessionHasNoErrors();
        [, , $amount] = $svc->forSales('50000', $this->manager2->fresh());
        $this->assertSame('1500.00', $amount);

        // পেজগুলো
        $this->actingAs($this->owner)->get(route('admin.manager-commissions.index'))->assertOk()->assertSee('Manager One');
        $this->actingAs($this->manager)->get(route('admin.earnings.index'))->assertOk()->assertSee('2,660.00');
        $this->actingAs($this->manager)->get(route('admin.manager-commissions.index'))->assertForbidden();
        $this->actingAs($this->owner)->put(route('admin.manager-commissions.settings'), ['tiers' => [['min' => 0, 'rate' => 1.25]], 'mgr_comm_enabled' => 1, 'mgr_comm_min_withdraw' => 200])->assertSessionHasNoErrors();
        $this->assertSame(1.25, ManagerCommissionService::tiers()[0]['rate']);
    }

    public function test_manager_withdraw_request_pay_reject_and_pdf(): void
    {
        ManagerCommission::create(['user_id' => $this->manager->id, 'shop_id' => $this->shop->id, 'period_key' => '2026-10', 'period_start' => '2026-10-01', 'period_end' => '2026-10-31', 'sales_amount' => 100000, 'rate' => 2, 'amount' => 2000]);
        Setting::set('mgr_comm_min_withdraw', '500');
        $svc = app(ManagerCommissionService::class);

        $this->actingAs($this->manager)->post(route('admin.earnings.withdraw'), ['amount' => 300, 'method' => 'bkash', 'account_no' => '01811111111'])->assertSessionHas('error'); // সর্বনিম্নের কম
        $this->actingAs($this->manager)->post(route('admin.earnings.withdraw'), ['amount' => 2500, 'method' => 'bkash', 'account_no' => '01811111111'])->assertSessionHas('error'); // ব্যালেন্সের বেশি
        $this->actingAs($this->manager)->post(route('admin.earnings.withdraw'), ['amount' => 1500, 'method' => 'bkash', 'account_no' => '01811111111'])->assertSessionHas('success');
        $this->assertSame('500.00', $svc->balance($this->manager));
        $this->actingAs($this->manager)->post(route('admin.earnings.withdraw'), ['amount' => 600, 'method' => 'nagad', 'account_no' => '01811111111'])->assertSessionHas('error'); // বাকি মাত্র ৫০০

        $w = ManagerWithdrawal::firstOrFail();
        $this->assertStringStartsWith('MW-', $w->withdrawal_no);
        // অফিস অ্যাডমিন পরিশোধ করতে পারে না, শুধু সুপার অ্যাডমিন
        $admin = User::create(['name' => 'Admin', 'phone' => '01711111111', 'password' => 'admin12345', 'role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->post(route('admin.manager-withdrawals.pay', $w), ['trx_id' => 'X'])->assertForbidden();
        $this->actingAs($this->owner)->post(route('admin.manager-withdrawals.reject', $w), ['admin_note' => 'Wrong number'])->assertSessionHas('success');
        $this->assertSame('2000.00', $svc->balance($this->manager)); // বাতিলে টাকা ফেরত
        $this->actingAs($this->owner)->post(route('admin.manager-withdrawals.pay', $w), ['trx_id' => 'X'])->assertSessionHas('error'); // আগেই সম্পন্ন

        $w2 = $svc->requestWithdraw($this->manager, ['amount' => 1000, 'method' => 'bkash', 'account_no' => '01811111111']);
        $this->actingAs($this->owner)->post(route('admin.manager-withdrawals.pay', $w2), ['trx_id' => 'BK123'])->assertSessionHas('success');
        $this->assertSame('paid', $w2->fresh()->status);
        $this->assertSame('1000.00', $svc->balance($this->manager));

        // PDF: ম্যানেজার নিজের, অ্যাডমিন যেকোনো ম্যানেজারের
        $this->deliveredOrder($this->shop, 5000, now());
        $res = $this->actingAs($this->manager)->get(route('admin.earnings.pdf', ['month' => now()->format('Y-m')]));
        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->actingAs($this->owner)->get(route('admin.earnings.pdf', ['user_id' => $this->manager2->id, 'from' => now()->subMonth()->toDateString(), 'to' => now()->toDateString()]))->assertOk();
        $this->actingAs($this->manager)->get(route('admin.earnings.pdf', ['user_id' => $this->manager2->id]))->assertOk(); // user_id উপেক্ষা: নিজেরটাই
    }

    public function test_each_shopkeeper_can_get_a_different_wallet_profit_rate(): void
    {
        Setting::set('profit_enabled', '1');
        Setting::set('profit_mode', 'percent');
        Setting::set('profit_rate', '1');
        Setting::set('profit_basis', 'current');
        Setting::set('profit_min_balance', '0');
        Setting::set('profit_only_approved', '0');
        $mk = function (string $phone, ?float $rate) {
            $u = User::create(['name' => 'SK', 'phone' => $phone, 'password' => 'secret123', 'role' => 'shopkeeper', 'status' => 'active']);
            ShopkeeperProfile::create(['user_id' => $u->id, 'business_name' => 'B' . $phone, 'owner_name' => 'O', 'address' => 'A', 'upazila_id' => 1, 'shop_id' => $this->shop->id, 'verification_status' => 'approved', 'profit_rate' => $rate]);
            app(WalletService::class)->credit($u, 10000, 'admin_adjust');

            return $u;
        };
        $normal = $mk('01911111111', null);   // সাধারণ ১% → ১০০
        $top = $mk('01922222222', null);      // অ্যাডমিন পরে ২.৫% দেবে → ২৫০
        $off = $mk('01933333333', null);      // ০ → প্রফিট নেই

        $this->actingAs($this->owner)->put(route('admin.profit.rates'), ['rates' => [$top->id => '2.5', $off->id => '0', $normal->id => '']])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->get(route('admin.profit.index'))->assertOk()->assertSee('B01922222222');
        $this->actingAs(User::create(['name' => 'A', 'phone' => '01711111111', 'password' => 'admin12345', 'role' => 'admin', 'status' => 'active']))
            ->put(route('admin.profit.rates'), ['rates' => [$normal->id => '9']])->assertForbidden(); // শুধু সুপার অ্যাডমিন

        $run = app(ProfitService::class)->distribute($this->owner);
        $this->assertSame('100.00', (string) ProfitDistribution::where('user_id', $normal->id)->value('amount'));
        $this->assertSame('250.00', (string) ProfitDistribution::where('user_id', $top->id)->value('amount'));
        $this->assertNull(ProfitDistribution::where('user_id', $off->id)->first());
        $this->assertEquals(2.5, (float) ProfitDistribution::where('user_id', $top->id)->value('rate'));
        $this->assertSame(2, $run->users_count);

        // দোকানদারের পেজ থেকে একজনের রেট, আর "টপ সেলার" বাটন
        $this->actingAs($this->owner)->post(route('admin.shopkeepers.profit-rate', $normal), ['profit_rate' => '1.75'])->assertSessionHasNoErrors();
        $this->assertEquals(1.75, (float) $normal->profile()->value('profit_rate'));
        $this->deliveredOrder($this->shop, 90000, now());
        $this->actingAs($this->owner)->post(route('admin.profit.top-sellers'), ['top' => 1, 'days' => 30, 'rate' => 3])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->get(route('admin.shopkeepers.show', $top))->assertOk();
    }
}
