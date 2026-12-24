<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\KycRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\SmsLog;
use App\Models\Upazila;
use App\Models\User;
use App\Services\CreditService;
use App\Services\InstallmentService;
use App\Services\OrderService;
use App\Services\StockService;
use App\Support\Buyer;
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
 * v6.0: সাধারণ কাস্টমার (আলাদা প্রোডাক্ট/দাম/মেয়াদ), সহজ রেজিস্ট্রেশন + OTP লগইন, NID যাচাই → ক্রেডিট/কিস্তি,
 *       MRAM SMS, কিস্তি শুরুর SMS, পেমেন্ট বাতিলের পর আবার পেমেন্ট, মোবাইল ড্যাশবোর্ড।
 * চালাও: php artisan test --filter=V60FeaturesTest
 */
class V60FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    private Product $rice;

    private Product $soap;

    private Product $toy;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'bn']);
        Storage::fake('local');
        $this->seed([CountrySeeder::class, LocationSeeder::class, SettingSeeder::class]);
        $this->admin = User::create(['name' => 'Admin', 'phone' => '01700000000', 'password' => 'admin12345', 'role' => 'super_admin', 'status' => 'active']);
        $this->shop = Shop::create(['name' => 'Shop 1', 'upazila_id' => 1, 'is_default' => true]);
        $cat = Category::create(['name' => 'Cat', 'slug' => 'cat']);
        // সবার জন্য, কাস্টমারের দাম আলাদা
        $this->rice = Product::create(['category_id' => $cat->id, 'name' => 'চাল', 'sku' => 'R1', 'price' => 1000, 'customer_price' => 1200, 'audience' => 'all']);
        // শুধু দোকানদার
        $this->soap = Product::create(['category_id' => $cat->id, 'name' => 'সাবান কার্টন', 'sku' => 'S1', 'price' => 500, 'audience' => 'shop']);
        // শুধু সাধারণ কাস্টমার
        $this->toy = Product::create(['category_id' => $cat->id, 'name' => 'খেলনা', 'sku' => 'T1', 'price' => 300, 'audience' => 'customer']);
        foreach ([$this->rice, $this->soap, $this->toy] as $p) {
            app(StockService::class)->stockIn($this->shop->id, $p->id, 20);
        }
    }

    private function buyer(string $phone, string $type = 'shop', bool $nid = false): User
    {
        $user = User::create(['name' => 'B ' . $type, 'phone' => $phone, 'password' => 'secret123', 'role' => 'shopkeeper', 'account_type' => $type, 'status' => 'active', 'phone_verified_at' => now()]);
        ShopkeeperProfile::create(['user_id' => $user->id, 'business_name' => 'B', 'owner_name' => 'O', 'address' => 'Bazar', 'upazila_id' => 1,
            'shop_id' => $this->shop->id, 'verification_status' => 'approved', 'nid_verified_at' => $nid ? now() : null]);

        return $user->fresh();
    }

    private function lastOtp(string $phone): string
    {
        preg_match('/OTP:? (\d{6})/', SmsLog::where('phone', $phone)->latest('id')->value('message'), $m);

        return $m[1];
    }

    private function regData(array $extra = []): array
    {
        $u = Upazila::find(1);

        return $extra + ['account_type' => 'customer', 'country_id' => 1, 'name' => 'Rahim', 'phone' => '01812345678', 'address' => 'Road 1',
            'division_id' => $u->district->division_id, 'district_id' => $u->district_id, 'upazila_id' => 1, 'terms' => '1', 'password' => 'mypass12', 'password_confirmation' => 'mypass12'];
    }

    public function test_customer_sees_own_products_and_prices(): void
    {
        $shop = $this->buyer('01911111111', 'shop');
        $cust = $this->buyer('01922222222', 'customer');

        $this->actingAs($shop)->get('/products')->assertOk()->assertSee('সাবান কার্টন')->assertDontSee('খেলনা')->assertSee('1,000');
        $this->actingAs($cust)->get('/products')->assertOk()->assertSee('খেলনা')->assertDontSee('সাবান কার্টন')->assertSee('1,200');

        // কার্টে দাম ক্রেতা অনুযায়ী; অন্যের প্রোডাক্ট কার্টে যোগ হয় না
        $this->actingAs($cust)->post('/cart', ['product_id' => $this->soap->id, 'qty' => 1])->assertSessionHas('error');
        $this->actingAs($cust)->post('/cart', ['product_id' => $this->rice->id, 'qty' => 2]);
        $lines = app(\App\Services\CartService::class)->lines($cust);
        $this->assertSame(0, Money::cmp($lines->first()->line_total, 2400));

        // অর্ডারে কাস্টমারের দাম, দোকানদারের অর্ডারে দোকানদারের দাম
        $cust->forceFill(['wallet_balance' => 10000])->save();
        $shop->forceFill(['wallet_balance' => 10000])->save();
        $o1 = app(OrderService::class)->place($cust->fresh(), [$this->rice->id => 1], 'wallet');
        $o2 = app(OrderService::class)->place($shop->fresh(), [$this->rice->id => 1], 'wallet');
        $this->assertSame(0, Money::cmp($o1->subtotal, 1200));
        $this->assertSame(0, Money::cmp($o2->subtotal, 1000));
        $this->expectException(\App\Exceptions\BusinessException::class);
        app(OrderService::class)->place($shop->fresh(), [$this->toy->id => 1], 'wallet');
    }

    public function test_customer_has_separate_tenors_and_limit_options(): void
    {
        Setting::set('loan_tenors', '[{"days":10,"percent":3,"reward":0}]');
        Setting::set('loan_tenors_customer', '[{"days":15,"percent":6,"reward":0}]');
        Setting::set('credit_limit_options', '5000,10000');
        Setting::set('credit_limit_options_customer', '1000,2000');
        $this->assertSame([10], collect(Buyer::as('shop', fn () => InstallmentService::tenors()))->pluck('days')->all());
        $this->assertSame([15], collect(Buyer::as('customer', fn () => InstallmentService::tenors()))->pluck('days')->all());
        $this->assertSame([1000, 2000], Buyer::as('customer', fn () => \App\Services\FieldVerificationService::limitOptions()));
        // খালি রাখলে দোকানদারেরটাই
        Setting::set('loan_tenors_customer', '');
        $this->assertSame([10], collect(Buyer::as('customer', fn () => InstallmentService::tenors()))->pluck('days')->all());

        // অ্যাডমিন পেজ থেকে সেভ
        $this->actingAs($this->admin)->get('/admin/business-settings')->assertOk()->assertSee('সাধারণ কাস্টমার')->assertSee('OTP');
        $this->actingAs($this->admin)->put('/admin/business-settings', [
            'loan_early_days' => 0, 'reward_hold_hours' => 24, 'reward_purchase_percent' => 0, 'reward_min_convert' => 0, 'credit_grow_percent' => 0,
            'credit_grow_cap' => 0, 'min_order_amount' => 0, 'min_order_credit' => 0, 'supplier_min_withdraw' => 0, 'installment_start' => 'after_delivery',
            'tenors' => [['days' => 10, 'percent' => 3, 'reward' => 0]], 'ctenors' => [['days' => 20, 'percent' => 7, 'reward' => 1]],
            'credit_limit_options_customer' => '1500, 3000', 'customer_enabled' => '1', 'customer_credit_enabled' => '1', 'otp_login' => '1', 'credit_requires_nid' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame([20], collect(Buyer::as('customer', fn () => InstallmentService::tenors()))->pluck('days')->all());
        $this->assertSame('1500,3000', Setting::get('credit_limit_options_customer'));
        $this->assertSame('0', Setting::get('welcome_sms')); // টিক না দিলে বন্ধ
    }

    public function test_customer_registers_anywhere_but_shopkeeper_needs_area_shop(): void
    {
        // যে জেলায় কোনো শপ নেই
        $far = Upazila::whereHas('district', fn ($q) => $q->where('id', '!=', Upazila::find(1)->district_id))->first();
        $farData = ['division_id' => $far->district->division_id, 'district_id' => $far->district_id, 'upazila_id' => $far->id];
        $this->get('/locale/country/1');
        $this->get('/register?type=customer')->assertOk()->assertSee('সাধারণ কাস্টমার')->assertDontSee('name="nid_no"', false)->assertSee('name="password"', false); // v6.1: রেজিস্ট্রেশনে পাসওয়ার্ড

        $this->post('/register', $this->regData(['account_type' => 'shop', 'phone' => '01812345670'] + $farData))->assertSessionHasErrors('upazila_id');
        $this->assertDatabaseMissing('users', ['phone' => '01812345670']);

        $this->post('/register', $this->regData($farData))->assertRedirect(route('otp.show'));
        $this->assertDatabaseMissing('users', ['phone' => '01812345678']); // v6.1: OTP এর আগে অ্যাকাউন্ট নেই
        $this->post('/verify-otp', ['code' => $this->lastOtp('01812345678')])->assertRedirect(route('dashboard'));
        $u = User::where('phone', '01812345678')->firstOrFail();
        $this->assertTrue($u->isCustomer());
        $this->assertSame($this->shop->id, $u->profile->shop_id); // কাছে শপ নেই → প্রধান শপ
        $this->assertAuthenticatedAs($u);
        $this->get('/dashboard')->assertOk()->assertSee('সাধারণ কাস্টমার')->assertSee('কিস্তি দিন')->assertSee('টাকা যোগ');
    }

    public function test_otp_login_without_password(): void
    {
        $u = $this->buyer('01933333333');
        $this->get('/login')->assertOk()->assertSee('OTP পাঠান')->assertSee('দোকানদার');
        $this->post('/login', ['phone' => '01999999999'])->assertSessionHasErrors('phone'); // অ্যাকাউন্ট নেই
        $this->post('/login', ['phone' => '01933333333'])->assertRedirect(route('otp.show'));
        $this->assertGuest();
        $this->get('/verify-otp')->assertOk()->assertSee('OTP দিয়ে লগইন');
        $this->post('/verify-otp', ['code' => '111111'])->assertSessionHas('error');
        $this->post('/verify-otp', ['code' => $this->lastOtp('01933333333')])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($u);
        $this->assertFalse(SmsLog::where('type', 'welcome')->exists()); // পুরনো অ্যাকাউন্ট — স্বাগতম SMS আবার নয়

        // পাসওয়ার্ড দিয়েও চলে; OTP লগইন বন্ধ থাকলে পাসওয়ার্ড বাধ্যতামূলক
        $this->post('/logout');
        $this->post('/login', ['phone' => '01933333333', 'password' => 'secret123'])->assertRedirect(route('dashboard'));
        $this->post('/logout');
        Setting::set('otp_login', '0');
        $this->post('/login', ['phone' => '01933333333'])->assertSessionHasErrors('password');
    }

    /** ফিল্ড অফিসারের ভিজিট রিপোর্ট (GPS/ছবি বাধ্যতামূলক নয়) */
    private function fieldVisit(\App\Models\FieldVerification $fv, User $officer, bool $nidMatched, int $limit): void
    {
        Setting::set('field_require_gps', '0');
        Setting::set('field_require_photo', '0');
        $svc = app(\App\Services\FieldVerificationService::class);
        if ($fv->officer_id !== $officer->id) {
            $svc->assign($fv, $officer, $this->admin);
        }
        $svc->submitVisit($fv->fresh(), $officer, ['shop_exists' => 1, 'owner_present' => 1, 'nid_matched' => $nidMatched ? 1 : 0, 'result' => 'recommend', 'recommended_limit' => $limit], []);
    }

    public function test_nid_kyc_is_verified_by_field_officer_for_customer(): void
    {
        Setting::set('credit_requires_field_verification', '1');
        $officer = User::create(['name' => 'FO', 'phone' => '01622222222', 'password' => 'field12345', 'role' => User::ROLE_FIELD_OFFICER, 'status' => 'active', 'upazila_id' => 1]);
        $cust = $this->buyer('01944444444', 'customer');
        $e = app(CreditService::class)->eligibility($cust);
        $this->assertSame('nid', $e['code']);
        $this->actingAs($cust)->get('/credit')->assertOk()->assertSee('NID জমা দিন')->assertSee('ক্রেডিট ব্যালেন্স যাচাই (NID)');

        $this->actingAs($cust)->post('/credit/nid', ['nid_no' => '১২৩৪৫৬৭৮৯০', 'nid_front' => UploadedFile::fake()->image('f.jpg'), 'nid_back' => UploadedFile::fake()->image('b.jpg'), 'requested_limit' => 2000])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $kyc = KycRequest::firstOrFail();
        $this->assertSame('1234567890', $kyc->nid_no);
        $this->assertTrue(SmsLog::where('type', 'kyc_submitted')->where('message', 'like', '%ফিল্ড অফিসার%')->exists());
        // NID জমা = ক্রেডিট ব্যালেন্সের আবেদন → থানার অফিসারের কাছে অটো পরিদর্শন
        $fv = \App\Models\FieldVerification::where('shopkeeper_id', $cust->id)->firstOrFail();
        $this->assertSame('kyc', $fv->source);
        $this->assertSame($officer->id, $fv->officer_id);
        $this->assertStringContainsString('ফিল্ড অফিসার', app(CreditService::class)->eligibility($cust->fresh())['reason']);
        $this->actingAs($cust)->get('/credit')->assertOk()->assertSee('ফিল্ড অফিসার শীঘ্রই');
        // দুবার জমা নয়
        $this->actingAs($cust)->post('/credit/nid', ['nid_no' => '1234567890', 'nid_front' => UploadedFile::fake()->image('f.jpg'), 'nid_back' => UploadedFile::fake()->image('b.jpg')])->assertSessionHas('error');

        // অফিসার: যাচাই পেজে NID নম্বর + ছবি দেখেন
        $this->actingAs($officer)->get('/admin/field/verifications/' . $fv->id)->assertOk()->assertSee('1234567890')->assertSee('গ্রাহকের জমা দেওয়া NID');
        $this->actingAs($officer)->get('/admin/field/verifications/' . $fv->id . '/visit')->assertOk()->assertSee('1234567890');
        $this->actingAs($officer)->get('/admin/field/kyc/' . $kyc->id . '/front')->assertOk();
        $other = User::create(['name' => 'FO2', 'phone' => '01633333333', 'password' => 'field12345', 'role' => User::ROLE_FIELD_OFFICER, 'status' => 'active']);
        $this->actingAs($other)->get('/admin/field/kyc/' . $kyc->id . '/front')->assertForbidden();

        // অ্যাডমিন NID পেজ থেকে সরাসরি অনুমোদন নয় — ফিল্ড যাচাই পেজে যেতে হবে
        $this->actingAs($this->admin)->get('/admin/kyc/' . $kyc->id)->assertOk()->assertSee('ফিল্ড যাচাই খুলুন');
        $this->actingAs($this->admin)->post('/admin/kyc/' . $kyc->id . '/approve', ['limit' => 2000])->assertSessionHas('error');
        $this->assertTrue($kyc->fresh()->isPending());

        // অফিসার NID মেলাননি → অ্যাডমিন অনুমোদন দিতে পারবেন না
        $field = app(\App\Services\FieldVerificationService::class);
        $this->fieldVisit($fv, $officer, false, 2000);
        try {
            $field->approve($fv->fresh(), $this->admin, 2000);
            $this->fail('NID না মিলিয়ে অনুমোদন হয়ে গেছে');
        } catch (\App\Exceptions\BusinessException $e) {
            $this->assertStringContainsString('NID', $e->getMessage());
        }
        // আবার ভিজিট, এবার NID মিলেছে → অনুমোদন → NID + ক্রেডিট ব্যালেন্স একসাথে চালু
        $field->sendBack($fv->fresh(), $this->admin, 'NID মিলিয়ে আসুন');
        $this->fieldVisit($fv->fresh(), $officer, true, 2000);
        $this->actingAs($this->admin)->post('/admin/field/verifications/' . $fv->id . '/approve', ['approved_limit' => 2000])->assertSessionHasNoErrors()->assertSessionMissing('error');
        $cust->refresh();
        $this->assertNotNull($cust->profile->nid_verified_at);
        $this->assertNotNull($cust->profile->credit_verified_at);
        $this->assertSame('1234567890', $cust->profile->nid_no);
        $this->assertSame('approved', $kyc->fresh()->status);
        $this->assertSame(0, Money::cmp($cust->creditAccount->credit_limit, 2000));
        $this->assertTrue(app(CreditService::class)->eligibility($cust)['ok']);
        $this->assertTrue(SmsLog::where('type', 'credit_approved')->where('message', 'like', '%2,000%')->exists());

        // কাস্টমারের ক্রেডিট বন্ধ করলে
        Setting::set('customer_credit_enabled', '0');
        $this->assertSame('disabled', app(CreditService::class)->eligibility($cust->fresh())['code']);
    }

    public function test_admin_approves_nid_directly_when_field_verification_is_off(): void
    {
        Setting::set('credit_requires_field_verification', '0');
        $cust = $this->buyer('01944444444', 'customer');
        $this->actingAs($cust)->post('/credit/nid', ['nid_no' => '1234567890', 'nid_front' => UploadedFile::fake()->image('f.jpg'), 'nid_back' => UploadedFile::fake()->image('b.jpg')])->assertSessionHas('success');
        $this->assertSame(0, \App\Models\FieldVerification::count());
        $kyc = KycRequest::firstOrFail();
        $this->actingAs($this->admin)->get('/admin/kyc')->assertOk()->assertSee($cust->phone);
        $this->actingAs($this->admin)->get('/admin/kyc/' . $kyc->id . '/file/front')->assertOk();
        $this->actingAs($this->admin)->post('/admin/kyc/' . $kyc->id . '/approve', [])->assertSessionHasErrors('limit');
        $this->actingAs($this->admin)->post('/admin/kyc/' . $kyc->id . '/approve', ['limit' => 2000])->assertRedirect();
        $this->assertTrue(app(CreditService::class)->eligibility($cust->fresh())['ok']);
        $this->assertTrue(SmsLog::where('type', 'kyc_approved')->where('message', 'like', '%2,000%')->exists());
    }

    public function test_shopkeeper_nid_reject_and_resubmit_opens_field_visit(): void
    {
        Setting::set('credit_requires_field_verification', '1');
        $sk = $this->buyer('01955555555', 'shop');
        $other = $this->buyer('01966666666', 'shop');
        $this->actingAs($sk)->post('/credit/apply', ['requested_limit' => 5000])->assertSessionHas('error'); // আগে NID
        $this->actingAs($sk)->post('/credit/nid', ['nid_no' => '1990123456789', 'nid_front' => UploadedFile::fake()->image('f.jpg'), 'nid_back' => UploadedFile::fake()->image('b.jpg')])->assertSessionHas('success');
        // একই NID অন্য অ্যাকাউন্টে নয়
        $this->actingAs($other)->post('/credit/nid', ['nid_no' => '1990123456789', 'nid_front' => UploadedFile::fake()->image('f.jpg'), 'nid_back' => UploadedFile::fake()->image('b.jpg')])->assertSessionHas('error');
        $this->assertSame(1, \App\Models\FieldVerification::where('shopkeeper_id', $sk->id)->whereIn('status', \App\Models\FieldVerification::OPEN)->count());

        $kyc = KycRequest::where('user_id', $sk->id)->firstOrFail();
        $this->actingAs($this->admin)->post('/admin/kyc/' . $kyc->id . '/reject', ['reason' => 'ছবি ঝাপসা'])->assertRedirect();
        $this->assertTrue(SmsLog::where('type', 'kyc_rejected')->where('message', 'like', '%ঝাপসা%')->exists());
        $this->assertSame(0, \App\Models\FieldVerification::where('shopkeeper_id', $sk->id)->whereIn('status', \App\Models\FieldVerification::OPEN)->count());
        $this->actingAs($sk)->get('/credit')->assertOk()->assertSee('ঝাপসা');

        $this->actingAs($sk)->post('/credit/nid', ['nid_no' => '1990123456789', 'nid_front' => UploadedFile::fake()->image('f2.jpg'), 'nid_back' => UploadedFile::fake()->image('b.jpg')])->assertSessionHas('success');
        $this->assertSame(1, \App\Models\FieldVerification::where('shopkeeper_id', $sk->id)->whereIn('status', \App\Models\FieldVerification::OPEN)->count());
        // ফিল্ড যাচাই বাতিল হলে NID আবেদনও বাতিল
        $fv = \App\Models\FieldVerification::where('shopkeeper_id', $sk->id)->latest('id')->first();
        $this->actingAs($this->admin)->post('/admin/field/verifications/' . $fv->id . '/reject', ['note' => 'দোকান পাওয়া যায়নি'])->assertRedirect();
        $this->assertSame('rejected', KycRequest::where('user_id', $sk->id)->latest('id')->value('status'));
        $this->assertNull($sk->fresh()->profile->nid_verified_at);
    }

    public function test_pay_from_main_credit_or_reward_balance(): void
    {
        Setting::set('reward_enabled', '1');
        $sk = $this->buyer('01988888888', 'shop', true);
        $sk->forceFill(['wallet_balance' => '5000.00', 'reward_balance' => '3000.00'])->save();
        app(CreditService::class)->setLimit($sk, 5000);
        ShopkeeperProfile::where('user_id', $sk->id)->update(['credit_verified_at' => now()]);

        // চেকআউটে তিনটা ব্যালেন্স
        $this->actingAs($sk)->post('/cart', ['product_id' => $this->rice->id, 'qty' => 1]);
        $this->actingAs($sk)->get('/checkout')->assertOk()
            ->assertSee('মেইন ব্যালেন্স')->assertSee('ক্রেডিট ব্যালেন্স')->assertSee('রিওয়ার্ড ব্যালেন্স')->assertSee('কিস্তিতে রূপান্তর');

        $svc = app(OrderService::class);
        // রিওয়ার্ড থেকে নিলে রিওয়ার্ড কমে, মেইন ব্যালেন্স একই থাকে
        $order = $svc->place($sk->fresh(), [$this->rice->id => 1], 'reward');
        $sk->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(0, Money::cmp($sk->wallet_balance, 5000));
        $this->assertSame(0, Money::cmp($sk->reward_balance, Money::sub('3000.00', $order->total)));
        $this->assertTrue(\App\Models\RewardTransaction::where('source', 'order')->where('type', 'debit')->exists());
        // বাতিল করলে রিওয়ার্ডেই ফেরত
        $this->actingAs($this->admin);
        $svc->cancel($order->fresh(), 'test');
        $this->assertSame(0, Money::cmp($sk->fresh()->reward_balance, 3000));
        $this->assertSame(0, Money::cmp($sk->fresh()->wallet_balance, 5000));

        // মেইন ব্যালেন্স থেকে নিলে মেইন ব্যালেন্স কমে
        $o2 = $svc->place($sk->fresh(), [$this->rice->id => 1], 'wallet');
        $this->assertSame(0, Money::cmp($sk->fresh()->wallet_balance, Money::sub('5000.00', $o2->total)));
        $this->assertSame(0, Money::cmp($sk->fresh()->reward_balance, 3000));

        // ক্রেডিট থেকে নিলে যত টাকার কেনাকাটা, ততটাই কিস্তি প্ল্যান
        Storage::disk('local')->put('p.png', 'x');
        $o3 = $svc->place($sk->fresh(), [$this->rice->id => 1], 'credit', ['daily_amount' => 100, 'photo_path' => 'p.png', 'signature_path' => 'p.png', 'terms_accepted' => true]);
        $this->assertSame(0, Money::cmp($o3->plan->principal, $o3->total));
        $this->assertSame(0, Money::cmp($sk->fresh()->creditAccount->credit_used, $o3->total));

        // রিওয়ার্ডে যথেষ্ট টাকা না থাকলে অর্ডার হয় না
        $sk->forceFill(['reward_balance' => '1.00'])->save();
        $this->expectException(\App\Exceptions\BusinessException::class);
        $svc->place($sk->fresh(), [$this->rice->id => 1], 'reward');
    }

    /** বড় কিট: ভেতরে আরেকটা zip, node_modules এ শত শত ছবি, ৪০০ এর বেশি ফাইল */
    private function bigKitZip(): string
    {
        $png = function (int $w) { $im = imagecreatetruecolor($w, $w); ob_start(); imagepng($im); return ob_get_clean(); };
        $inner = tempnam(sys_get_temp_dir(), 'in') . '.zip';
        $z = new \ZipArchive;
        $z->open($inner, \ZipArchive::CREATE);
        for ($i = 0; $i < 450; $i++) {
            $z->addFromString("my-app/node_modules/pkg{$i}/img.png", $png(200));
        }
        for ($i = 0; $i < 40; $i++) {
            $z->addFromString("my-app/public/products/p{$i}.png", $png(300));
        }
        $z->addFromString('my-app/public/icons/icon-192.png', $png(192));
        $z->addFromString('my-app/public/icons/icon-512.png', $png(512));
        $z->addFromString('my-app/public/manifest.json', json_encode(['name' => 'Wholesale Club App', 'short_name' => 'WClub', 'theme_color' => '#4f46e5',
            'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192'], ['src' => '/icons/icon-512.png', 'sizes' => '512x512']]]));
        $z->addFromString('my-app/big.bin', random_bytes(3 * 1024 * 1024)); // ৩ MB এর বাড়তি ফাইল
        $z->close();
        $outer = tempnam(sys_get_temp_dir(), 'out') . '.zip';
        $z = new \ZipArchive;
        $z->open($outer, \ZipArchive::CREATE);
        $z->addFile($inner, 'laravel-pwa-kit.zip');
        $z->addFromString('README.md', 'kit');
        $z->close();
        @unlink($inner);

        return $outer;
    }

    public function test_big_pwa_kit_uploads_in_chunks_and_shows_download_app(): void
    {
        Storage::fake('public');
        Setting::set('app_button_enabled', '1');
        $zip = $this->bigKitZip();
        $bytes = file_get_contents($zip);
        $this->assertGreaterThan(3 * 1024 * 1024, strlen($bytes));
        $size = 1024 * 1024;
        $total = (int) ceil(strlen($bytes) / $size);
        $id = 'abcdef0123456789abcd';
        $this->actingAs($this->admin)->get(route('admin.integrations.edit', 'app'))->assertOk()->assertSee('kitUpload')->assertSee('kit-chunk');
        for ($i = 0; $i < $total; $i++) {
            $r = $this->actingAs($this->admin)->post(route('admin.integrations.kit-chunk'), [
                'upload_id' => $id, 'index' => $i, 'total' => $total, 'name' => 'my-kit.zip',
                'chunk' => UploadedFile::fake()->createWithContent('chunk.bin', substr($bytes, $i * $size, $size)),
            ], ['Accept' => 'application/json']);
            $r->assertOk()->assertJson(['ok' => true, 'done' => $i === $total - 1]);
            if ($i === 0) {
                // একই টুকরো আবার এলে (নেট রিট্রাই) জোড়া নষ্ট হয় না
                $this->actingAs($this->admin)->post(route('admin.integrations.kit-chunk'), [
                    'upload_id' => $id, 'index' => 0, 'total' => $total, 'name' => 'my-kit.zip',
                    'chunk' => UploadedFile::fake()->createWithContent('chunk.bin', substr($bytes, 0, $size)),
                ], ['Accept' => 'application/json'])->assertOk()->assertJson(['ok' => true, 'next' => 1]);
            }
        }
        $kit = \App\Support\PwaKit::current();
        $this->assertNotNull($kit);
        $this->assertSame('WClub', $kit['short_name']);
        $this->assertContains('512x512', collect($kit['icons'])->pluck('sizes')->all());
        $this->assertFalse(Storage::disk('local')->exists('tmp/kit-' . $id . '.part'));
        // ভুল ক্রমের টুকরো / zip ছাড়া ফাইল
        $this->actingAs($this->admin)->post(route('admin.integrations.kit-chunk'), ['upload_id' => $id, 'index' => 3, 'total' => 5, 'name' => 'a.zip', 'chunk' => UploadedFile::fake()->createWithContent('c', 'x')], ['Accept' => 'application/json'])->assertStatus(422);
        $this->actingAs($this->admin)->post(route('admin.integrations.kit-chunk'), ['upload_id' => $id, 'index' => 0, 'total' => 1, 'name' => 'a.exe', 'chunk' => UploadedFile::fake()->createWithContent('c', 'x')], ['Accept' => 'application/json'])->assertStatus(422);
        // শুধু সুপার অ্যাডমিন
        $sk = $this->buyer('01955555555');
        $this->actingAs($sk)->post(route('admin.integrations.kit-chunk'), ['upload_id' => $id, 'index' => 0, 'total' => 1, 'name' => 'a.zip', 'chunk' => UploadedFile::fake()->createWithContent('c', 'x')], ['Accept' => 'application/json'])->assertForbidden();

        // "অ্যাপ নিন" পপআপে শুধু "ডাউনলোড অ্যাপ" — ল্যাপটপ/কম্পিউটার লেখা নেই
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('ডাউনলোড অ্যাপ')->assertDontSee('ল্যাপটপ / কম্পিউটার');
        $this->get(route('app.manifest'))->assertOk()->assertJsonPath('icons.0.sizes', fn ($v) => is_string($v));
        @unlink($zip);
    }

    public function test_database_problems_show_bangla_help_instead_of_crash(): void
    {
        // আপডেটের পর migrate না করলে (নতুন টেবিল নেই) → সহজ বাংলা পেজ, কী চালাতে হবে
        \Illuminate\Support\Facades\Schema::drop('kyc_requests');
        $this->actingAs($this->admin)->get('/admin/kyc')->assertStatus(503)
            ->assertSee('নতুন আপডেটের টেবিল/কলাম ডাটাবেজে বসানো হয়নি')->assertSee('setup.bat')->assertSee('php artisan migrate');
        // JSON রিকোয়েস্টে স্বাভাবিক এরর
        $this->actingAs($this->admin)->getJson('/admin/kyc')->assertStatus(500);

        $this->assertSame('down', \App\Support\DbHelp::kind(new \PDOException('SQLSTATE[HY000] [2002] No connection could be made because the target machine actively refused it')));
        $this->assertSame('nodb', \App\Support\DbHelp::kind(new \PDOException("SQLSTATE[HY000] [1049] Unknown database 'wholesale_club'")));
        $this->assertSame('auth', \App\Support\DbHelp::kind(new \PDOException("SQLSTATE[HY000] [1045] Access denied for user 'root'@'localhost'")));
        $this->assertNull(\App\Support\DbHelp::kind(new \RuntimeException('other')));

        // wc:install: চলমান ডাটাবেজে শুধু migrate + ক্যাশ পরিষ্কার, ডাটা মোছে না
        $this->artisan('wc:install')->assertSuccessful();
        $this->assertSame(1, User::where('phone', '01700000000')->count());
    }

    public function test_installment_started_sms_on_delivery(): void
    {
        $sk = $this->buyer('01977777777', 'shop', true);
        app(CreditService::class)->setLimit($sk, 10000);
        ShopkeeperProfile::where('user_id', $sk->id)->update(['credit_verified_at' => now()]);
        Storage::disk('local')->put('p.png', 'x');
        $order = app(OrderService::class)->place($sk->fresh(), [$this->rice->id => 2], 'credit', [
            'daily_amount' => 200, 'photo_path' => 'p.png', 'signature_path' => 'p.png', 'terms_accepted' => true,
        ]);
        $this->assertTrue(SmsLog::where('type', 'voucher_created')->exists());
        $this->actingAs($this->admin); // ডেলিভারি কোড ছাড়া delivered — শুধু অ্যাডমিন, কারণসহ
        $svc = app(OrderService::class);
        $svc->changeStatus($order->fresh(), 'confirmed');
        $svc->changeStatus($order->fresh(), 'processing');
        $svc->changeStatus($order->fresh(), 'shipped');
        $svc->changeStatus($order->fresh(), 'delivered', null, 'test override');
        $msg = SmsLog::where('type', 'installment_started')->value('message');
        $this->assertNotNull($msg);
        $this->assertStringContainsString(now()->addDay()->format('d/m/Y'), $msg);
        $this->assertStringContainsString('200', $msg);
    }

    public function test_mram_sms_driver(): void
    {
        Setting::set('sms_driver', 'mram');
        Setting::set('sms_api_key', 'TESTKEY');
        Setting::set('sms_sender_id', '8809601000000');
        $calls = [];
        Http::fake([
            'msg.mram.com.bd/smsapi' => function ($req) use (&$calls) {
                $calls[] = $req->data();

                return Http::response(str_contains($req['contacts'], '01700000099') ? '1007' : 'SMS SUBMITTED: ID - C4001430abc');
            },
            'msg.mram.com.bd/miscapi/*' => Http::response('Your Balance is:BDT 152.50'),
        ]);
        $sms = app(\App\Services\SmsService::class);
        $this->assertTrue($sms->send('01712345678', 'পরীক্ষা বার্তা', 'test', null, now: true));
        $this->assertSame('unicode', $calls[0]['type']);
        $this->assertSame('8801712345678', $calls[0]['contacts']);
        $this->assertSame('TESTKEY', $calls[0]['api_key']);
        $this->assertFalse($sms->send('01700000099', 'x', 'test', null, now: true));
        $this->assertStringContainsString('Balance Insufficient', (string) SmsLog::latest('id')->value('provider_response'));
        $this->assertStringContainsString('152.50', (string) \App\Services\Sms\MramDriver::balance('TESTKEY'));

        $this->actingAs($this->admin)->get('/admin/setup/sms')->assertOk()->assertSee('MRAM SMS')->assertSee('152.50'); // ব্যালেন্স দেখায়
    }

    public function test_cancelled_order_payment_offers_immediate_retry(): void
    {
        Http::fake([
            'sandbox.paystation.com.bd/initiate-payment' => Http::response(['status_code' => '200', 'status' => 'success', 'payment_url' => 'https://sandbox.paystation.com.bd/checkout/abc']),
            'sandbox.paystation.com.bd/transaction-status' => fn ($req) => Http::response(['status_code' => '200', 'data' => ['invoice_number' => $req['invoice_number'], 'trx_status' => 'processing', 'payment_amount' => '1000']]),
        ]);
        foreach (['paystation_enabled' => '1', 'paystation_sandbox' => '1', 'paystation_merchant_id' => 'M', 'paystation_password' => 'P', 'sslc_enabled' => '0'] as $k => $v) {
            Setting::set($k, $v);
        }
        $sk = $this->buyer('01988888888');
        $order = app(OrderService::class)->place($sk, [$this->rice->id => 1], 'gateway', ['online_gateway' => 'paystation']);
        $this->assertSame('awaiting_payment', $order->status);
        app(\App\Services\PaymentService::class)->initiate($sk, 'order', $order->total, null, $order, 'paystation');
        $p = Payment::latest('id')->firstOrFail();
        $this->actingAs($sk)->get('/payment/paystation/' . $p->tran_id . '?status=Canceled')->assertOk()
            ->assertSee('আবার পেমেন্ট করুন')->assertSee(route('orders.show', $order), false)->assertSee('কোনো টাকা কাটা হয়নি');
        $this->assertSame('cancelled', $p->fresh()->status);
        // সাথে সাথে আবার পেমেন্ট (অপেক্ষা ছাড়া)
        $this->actingAs($sk)->post('/orders/' . $order->id . '/pay', ['online_gateway' => 'paystation'])->assertRedirect('https://sandbox.paystation.com.bd/checkout/abc');
    }

    public function test_admin_product_form_and_pages_render(): void
    {
        $this->actingAs($this->admin)->get('/admin/products/create')->assertOk()->assertSee('name="customer_price"', false)->assertSee('শুধু সাধারণ কাস্টমার');
        $this->actingAs($this->admin)->get('/admin/products?audience=customer')->assertOk()->assertSee('খেলনা')->assertDontSee('সাবান কার্টন');
        $this->actingAs($this->admin)->get('/admin/shopkeepers?type=customer')->assertOk();
        $cust = $this->buyer('01911111119', 'customer');
        $this->actingAs($this->admin)->get('/admin/shopkeepers')->assertOk()->assertSee('সাধারণ কাস্টমার');
        $this->actingAs($cust)->get('/my-vouchers')->assertOk();
        $this->get('/')->assertOk();
    }
}
