<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\Features;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * UI v2: সব পেজ তিন রোলে ও তিন ভাষায় খোলে কিনা (কোনো 500 এরর নেই), সাপোর্ট টিকেট,
 * ফিচার পারমিশন আর দেশ বাছাই → ভাষা।  চালাও: php artisan test --filter=UiSmokeTest
 */
class UiSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
    }

    private function user(string $phone): User
    {
        return User::where('phone', $phone)->firstOrFail();
    }

    public function test_all_pages_render_for_every_role_and_language(): void
    {
        $order = Order::first();
        $ticket = SupportTicket::first();
        $plan = \App\Models\InstallmentPlan::first();
        $sk = $this->user('01911111111');
        $fv = \App\Models\FieldVerification::where('status', 'submitted')->firstOrFail();
        $fvOfficer = \App\Models\FieldVerification::where('status', 'assigned')->firstOrFail();
        $offer = \App\Models\CashbackOffer::firstOrFail();
        $dalId = \App\Models\Product::where('sku', 'DAL-1')->value('id');
        $supplier = \App\Models\Supplier::firstOrFail();
        $supplyOrder = \App\Models\SupplyOrder::firstOrFail();
        $dhaka = $this->user('01511111111')->district_id;
        $this->actingAs($sk)->post('/cart', ['product_id' => \App\Models\Product::where('sku', 'SUGAR-1')->value('id'), 'qty' => 1]);

        $adminPages = ['/admin', '/admin/shopkeepers', "/admin/shopkeepers/{$sk->id}", '/admin/orders', "/admin/orders/{$order->id}",
            '/admin/installments', '/admin/installments?tab=overdue', '/admin/plans', "/admin/plans/{$plan->id}", '/admin/payments',
            '/admin/wallet-transactions', '/admin/vouchers', '/admin/stocks', '/admin/stocks/movements', '/admin/products',
            '/admin/products/create', '/admin/categories', '/admin/categories/create', '/admin/categories/1/edit', '/admin/products/1/edit', '/admin/shops/1/edit', '/admin/managers/2/edit', '/admin/reports', '/admin/reports/sales',
            '/admin/reports/collection', '/admin/reports/overdue', '/admin/reports/credit-exposure', '/admin/reports/shop-performance',
            '/admin/reports/wallet-statement', '/admin/shops', '/admin/shops/create', '/admin/managers', '/admin/managers/create',
            '/admin/settings', '/admin/activity-logs', '/admin/sms-logs', '/admin/features', '/admin/support',
            "/admin/support/{$ticket->id}", '/admin/search?q=01',
            // v4
            '/admin/field', '/admin/field/verifications', "/admin/field/verifications/{$fv->id}", '/admin/field/team', '/admin/field/performance',
            '/admin/cashback', '/admin/cashback/create', "/admin/cashback/{$offer->id}/edit", '/admin/profit', '/admin/gateway-report',
            '/admin/admins', '/admin/admins/create', '/admin/payments?gateway=sslcommerz',
            '/admin/shop-reports', '/admin/shop-reports/1', '/admin/shop-reports/1/print',
            // v4.1
            '/admin/manager-commissions', '/admin/manager-commissions?wstatus=pending', '/admin/purchases', '/admin/purchases?shop_id=1', '/admin/purchases/print',
            '/admin/products?added_by=managers', "/admin/products/{$dalId}/edit", '/admin/profit?rq=01&rate=custom',
            // v5.0
            '/admin/suppliers', '/admin/suppliers/create', "/admin/suppliers/{$supplier->id}", "/admin/suppliers/{$supplier->id}/edit", '/admin/supply-orders',
            '/admin/supplier-payouts', '/admin/supplier-payouts/print', '/admin/team', '/admin/team?role=delivery_man', '/admin/rewards', '/admin/business-settings',
            '/admin/deliveries', '/admin/zone', "/admin/zone?district_id={$dhaka}", "/admin/zone/orders?district_id={$dhaka}", "/admin/zone/shopkeepers?district_id={$dhaka}",
            "/admin/zone/suppliers?district_id={$dhaka}", "/admin/zone/team?district_id={$dhaka}", '/admin/vouchers?kind=agreement', '/admin/banners', '/admin/banners/create',
            '/admin/coupons/create', '/admin/notices', '/admin/products?district_id=' . $dhaka];
        $zonalPages = ['/admin/zone', '/admin/zone/orders', '/admin/zone/shopkeepers', '/admin/zone/suppliers', '/admin/zone/team', '/admin/products', '/admin/products/create', '/admin/deliveries', "/admin/zone/orders/{$supplyOrder->order_id}", "/admin/zone/orders/{$supplyOrder->order_id}/invoice"];
        $deliveryPages = ['/admin/delivery'];
        $supplierPages = ['/admin/supplier', '/admin/supplier/orders', "/admin/supplier/orders/{$supplyOrder->id}", '/admin/supplier/accounts', '/admin/supplier/payouts'];
        $fieldManagerPages = ['/admin/field', '/admin/field/verifications', "/admin/field/verifications/{$fv->id}", '/admin/field/team', '/admin/field/performance'];
        $fieldOfficerPages = ['/admin/field', '/admin/field/verifications', "/admin/field/verifications/{$fvOfficer->id}", "/admin/field/verifications/{$fvOfficer->id}/visit"];
        $officeAdminPages = ['/admin', '/admin/field', '/admin/cashback', '/admin/profit', '/admin/gateway-report', '/admin/orders', "/admin/orders/{$order->id}", "/admin/shopkeepers/{$sk->id}"];
        $managerPages = ['/admin', '/admin/shopkeepers', '/admin/orders', '/admin/installments', '/admin/plans', '/admin/payments',
            '/admin/wallet-transactions', '/admin/vouchers', '/admin/stocks', '/admin/products', '/admin/categories', '/admin/reports',
            '/admin/support', "/admin/support/{$ticket->id}", '/admin/search?q=01', '/admin/shop-reports/1', '/admin/shop-reports/1/print?month=' . now()->format('Y-m'),
            '/admin/earnings', '/admin/purchases', '/admin/purchases/print?month=' . now()->format('Y-m'), '/admin/products/create', '/admin/products?mine=1', "/admin/products/{$dalId}/edit"];
        $shopPages = ['/dashboard', '/products', '/categories', '/cart', '/orders', "/orders/{$order->id}", '/installments',
            "/installments/{$plan->id}", '/wallet', '/statement', '/my-shop', '/settings', '/support', '/support/new',
            "/support/{$ticket->id}", '/profile', '/credit', '/checkout', '/rewards'];

        foreach (['bn', 'en', 'hi'] as $locale) {
            foreach ([['01700000000', $adminPages], ['01811111111', $managerPages], ['01911111111', $shopPages], ['01711111111', $officeAdminPages],
                ['01611111111', $fieldManagerPages], [$fvOfficer->officer->phone, $fieldOfficerPages],
                ['01511111111', $zonalPages], ['01522222222', $deliveryPages], ['01533333333', $supplierPages]] as [$phone, $pages]) {
                $this->actingAs($this->user($phone));
                foreach ($pages as $url) {
                    $res = $this->withSession(['locale' => $locale])->get($url);
                    $this->assertContains($res->status(), [200], "{$phone} {$locale} {$url} → {$res->status()}");
                }
            }
            auth()->logout();
            foreach (['/login', '/register', '/admin/login', '/forgot-password', '/'] as $url) {
                $res = $this->withSession(['locale' => $locale])->get($url);
                $this->assertContains($res->status(), [200, 302], "guest {$locale} {$url} → {$res->status()}");
            }
        }
    }

    public function test_support_ticket_goes_to_shop_manager_and_admin(): void
    {
        $sk = $this->user('01922222222'); // ধামরাই শপ (ম্যানেজার 01822222222)
        $this->actingAs($sk)->post('/support', ['subject' => 'Test', 'category' => 'order', 'body' => 'Hello'])->assertRedirect();
        $ticket = SupportTicket::latest('id')->first();
        $this->assertSame($sk->profile->shop_id, $ticket->shop_id);

        // অন্য শপের ম্যানেজার দেখতে পারবে না
        $this->actingAs($this->user('01811111111'))->get("/admin/support/{$ticket->id}")->assertForbidden();
        // নিজের শপের ম্যানেজার উত্তর দিতে পারবে
        $this->actingAs($this->user('01822222222'))->post("/admin/support/{$ticket->id}/reply", ['body' => 'Reply'])->assertRedirect();
        $this->assertSame('answered', $ticket->fresh()->status);
        $this->assertTrue($ticket->fresh()->user_unread);
        // অ্যাডমিন সব দেখে
        $this->actingAs($this->user('01700000000'))->get("/admin/support/{$ticket->id}")->assertOk()->assertSee('Reply');
    }

    public function test_feature_permission_hides_and_blocks(): void
    {
        $this->actingAs($this->user('01700000000'))
            ->put('/admin/features', ['features' => ['sk.wallet' => '0', 'mg.reports' => '0']])->assertRedirect();
        Features::flush();

        $this->actingAs($this->user('01911111111'))->get('/wallet')->assertForbidden();
        $this->actingAs($this->user('01911111111'))->get('/dashboard')->assertOk()->assertDontSee('href="' . url('/wallet') . '"', false);
        $this->actingAs($this->user('01811111111'))->get('/admin/reports')->assertForbidden();
        // সুপার অ্যাডমিনের কিছু বন্ধ হয় না
        $this->actingAs($this->user('01700000000'))->get('/admin/reports')->assertOk();
    }

    public function test_country_selection_sets_language(): void
    {
        $this->get('/locale/country/2')->assertRedirect();           // ভারত
        $this->get('/login')->assertOk()->assertSee('lang="hi"', false);
        $this->post('/login', ['phone' => '01911111111', 'password' => 'shop12345', 'country_id' => 3])->assertRedirect(route('dashboard'));
        $this->assertSame('en', $this->user('01911111111')->locale);
        $this->get('/dashboard')->assertSee('lang="en"', false);
    }
}
