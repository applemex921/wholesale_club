<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\User;
use App\Services\PaymentService;
use App\Support\Money;
use Database\Seeders\CountrySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * PayStation গেটওয়ে (Http::fake দিয়ে): পেমেন্ট শুরু → ফেরা → সার্ভার থেকে যাচাই → টাকা যোগ; ভুল টাকা / বাতিল / IPN / সংযোগ পরীক্ষা।
 * চালাও: php artisan test --filter=PaystationGatewayTest
 */
class PaystationGatewayTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private string $status = 'Success';

    private string $paid = '500';

    private bool $initFail = false;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'bn']);
        $this->seed([CountrySeeder::class, LocationSeeder::class, SettingSeeder::class]);
        $this->admin = User::create(['name' => 'Admin', 'phone' => '01700000000', 'password' => 'admin12345', 'role' => 'super_admin', 'status' => 'active']);
        foreach (['paystation_enabled' => '1', 'paystation_sandbox' => '1', 'paystation_merchant_id' => '104-1653730183', 'paystation_password' => 'gamecoderstorepass', 'sslc_enabled' => '0'] as $k => $v) {
            Setting::set($k, $v);
        }
        Http::fake([
            'sandbox.paystation.com.bd/initiate-payment' => fn ($req) => $this->initFail
                ? Http::response(['status_code' => '2001', 'status' => 'failed', 'message' => 'Invalid Token'])
                : Http::response(['status_code' => '200', 'status' => 'success', 'message' => 'Payment Link Created Successfully.',
                'payment_amount' => '500', 'invoice_number' => 'X', 'payment_url' => 'https://sandbox.paystation.com.bd/checkout/abc']),
            'sandbox.paystation.com.bd/transaction-status' => fn ($req) => Http::response(['status_code' => '200', 'status' => 'success', 'message' => 'Transaction found',
                'data' => ['invoice_number' => $req['invoice_number'], 'trx_status' => $this->status, 'trx_id' => 'PS123', 'payment_amount' => $this->paid, 'payment_method' => 'bKash']]),
        ]);
    }

    private function shopkeeper(): User
    {
        $shop = Shop::create(['name' => 'Shop 1', 'upazila_id' => 1, 'is_default' => true]);
        $user = User::create(['name' => 'SK', 'phone' => '01911111111', 'password' => 'secret123', 'role' => 'shopkeeper', 'status' => 'active', 'phone_verified_at' => now()]);
        ShopkeeperProfile::create(['user_id' => $user->id, 'business_name' => 'B', 'owner_name' => 'O', 'address' => 'Bazar', 'upazila_id' => 1, 'shop_id' => $shop->id, 'verification_status' => 'approved']);

        return $user;
    }

    public function test_wallet_topup_is_credited_only_after_server_verification(): void
    {
        $user = $this->shopkeeper();
        $this->assertArrayHasKey('paystation', PaymentService::onlineGateways());
        $this->actingAs($user)->post('/wallet/topup', ['amount' => 500, 'method' => 'online', 'online_gateway' => 'paystation'])
            ->assertRedirect('https://sandbox.paystation.com.bd/checkout/abc');
        $p = Payment::where('gateway', 'paystation')->firstOrFail();

        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/initiate-payment')
            && collect($req->data())->firstWhere('name', 'invoice_number')['contents'] === $p->tran_id
            && collect($req->data())->firstWhere('name', 'payment_amount')['contents'] === '500'
            && collect($req->data())->firstWhere('name', 'merchantId')['contents'] === '104-1653730183'
            && str_contains(collect($req->data())->firstWhere('name', 'callback_url')['contents'], '/payment/paystation/' . $p->tran_id));

        // ব্রাউজার ফেরত আসে (CSRF ছাড়া GET/POST দুটোই চলে)
        $this->get('/payment/paystation/' . $p->tran_id . '?status=Successful&invoice_number=' . $p->tran_id . '&trx_id=PS123')->assertOk();
        $this->assertSame('success', $p->fresh()->status);
        $this->assertSame('PS123', $p->fresh()->receipt_no);
        $this->assertSame(0, Money::cmp($user->fresh()->wallet_balance, 500));
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/transaction-status') && $req->hasHeader('merchantId', '104-1653730183'));

        // আবার ফিরলে বা IPN এলে দ্বিগুণ যোগ হয় না
        $this->postJson('/payment/paystation-ipn', ['invoice_number' => $p->tran_id, 'trx_status' => 'Success', 'trx_id' => 'PS123', 'trx_amount' => '500'])->assertOk();
        $this->assertSame(0, Money::cmp($user->fresh()->wallet_balance, 500));
    }

    public function test_wrong_amount_or_fake_success_query_is_not_credited(): void
    {
        $user = $this->shopkeeper();
        $this->paid = '100'; // PayStation বলছে ১০০ এসেছে, পেমেন্ট ছিল ৫০০
        $this->actingAs($user)->post('/wallet/topup', ['amount' => 500, 'method' => 'online', 'online_gateway' => 'paystation']);
        $p = Payment::where('gateway', 'paystation')->firstOrFail();
        $this->get('/payment/paystation/' . $p->tran_id . '?status=Successful')->assertOk();
        $this->assertSame('failed', $p->fresh()->status);
        $this->assertSame(0, Money::cmp($user->fresh()->wallet_balance, 0));

        // সার্ভার "processing" বললে ব্রাউজারের Successful এ কিছু হয় না
        $this->paid = '500';
        $this->status = 'processing';
        $this->post('/wallet/topup', ['amount' => 500, 'method' => 'online', 'online_gateway' => 'paystation']);
        $p2 = Payment::where('gateway', 'paystation')->latest('id')->firstOrFail();
        $this->get('/payment/paystation/' . $p2->tran_id . '?status=Successful')->assertOk()->assertSee('যাচাই চলছে');
        $this->assertSame('initiated', $p2->fresh()->status);

        // পরে সফল হলে অটো রিকনসাইল টাকা যোগ করে
        $this->status = 'Success';
        $p2->forceFill(['created_at' => now()->subMinutes(20)])->save();
        app(PaymentService::class)->reconcile();
        $this->assertSame('success', $p2->fresh()->status);
        $this->assertSame(0, Money::cmp($user->fresh()->wallet_balance, 500));
    }

    public function test_cancel_and_ipn_only_payment(): void
    {
        $user = $this->shopkeeper();
        $this->status = 'processing';
        $this->actingAs($user)->post('/wallet/topup', ['amount' => 500, 'method' => 'online', 'online_gateway' => 'paystation']);
        $p = Payment::where('gateway', 'paystation')->firstOrFail();
        $this->get('/payment/paystation/' . $p->tran_id . '?status=Canceled')->assertOk()->assertSee('বাতিল')
            ->assertSee('আবার পেমেন্ট করুন')->assertSee(route('wallet.index'), false)->assertDontSee('যাচাই চলছে'); // v6.0: অপেক্ষা নয়, আবার চেষ্টা
        $this->assertSame('cancelled', $p->fresh()->status);

        // ব্রাউজার বন্ধ হয়ে গেলেও IPN দিয়ে টাকা যোগ
        $this->post('/wallet/topup', ['amount' => 500, 'method' => 'online', 'online_gateway' => 'paystation']);
        $p2 = Payment::where('gateway', 'paystation')->latest('id')->firstOrFail();
        $this->status = 'Success';
        auth()->logout();
        $this->postJson('/payment/paystation-ipn', ['invoice_number' => $p2->tran_id, 'trx_status' => 'Success', 'trx_id' => 'PS9', 'trx_amount' => '500'])
            ->assertOk()->assertJson(['status' => 'success']);
        $this->assertSame(0, Money::cmp($user->fresh()->wallet_balance, 500));
    }

    public function test_admin_setup_page_and_connection_test(): void
    {
        $this->actingAs($this->admin)->get('/admin/setup/payments')->assertOk()->assertSee('PayStation')
            ->assertSee(route('payment.paystation.ipn'));
        $this->post(route('admin.integrations.test', 'paystation'))->assertSessionHas('success');
        $this->assertNotSame('gamecoderstorepass', \DB::table('settings')->where('key', 'paystation_password')->value('value')); // এনক্রিপ্ট করা

        $this->initFail = true;
        $this->post(route('admin.integrations.test', 'paystation'))->assertSessionHas('error');
    }
}
