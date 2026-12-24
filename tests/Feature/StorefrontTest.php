<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\SmsLog;
use App\Models\Upazila;
use App\Models\User;
use App\Services\CreditService;
use App\Services\StockService;
use App\Services\WalletService;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * দোকানদারের স্টোরফ্রন্ট (PDF Section 11 টেস্ট কেস ১–৭)।
 * চালাও: php artisan test --filter=StorefrontTest
 */
class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private Shop $shop1;
    private Shop $shop2;
    private Product $rice;
    private Product $oil;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'bn']); // এই টেস্টগুলো বাংলা UI এর লেখা মেলায় (সাইটের ডিফল্ট ইংরেজি)
        Storage::fake('local');
        $this->seed([LocationSeeder::class, SettingSeeder::class]);

        $this->shop1 = Shop::create(['name' => 'Shop 1', 'upazila_id' => 1, 'is_default' => true]);
        $this->shop2 = Shop::create(['name' => 'Shop 2', 'upazila_id' => 2, 'is_default' => true]);
        $cat = Category::create(['name' => 'Cat', 'slug' => 'cat']);
        $this->rice = Product::create(['category_id' => $cat->id, 'name' => 'চাল', 'sku' => 'R1', 'price' => 2500]);
        $this->oil = Product::create(['category_id' => $cat->id, 'name' => 'তেল', 'sku' => 'O1', 'price' => 900]);
        app(StockService::class)->stockIn($this->shop1->id, $this->rice->id, 10);
        app(StockService::class)->stockIn($this->shop2->id, $this->oil->id, 10); // তেল শুধু শপ ২ এ
    }

    private function shopkeeper(string $phone, Shop $shop, string $verification = 'approved'): User
    {
        $user = User::create(['name' => 'SK', 'phone' => $phone, 'password' => 'secret123', 'role' => 'shopkeeper',
            'status' => $verification === 'approved' ? 'active' : 'pending', 'phone_verified_at' => now()]);
        ShopkeeperProfile::create(['user_id' => $user->id, 'business_name' => 'B', 'owner_name' => 'O', 'address' => 'Bazar',
            'upazila_id' => $shop->upazila_id, 'shop_id' => $shop->id, 'verification_status' => $verification]);
        if ($verification === 'approved') {
            app(CreditService::class)->setLimit($user, 10000);
            ShopkeeperProfile::where('user_id', $user->id)->update(['credit_verified_at' => now(), 'nid_verified_at' => now()]); // v4: ফিল্ড যাচাই সম্পন্ন
        }

        return $user;
    }

    private function lastOtp(string $phone): string
    {
        preg_match('/OTP:? (\d{6})/', SmsLog::where('phone', $phone)->latest('id')->value('message'), $m);

        return $m[1];
    }

    private function checkout(array $extra): \Illuminate\Testing\TestResponse
    {
        $items = auth()->user()?->cartItems()->pluck('qty', 'product_id')->all() ?? [];

        return $this->post('/checkout', $extra + ['items' => $items, 'customer_name' => 'C', 'business_name' => 'B', 'address' => 'Bazar', 'contact_phone' => '01911111111']);
    }

    /** সিগনেচারের মতো একটা দাগ টানা PNG (খালি সিগনেচার এখন গ্রহণ হয় না) */
    private static function sign(): string
    {
        $img = imagecreatetruecolor(300, 120);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        imagesetthickness($img, 4);
        imageline($img, 20, 90, 280, 30, imagecolorallocate($img, 10, 10, 10));
        ob_start();
        imagepng($img);

        return 'data:image/png;base64,' . base64_encode(ob_get_clean());
    }

    /** Test case 1 (v6.0): সহজ রেজিস্ট্রেশন → OTP → লগইন; NID অনুমোদন ছাড়া ক্রেডিট বন্ধ */
    public function test_registration_with_otp(): void
    {
        $upazila = Upazila::find(1);
        $this->get('/locale/country/1')->assertRedirect(); // বাংলাদেশ বাছাই → ফর্ম বাংলায়
        $this->get('/register')->assertOk()->assertSee('lang="bn"', false);
        $this->post('/register', [
            'account_type' => 'shop', 'country_id' => 1, 'name' => 'নতুন', 'business_name' => 'নতুন স্টোর', 'phone' => '01712345678', 'address' => 'বাজার',
            'division_id' => $upazila->district->division_id, 'district_id' => $upazila->district_id, 'upazila_id' => 1, 'terms' => '1',
            'password' => 'mypass12', 'password_confirmation' => 'mypass12',
        ])->assertRedirect(route('otp.show'));

        // v6.1: OTP সঠিক না বসানো পর্যন্ত অ্যাকাউন্ট তৈরি হয় না (অ্যাডমিনেও যায় না)
        $this->assertDatabaseMissing('users', ['phone' => '01712345678']);
        $this->post('/verify-otp', ['code' => '000000'])->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['phone' => '01712345678']);
        $this->post('/verify-otp', ['code' => $this->lastOtp('01712345678')])->assertRedirect(route('dashboard'));

        $user = User::where('phone', '01712345678')->firstOrFail();
        $this->assertSame('shop', $user->account_type);
        $this->assertSame($this->shop1->id, $user->profile->shop_id); // এলাকার শপ নিজে থেকেই
        $this->assertSame('নতুন স্টোর', $user->profile->business_name);
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertTrue(SmsLog::where('phone', '01712345678')->where('type', 'welcome')->exists()); // স্বাগতম SMS

        $this->get('/dashboard')->assertOk()->assertSee('NID');

        // NID অনুমোদন না হওয়া পর্যন্ত ক্রেডিট অর্ডার বন্ধ
        $this->post('/cart', ['product_id' => $this->rice->id, 'qty' => 1]);
        $this->checkout(['payment_type' => 'credit', 'daily_amount' => 200, 'photo_data' => self::PNG, 'signature_data' => self::sign(), 'terms' => '1'])
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());
    }

    public function test_registration_rejects_shop_from_other_area(): void
    {
        $upazila = Upazila::find(1);
        $other = Shop::create(['name' => 'Far', 'upazila_id' => Upazila::where('district_id', '!=', $upazila->district_id)->value('id')]);
        $this->post('/register', [
            'account_type' => 'shop', 'country_id' => 1, 'name' => 'X', 'phone' => '01712345679', 'address' => 'x',
            'division_id' => $upazila->district->division_id, 'district_id' => $upazila->district_id, 'upazila_id' => 1,
            'shop_id' => $other->id, 'terms' => '1', 'password' => 'mypass12', 'password_confirmation' => 'mypass12',
        ])->assertSessionHasErrors('shop_id');
        $this->assertDatabaseMissing('users', ['phone' => '01712345679']);
    }

    public function test_login_and_password_reset(): void
    {
        $user = $this->shopkeeper('01911111111', $this->shop1);
        $this->post('/login', ['phone' => '01911111111', 'password' => 'wrong'])->assertSessionHasErrors('phone');
        $this->post('/login', ['phone' => '01911111111', 'password' => 'secret123'])->assertRedirect(route('dashboard'));
        $this->post('/logout');

        $this->post('/forgot-password', ['phone' => '01911111111'])->assertRedirect(route('password.reset'));
        $this->post('/reset-password', ['code' => $this->lastOtp('01911111111'), 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertRedirect(route('login'));
        $this->post('/login', ['phone' => '01911111111', 'password' => 'newpass123'])->assertRedirect(route('dashboard'));

        // অ্যাডমিন লগইন পেজে দোকানদার ঢুকতে পারবে না
        $this->post('/logout');
        $this->post('/admin/login', ['phone' => '01911111111', 'password' => 'newpass123'])->assertSessionHasErrors('phone');
    }

    public function test_unverified_login_goes_to_otp(): void
    {
        $user = $this->shopkeeper('01911111111', $this->shop1);
        $user->forceFill(['phone_verified_at' => null])->save();
        $this->post('/login', ['phone' => '01911111111', 'password' => 'secret123'])->assertRedirect(route('otp.show'));
        $this->assertGuest();
    }

    /** Test case 2 + 3: প্রত্যেকে শুধু নিজের শপের প্রোডাক্ট দেখে; স্টকের বেশি নেওয়া যায় না */
    public function test_catalog_and_cart_limited_to_own_shop(): void
    {
        $this->actingAs($this->shopkeeper('01911111111', $this->shop1));
        // v6.1: অন্য শপের স্টকের প্রোডাক্টও দেখায়, কিন্তু "স্টক শেষ" — কার্টে নেওয়া যায় না
        $this->get('/products')->assertOk()->assertSee('চাল')->assertSee('তেল')->assertSee('স্টক শেষ');
        $this->post('/cart', ['product_id' => $this->oil->id, 'qty' => 1])->assertSessionHas('error');
        $this->post('/cart', ['product_id' => $this->rice->id, 'qty' => 11])->assertSessionHas('error');
        $this->post('/cart', ['product_id' => $this->rice->id, 'qty' => 2])->assertSessionHas('success');
        $this->get('/cart')->assertOk()->assertSee('5,000.00');
    }

    /** v6.1: চেকআউটে পূর্ণ ঠিকানা — জেলা, উপজেলা, এলাকা, বাসা নং, নোট; অর্ডার, অ্যাডমিন ও ইনভয়েসে দেখায় */
    public function test_checkout_full_delivery_address(): void
    {
        $user = $this->shopkeeper('01911111111', $this->shop1);
        $this->actingAs($user);
        $this->post('/cart', ['product_id' => $this->rice->id, 'qty' => 1]);
        $this->get('/checkout')->assertOk()->assertSee('name="district_id"', false)->assertSee('name="house_no"', false)->assertSee('name="address_note"', false);
        app(WalletService::class)->credit($user, 3000, 'admin_adjust');
        $up = Upazila::with('district')->where('district_id', '!=', $user->profile->upazila->district_id)->first() ?? Upazila::with('district')->find(1);
        $other = Upazila::where('district_id', '!=', $up->district_id)->value('district_id');
        // ভুল জোড়া (উপজেলা অন্য জেলার) → এরর
        $this->checkout(['payment_type' => 'wallet', 'district_id' => $other, 'upazila_id' => $up->id])->assertSessionHasErrors('upazila_id');
        $this->checkout(['payment_type' => 'wallet', 'district_id' => $up->district_id, 'upazila_id' => $up->id, 'house_no' => 'বাসা ১২', 'address_note' => 'মসজিদের পাশে'])->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->assertSame('বাসা ১২, Bazar, ' . $up->name_bn . ', ' . $up->district->name_bn, $order->deliveryAddress());
        $this->assertSame('মসজিদের পাশে', $order->addressNote());
        $this->get(route('orders.show', $order))->assertOk()->assertSee('বাসা ১২')->assertSee('মসজিদের পাশে');
        $admin = User::where('role', 'super_admin')->first() ?? User::create(['name' => 'SA', 'role' => 'super_admin', 'phone' => '01700000009', 'password' => 'x12345678', 'status' => 'active']);
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('বাসা ১২')->assertSee($up->district->name_bn);
    }

    /** Test case 4: ওয়ালেটে কম ব্যালেন্সে বাধা; যথেষ্ট হলে অর্ডার হয় */
    public function test_wallet_checkout(): void
    {
        $user = $this->shopkeeper('01911111111', $this->shop1);
        $this->actingAs($user);
        $this->post('/cart', ['product_id' => $this->rice->id, 'qty' => 1]);
        $this->get('/checkout')->assertOk();

        $this->checkout(['payment_type' => 'wallet'])->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        app(WalletService::class)->credit($user, 3000, 'admin_adjust');
        $res = $this->checkout(['payment_type' => 'wallet']);
        $order = Order::firstOrFail();
        $res->assertRedirect(route('orders.show', $order));
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('500.00', $user->fresh()->wallet_balance);
        $this->assertSame(0, $user->cartItems()->count());
        $this->get(route('orders.show', $order))->assertOk();
        $this->get(route('orders.invoice', $order))->assertOk();

        // pending অর্ডার দোকানদার নিজে ক্যানসেল করলে টাকা ফেরত
        $this->post(route('orders.cancel', $order))->assertSessionHas('success');
        $this->assertSame('3000.00', $user->fresh()->wallet_balance);
    }

    /** Test case 5, 6, 7: ক্রেডিট অর্ডার, লিমিটের বেশি বাধা, ছবি/সিগনেচার ছাড়া বাধা */
    public function test_credit_checkout(): void
    {
        $user = $this->shopkeeper('01911111111', $this->shop1);
        $this->actingAs($user);
        $this->post('/cart', ['product_id' => $this->rice->id, 'qty' => 2]);

        $this->checkout(['payment_type' => 'credit', 'daily_amount' => 200, 'terms' => '1'])
            ->assertSessionHasErrors(['photo_data', 'signature_data']);

        $this->post('/cart', ['product_id' => $this->rice->id, 'qty' => 3]); // মোট ৫টা = ১২,৫০০ > লিমিট ১০,০০০
        $this->checkout(['payment_type' => 'credit', 'daily_amount' => 200, 'photo_data' => self::PNG, 'signature_data' => self::sign(), 'terms' => '1'])
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertCount(0, Storage::disk('local')->allFiles('orders')); // ব্যর্থ অর্ডারের ছবি মুছে গেছে

        $this->patch(route('cart.update', $this->rice->id), ['qty' => 2]);
        $this->checkout(['payment_type' => 'credit', 'daily_amount' => 200, 'photo_data' => self::PNG, 'signature_data' => self::sign(), 'terms' => '1'])
            ->assertSessionHas('success');

        $order = Order::with('plan', 'currentVoucher')->firstOrFail();
        $this->assertSame(25, $order->plan->total_installments);
        $this->assertSame('5000.00', $user->creditAccount->fresh()->credit_used);
        $this->assertNotNull($order->currentVoucher);
        Storage::disk('local')->assertExists($order->photo_path);

        $this->get(route('installments.index'))->assertOk();
        $this->get(route('installments.show', $order->plan))->assertOk()->assertSee('কিস্তির সূচি');
        $this->get('/pay')->assertRedirect(route('installments.show', $order->plan));
        $this->get(route('vouchers.download', $order->currentVoucher))->assertOk();
    }

    /** IDOR: অন্য দোকানদারের অর্ডার/প্ল্যান/ভাউচার দেখা যায় না */
    public function test_cannot_see_other_shopkeepers_data(): void
    {
        $owner = $this->shopkeeper('01911111111', $this->shop1);
        $this->actingAs($owner);
        $this->post('/cart', ['product_id' => $this->rice->id, 'qty' => 1]);
        $this->checkout(['payment_type' => 'credit', 'daily_amount' => 200, 'photo_data' => self::PNG, 'signature_data' => self::sign(), 'terms' => '1']);
        $order = Order::with('plan', 'currentVoucher')->firstOrFail();

        $this->actingAs($this->shopkeeper('01922222222', $this->shop2));
        $this->get(route('orders.show', $order))->assertForbidden();
        $this->post(route('orders.cancel', $order))->assertForbidden();
        $this->get(route('installments.show', $order->plan))->assertForbidden();
        $this->get(route('vouchers.download', $order->currentVoucher))->assertForbidden();
    }

    public function test_all_storefront_pages_load(): void
    {
        $this->get('/')->assertOk()->assertDontSee('চাল')->assertSee('v5.0'); // v5.0: হোম পেজে প্রোডাক্ট নেই
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->getJson('/locations/shops/1')->assertOk()->assertJsonFragment(['name' => 'Shop 1']);

        $this->actingAs($this->shopkeeper('01911111111', $this->shop1));
        foreach (['/dashboard', '/products', '/cart', '/orders', '/wallet', '/installments', '/profile'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/login')->assertRedirect(route('dashboard')); // লগইন অবস্থায় লগইন পেজ নয়
        $this->get('/admin')->assertForbidden();                    // দোকানদার অ্যাডমিনে ঢুকতে পারে না
    }
}
