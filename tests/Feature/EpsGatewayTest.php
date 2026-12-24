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
 * v6.1 EPS গেটওয়ে (Http::fake): টোকেন (x-hash = HMAC-SHA512(userName)) → InitializeEPS (x-hash = HMAC-SHA512(merchantTransactionId))
 * → ফেরা → CheckMerchantTransactionStatus এ "Success" + সঠিক টাকা হলে তবেই যোগ। বাতিল / ভুল টাকা / রিকনসাইল / সংযোগ পরীক্ষা।
 * চালাও: php artisan test --filter=EpsGatewayTest
 */
class EpsGatewayTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private string $status = 'Success';

    private string $paid = '500.00';

    private bool $tokenFail = false;

    private const KEY = 'test-hash-key';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'bn']);
        $this->seed([CountrySeeder::class, LocationSeeder::class, SettingSeeder::class]);
        $this->admin = User::create(['name' => 'Admin', 'phone' => '01700000000', 'password' => 'admin12345', 'role' => 'super_admin', 'status' => 'active']);
        foreach (['eps_enabled' => '1', 'eps_sandbox' => '1', 'eps_username' => 'merchant@example.com', 'eps_password' => 'sandbox-pass',
            'eps_store_id' => '00000000-0000-0000-0000-000000000001', 'eps_hash_key' => self::KEY, 'sslc_enabled' => '0'] as $k => $v) {
            Setting::set($k, $v);
        }
        Http::fake([
            'sandboxpgapi.eps.com.bd/v1/Auth/GetToken' => fn ($req) => $this->tokenFail
                ? Http::response(['token' => null, 'errorMessage' => 'Invalid hash'], 400)
                : Http::response(['token' => 'TKN', 'expireDate' => now()->addHour()->toIso8601String()]),
            'sandboxpgapi.eps.com.bd/v1/EPSEngine/InitializeEPS' => Http::response(['TransactionId' => 'EPS-T1', 'RedirectURL' => 'https://sandboxpgapi.eps.com.bd/pay/abc', 'ErrorMessage' => '', 'ErrorCode' => null]),
            'sandboxpgapi.eps.com.bd/v1/EPSEngine/CheckMerchantTransactionStatus*' => fn ($req) => Http::response([
                'MerchantTransactionId' => $req->data()['merchantTransactionId'] ?? null, 'Status' => $this->status, 'TotalAmount' => $this->paid,
                'EpsTransactionId' => 'EPS-T1', 'FinancialEntity' => 'bKash', 'ErrorCode' => null, 'ErrorMessage' => null]),
        ]);
    }

    private static function h(string $v): string
    {
        return base64_encode(hash_hmac('sha512', $v, self::KEY, true));
    }

    private function shopkeeper(): User
    {
        $shop = Shop::create(['name' => 'Shop 1', 'upazila_id' => 1, 'is_default' => true]);
        $user = User::create(['name' => 'SK', 'phone' => '01911111111', 'password' => 'secret123', 'role' => 'shopkeeper', 'status' => 'active', 'phone_verified_at' => now()]);
        ShopkeeperProfile::create(['user_id' => $user->id, 'business_name' => 'B', 'owner_name' => 'O', 'address' => 'Bazar', 'upazila_id' => 1, 'shop_id' => $shop->id, 'verification_status' => 'approved']);

        return $user;
    }

    public function test_topup_credited_only_after_eps_server_says_success(): void
    {
        $user = $this->shopkeeper();
        $this->assertArrayHasKey('eps', PaymentService::onlineGateways());
        $this->actingAs($user)->post('/wallet/topup', ['amount' => 500, 'method' => 'online', 'online_gateway' => 'eps'])
            ->assertRedirect('https://sandboxpgapi.eps.com.bd/pay/abc');
        $p = Payment::where('gateway', 'eps')->firstOrFail();
        $this->assertSame('EPS-T1', $p->gateway_ref);

        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/v1/Auth/GetToken') && $req->hasHeader('x-hash', self::h('merchant@example.com'))
            && $req['userName'] === 'merchant@example.com' && $req['password'] === 'sandbox-pass');
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/InitializeEPS') && $req->hasHeader('Authorization', 'Bearer TKN')
            && $req->hasHeader('x-hash', self::h($p->tran_id)) && $req['merchantTransactionId'] === $p->tran_id
            && $req['storeId'] === '00000000-0000-0000-0000-000000000001' && (float) $req['totalAmount'] === 500.0
            && str_contains($req['successUrl'], '/payment/eps/' . $p->tran_id . '/success') && str_contains($req['cancelUrl'], '/cancel')
            && $req['customerPhone'] === '01911111111' && count($req['ProductList']) === 1 && $req['transactionTypeId'] === 10);

        // EPS থেকে ফেরা (CSRF ছাড়া POST) → সার্ভারে যাচাই → টাকা যোগ
        $this->post('/payment/eps/' . $p->tran_id . '/success', ['Status' => 'Success'])->assertOk();
        $this->assertSame('success', $p->fresh()->status);
        $this->assertSame(0, Money::cmp($user->fresh()->wallet_balance, 500));
        Http::assertSent(fn ($req) => str_contains($req->url(), 'CheckMerchantTransactionStatus?merchantTransactionId=' . $p->tran_id) && $req->hasHeader('x-hash', self::h($p->tran_id)));

        // আবার ফিরলেও দ্বিগুণ নয়
        $this->get('/payment/eps/' . $p->tran_id . '/success')->assertOk();
        $this->assertSame(0, Money::cmp($user->fresh()->wallet_balance, 500));
    }

    public function test_wrong_amount_cancel_and_reconcile(): void
    {
        $user = $this->shopkeeper();
        $this->paid = '100.00';
        $this->actingAs($user)->post('/wallet/topup', ['amount' => 500, 'method' => 'online', 'online_gateway' => 'eps']);
        $p = Payment::where('gateway', 'eps')->firstOrFail();
        $this->get('/payment/eps/' . $p->tran_id . '/success')->assertOk();
        $this->assertSame('failed', $p->fresh()->status);
        $this->assertSame(0, Money::cmp($user->fresh()->wallet_balance, 0));

        // বাতিল করে ফিরলে (EPS এখনো Initiated) → বাতিল, আবার চেষ্টা করা যায়
        $this->paid = '500.00';
        $this->status = 'Initiated';
        $this->post('/wallet/topup', ['amount' => 500, 'method' => 'online', 'online_gateway' => 'eps']);
        $p2 = Payment::where('gateway', 'eps')->latest('id')->firstOrFail();
        $this->get('/payment/eps/' . $p2->tran_id . '/cancel')->assertOk()->assertSee('বাতিল');
        $this->assertSame('cancelled', $p2->fresh()->status);

        // success এ ফিরল কিন্তু সার্ভার এখনো নিশ্চিত না → অপেক্ষা; পরে রিকনসাইল টাকা যোগ করে
        $this->post('/wallet/topup', ['amount' => 500, 'method' => 'online', 'online_gateway' => 'eps']);
        $p3 = Payment::where('gateway', 'eps')->latest('id')->firstOrFail();
        $this->get('/payment/eps/' . $p3->tran_id . '/success')->assertOk();
        $this->assertSame('initiated', $p3->fresh()->status);
        $this->status = 'Success';
        $p3->forceFill(['created_at' => now()->subMinutes(20)])->save();
        app(PaymentService::class)->reconcile();
        $this->assertSame('success', $p3->fresh()->status);
        $this->assertSame(0, Money::cmp($user->fresh()->wallet_balance, 500));
    }

    public function test_admin_setup_and_connection_test(): void
    {
        $this->actingAs($this->admin)->get('/admin/setup/payments')->assertOk()->assertSee('EPS')->assertSee('Hash Key');
        $this->post(route('admin.integrations.test', 'eps'))->assertSessionHas('success');
        $this->assertNotSame(self::KEY, \DB::table('settings')->where('key', 'eps_hash_key')->value('value')); // এনক্রিপ্ট করা
        $this->tokenFail = true;
        \Illuminate\Support\Facades\Cache::flush();
        $this->post(route('admin.integrations.test', 'eps'))->assertSessionHas('error');
        Setting::set('eps_hash_key', '');
        $this->post(route('admin.integrations.test', 'eps'))->assertSessionHas('error');
        $this->assertArrayNotHasKey('eps', PaymentService::onlineGateways());
    }
}
