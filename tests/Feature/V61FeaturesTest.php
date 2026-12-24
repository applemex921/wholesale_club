<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\ShopStock;
use App\Models\SmsLog;
use App\Models\Upazila;
use App\Models\User;
use App\Services\CreditService;
use App\Services\SmsService;
use App\Services\StockService;
use App\Support\OtpPoints;
use Database\Seeders\CountrySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * v6.1: তিন দাম, সব শপে স্টক/স্টক শেষ দেখানো, রেজিস্ট্রেশনে পাসওয়ার্ড, OTP জায়গাগুলো চালু/বন্ধ + নিজের OTP গেট,
 *       SMS বন্ধ, এগ্রিমেন্ট এডিটর, SEO (robots/sitemap/পাবলিক শপ), ভিজিটর রিপোর্ট, ফেক অর্ডার, 419, স্টাফ → হোম, অ্যাপ seen।
 * চালাও: php artisan test --filter=V61FeaturesTest
 */
class V61FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    private Shop $shop2;

    private Product $rice;

    private User $admin;

    private Category $cat;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'bn']);
        Storage::fake('local');
        Storage::fake('public');
        $this->seed([CountrySeeder::class, LocationSeeder::class, SettingSeeder::class]);
        $this->admin = User::create(['name' => 'Admin', 'phone' => '01700000000', 'password' => 'admin12345', 'role' => 'super_admin', 'status' => 'active']);
        $this->shop = Shop::create(['name' => 'Shop 1', 'upazila_id' => 1, 'is_default' => true]);
        $this->shop2 = Shop::create(['name' => 'Shop 2', 'upazila_id' => Upazila::where('district_id', '!=', Upazila::find(1)->district_id)->value('id')]);
        $this->cat = Category::create(['name' => 'Cat', 'slug' => 'cat']);
        $this->rice = Product::create(['category_id' => $this->cat->id, 'name' => 'চাল', 'sku' => 'R1', 'price' => 1000, 'shop_price' => 900, 'customer_price' => 1200, 'audience' => 'all']);
        app(StockService::class)->stockIn($this->shop->id, $this->rice->id, 20);
    }

    private function buyer(string $phone, string $type = 'shop', ?Shop $shop = null): User
    {
        $user = User::create(['name' => 'B ' . $type, 'phone' => $phone, 'password' => 'secret123', 'role' => 'shopkeeper', 'account_type' => $type, 'status' => 'active', 'phone_verified_at' => now()]);
        ShopkeeperProfile::create(['user_id' => $user->id, 'business_name' => 'B', 'owner_name' => 'O', 'address' => 'Bazar', 'upazila_id' => 1,
            'shop_id' => ($shop ?? $this->shop)->id, 'verification_status' => 'approved']);

        return $user->fresh();
    }

    private function regData(array $extra = []): array
    {
        $u = Upazila::find(1);

        return $extra + ['account_type' => 'customer', 'country_id' => 1, 'name' => 'Rahim', 'phone' => '01812345678', 'address' => 'Road 1',
            'division_id' => $u->district->division_id, 'district_id' => $u->district_id, 'upazila_id' => 1, 'terms' => '1',
            'password' => 'mypass12', 'password_confirmation' => 'mypass12'];
    }

    public function test_three_prices_and_all_shops_stock(): void
    {
        $this->assertSame(900.0, (float) $this->rice->basePrice('shop'));
        $this->assertSame(1200.0, (float) $this->rice->basePrice('customer'));

        $this->actingAs($this->admin)->post('/admin/products', [
            'category_id' => $this->cat->id, 'name' => 'ডাল', 'sku' => 'D1', 'price' => 100, 'shop_price' => 90, 'customer_price' => 120,
            'unit' => 'kg', 'status' => 'active', 'audience' => 'all', 'area_scope' => 'all', 'initial_qty' => 7, 'stock_all_shops' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $dal = Product::where('sku', 'D1')->firstOrFail();
        $this->assertSame('90.00', (string) $dal->shop_price);
        $this->assertSame('120.00', (string) $dal->customer_price);
        $this->assertSame(7, (int) ShopStock::where('product_id', $dal->id)->where('shop_id', $this->shop->id)->value('quantity'));
        $this->assertSame(7, (int) ShopStock::where('product_id', $dal->id)->where('shop_id', $this->shop2->id)->value('quantity'));

        // শুধু দোকানদারের প্রোডাক্টে কাস্টমারের দাম মুছে যায়
        $this->put("/admin/products/{$dal->id}", ['category_id' => $this->cat->id, 'name' => 'ডাল', 'sku' => 'D1', 'price' => 100, 'shop_price' => 95, 'customer_price' => 130,
            'unit' => 'kg', 'status' => 'active', 'audience' => 'shop', 'area_scope' => 'all', 'add_qty_all' => 3])->assertSessionHasNoErrors();
        $dal->refresh();
        $this->assertNull($dal->customer_price);
        $this->assertSame(10, (int) ShopStock::where('product_id', $dal->id)->where('shop_id', $this->shop2->id)->value('quantity'));
    }

    public function test_product_image_size_w_x_h(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $base = ['category_id' => $this->cat->id, 'name' => 'ছবি', 'sku' => 'IMG1', 'price' => 100, 'unit' => 'kg', 'status' => 'active', 'audience' => 'all', 'area_scope' => 'all'];
        $this->actingAs($this->admin)->get('/admin/products/create')->assertOk()->assertSee('name="img_w"', false)->assertSee('name="img_h"', false);
        $this->post('/admin/products', $base + ['img_w' => 500])->assertSessionHasErrors('img_h');
        $this->post('/admin/products', $base + ['img_w' => 400, 'img_h' => 600, 'img_fit' => 'cover',
            'images' => [\Illuminate\Http\UploadedFile::fake()->image('a.jpg', 1200, 900)]])->assertSessionHasNoErrors();
        $p = Product::where('sku', 'IMG1')->firstOrFail();
        $this->assertSame([400, 600], $p->imgSize());
        $sz = getimagesizefromstring(\Illuminate\Support\Facades\Storage::disk('public')->get($p->images()->first()->path));
        $this->assertSame([400, 600], [$sz[0], $sz[1]]);

        // মাপ বদলে আগের ছবিও নতুন মাপে
        $this->put("/admin/products/{$p->id}", $base + ['img_w' => 300, 'img_h' => 300, 'img_fit' => 'contain', 'img_resize_old' => 1])->assertSessionHasNoErrors();
        $sz = getimagesizefromstring(\Illuminate\Support\Facades\Storage::disk('public')->get($p->images()->first()->path));
        $this->assertSame([300, 300], [$sz[0], $sz[1]]);
        $this->assertStringContainsString('aspect-ratio: 300 / 300', view('components.product-gallery', ['urls' => ['x.webp'], 'size' => [300, 300], 'slot' => '', 'attributes' => new \Illuminate\View\ComponentAttributeBag()])->render());
    }

    public function test_everyone_product_shows_even_without_stock_in_own_shop(): void
    {
        $far = $this->buyer('01911111111', 'shop', $this->shop2); // এই শপে চালের স্টক নেই
        $this->actingAs($far)->get('/products')->assertOk()->assertSee('চাল')->assertSee('স্টক শেষ');
        $this->post('/cart', ['product_id' => $this->rice->id, 'qty' => 1])->assertSessionHas('error');

        $cust = $this->buyer('01922222222', 'customer');
        $this->actingAs($cust)->get('/products')->assertOk()->assertSee('চাল')->assertSee('1,200');
    }

    public function test_register_with_password_then_login_by_password_or_otp(): void
    {
        $this->get('/locale/country/1');
        $this->get('/register')->assertOk()->assertSee('name="password"', false)->assertSee('name="password_confirmation"', false);
        $this->post('/register', $this->regData(['password_confirmation' => 'other']))->assertSessionHasErrors('password');

        $this->post('/register', $this->regData())->assertRedirect(route('otp.show'));
        preg_match('/(\d{6})/', SmsLog::where('phone', '01812345678')->latest('id')->value('message'), $m);
        $this->post('/verify-otp', ['code' => $m[1]])->assertRedirect(route('dashboard'));
        $this->post('/logout');

        $this->post('/login', ['phone' => '01812345678', 'password' => 'mypass12'])->assertRedirect(route('dashboard'));
        $this->post('/logout');
        $this->post('/login', ['phone' => '01812345678'])->assertRedirect(route('otp.show')); // OTP দিয়ে
    }

    public function test_register_without_otp_when_turned_off(): void
    {
        Setting::set('otp_register', '0');
        $this->get('/locale/country/1');
        $this->post('/register', $this->regData(['phone' => '01812345679']))->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertNotNull(User::where('phone', '01812345679')->value('phone_verified_at'));

        Setting::set('otp_reset', '0');
        $this->post('/logout');
        $this->post('/forgot-password', ['phone' => '01812345679'])->assertSessionHas('error');
    }

    public function test_admin_otp_page_gates_and_sms_toggles(): void
    {
        $this->actingAs($this->admin)->get('/admin/otp-sms')->assertOk()->assertViewHas('gates', fn ($g) => collect($g)->pluck('id')->contains('checkout'));
        $this->put('/admin/otp-sms', [
            'builtin' => ['register' => '1', 'login' => '1', 'reset' => '1'], 'delivery_otp_mode' => 'credit', 'register_password' => '1',
            'gates' => [['id' => 'wallet', 'label' => 'ওয়ালেট', 'path' => 'wallet', 'minutes' => 30, 'on' => '1'],
                ['id' => '', 'label' => 'লগইন', 'path' => '/login', 'minutes' => 30, 'on' => '1'], // লগইনে গেট দেওয়া যায় না
                ['id' => '', 'label' => 'অর্ডার', 'path' => 'https://x.com/orders?x=1', 'minutes' => 15, 'on' => '1']],
            'sms' => ['welcome' => '1'],
        ])->assertSessionHasNoErrors();
        $this->assertSame('0', Setting::get('admin_2fa'));
        $this->assertNotNull(OtpPoints::gateFor('wallet'));
        $this->assertNotNull(OtpPoints::gateFor('orders/5'));
        $this->assertNull(OtpPoints::gateFor('login'));
        $this->assertNull(OtpPoints::gateFor('checkout'));
        $this->assertSame('1', Setting::get('sms_off_order_placed'));

        // গেট: ওয়ালেট খুললে আগে OTP
        $user = $this->buyer('01911111111');
        $this->actingAs($user)->get('/wallet')->assertRedirect(route('otp-gate.show', ['g' => 'wallet']));
        $this->get('/otp-check?g=wallet')->assertOk();
        preg_match('/(\d{6})/', SmsLog::where('phone', '01911111111')->latest('id')->value('message'), $m);
        $this->post('/otp-check', ['g' => 'wallet', 'code' => '000000'])->assertSessionHas('error');
        $this->post('/otp-check', ['g' => 'wallet', 'code' => $m[1]])->assertRedirect(url('/wallet'));
        $this->get('/wallet')->assertOk();

        // বন্ধ করা SMS যায় না
        app(SmsService::class)->send('01911111111', 'order placed', 'order_placed');
        $this->assertFalse(SmsLog::where('type', 'order_placed')->exists());
    }

    public function test_agreement_editor_and_preview(): void
    {
        $this->actingAs($this->admin)->get('/admin/agreement')->assertOk();
        $this->put('/admin/agreement', ['agr_mode' => 'builder', 'agr_title' => 'আমার চুক্তিপত্র', 'agr_terms' => "১. শর্ত এক\n২. শর্ত দুই", 'agr_color' => '#112233',
            'agr_checkout_text' => 'আমি চুক্তি মানি', 'agr_show_selfie' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('আমার চুক্তিপত্র', Setting::get('agr_title'));
        $res = $this->get('/admin/agreement/preview');
        $res->assertOk();
        $this->assertStringStartsWith('%PDF', $res->getContent());

        $this->put('/admin/agreement', ['agr_mode' => 'html', 'agr_html' => '<h1>{customer_name}</h1>'])->assertSessionHasNoErrors();
        $this->get('/admin/agreement/preview')->assertOk();
        $this->put('/admin/agreement', ['agr_mode' => 'builder', 'reset' => '1'])->assertSessionHasNoErrors();
        $this->assertNotSame('আমার চুক্তিপত্র', \App\Support\Agreement::get('agr_title'));

        $user = $this->buyer('01911111111');
        Setting::set('agr_checkout_text', 'চুক্তি পড়েছি ও মানছি');
        $this->actingAs($user)->post('/cart', ['product_id' => $this->rice->id, 'qty' => 1]);
        $this->get('/checkout')->assertOk()->assertSee('চুক্তি পড়েছি ও মানছি');
    }

    public function test_seo_settings_robots_sitemap_public_shop(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('sitemap.xml');
        $this->get('/sitemap.xml')->assertOk()->assertSee('<urlset', false);
        $this->get('/shop')->assertNotFound(); // ডিফল্ট বন্ধ

        $this->actingAs($this->admin)->get('/admin/seo')->assertOk();
        $this->put('/admin/seo', ['seo_title' => 'Wholesale BD', 'seo_description' => 'পাইকারি দামে', 'seo_index' => '1', 'seo_public_products' => '1', 'seo_public_prices' => '1',
            'fb_pixel_id' => '123456789012', 'fb_pixel_enabled' => '1', 'ga4_id' => 'G-ABC1234', 'seo_google_verify' => 'gverify', 'seo_redirects' => '/old => /shop'])->assertSessionHasNoErrors();
        $this->put('/admin/seo', ['fb_pixel_id' => 'bad'])->assertSessionHasErrors('fb_pixel_id');
        $this->post('/logout');

        $home = $this->get('/');
        $home->assertOk()->assertSee('<title>Wholesale BD</title>', false)->assertSee('fbq(', false)->assertSee('123456789012')->assertSee('G-ABC1234')
            ->assertSee('google-site-verification', false)->assertSee('application/ld+json', false);
        $this->get('/shop')->assertOk()->assertSee('চাল')->assertSee('1,200');
        $this->get("/shop/{$this->rice->id}")->assertRedirect();
        $this->get("/shop/{$this->rice->id}/" . \App\Http\Controllers\SeoController::slug($this->rice->name))->assertOk()->assertSee('"@type":"Product"', false);
        $this->get('/sitemap.xml')->assertSee('/shop/' . $this->rice->id, false);
        $this->get('/old')->assertRedirect('/shop')->assertStatus(301);
        // অ্যাডমিন প্যানেল কখনো index হয় না, পিক্সেলও যায় না
        $this->actingAs($this->admin)->get('/admin')->assertSee('noindex', false)->assertDontSee('fbq(', false);
    }

    public function test_visits_are_tracked_and_report_shows(): void
    {
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 13) Chrome/120 Mobile', 'Referer' => 'https://m.facebook.com/'])->get('/')->assertOk();
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->get('/');
        $this->assertSame(1, DB::table('visits')->count());
        $v = DB::table('visits')->first();
        $this->assertSame('facebook', $v->source);
        $this->assertSame('mobile', $v->device);

        $order = Order::create(['order_no' => 'WC-1', 'shopkeeper_id' => $this->buyer('01911111111')->id, 'shop_id' => $this->shop->id, 'status' => 'delivered',
            'payment_type' => 'wallet', 'subtotal' => 100, 'total' => 100]);
        $this->actingAs($this->admin)->get('/admin/analytics?range=30')->assertOk()->assertSee('ভিজিটর')->assertSee('Facebook');
        $this->get("/admin/orders/{$order->id}")->assertOk()->assertSee('ফেক হিসেবে চিহ্নিত করুন');
        $this->post("/admin/orders/{$order->id}/fake", ['reason' => 'ভুয়া নাম্বার'])->assertSessionHas('success');
        $this->assertTrue($order->fresh()->is_fake);
        $this->get('/admin/analytics?range=30')->assertOk()->assertSee('WC-1')->assertSee('ভুয়া নাম্বার');
        $this->post("/admin/orders/{$order->id}/fake")->assertSessionHas('success');
        $this->assertFalse($order->fresh()->is_fake);
        // অ্যাডমিনের ভিজিট গোনা হয় না
        $this->assertSame(1, DB::table('visits')->count());
    }

    public function test_display_settings_page(): void
    {
        $this->actingAs($this->admin)->get('/admin/product-display')->assertOk();
        $this->put('/admin/product-display', ['product_img_ratio' => 'portrait', 'product_img_fit' => 'contain', 'product_card_size' => 'large', 'product_img_max' => 1400, 'product_img_speed' => 1.5, 'product_img_autoplay' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame('portrait', Setting::get('product_img_ratio'));
        $this->actingAs($this->buyer('01911111111'))->get('/products')->assertOk()->assertSee('aspect-[4/5]', false);
    }

    public function test_419_redirects_back_and_staff_home_not_admin(): void
    {
        Route::post('/_t419', fn () => throw new TokenMismatchException())->middleware('web');
        $this->from('/admin/login')->post('/_t419', ['phone' => '017'])->assertRedirect('/admin/login')->assertSessionHas('error');

        // অ্যাডমিন লগইন থাকা অবস্থায় হোম → হোমই থাকে; /login খুললে হোমে ফেরে (অ্যাডমিনে না)
        $this->actingAs($this->admin)->get('/')->assertOk()->assertSee(route('admin.dashboard'), false);
        $this->get('/login')->assertRedirect(route('home'));
        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
        $this->get('/csrf-token')->assertOk()->assertJsonStructure(['token']);
    }

    public function test_app_seen_and_admin_activates_credit_now(): void
    {
        $user = $this->buyer('01911111111');
        $this->actingAs($user)->postJson('/app/seen')->assertOk();
        $this->assertNotNull($user->fresh()->app_seen_at);
        $this->getJson('/manifest.webmanifest')->assertOk()->assertJsonPath('related_applications.0.platform', 'webapp');

        $this->assertFalse(app(CreditService::class)->eligibility($user)['ok']);
        $this->actingAs($this->admin)->post("/admin/shopkeepers/{$user->id}/credit-limit", ['credit_limit' => 5000, 'activate_now' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue(app(CreditService::class)->eligibility($user->fresh())['ok']);
        $this->actingAs($user->fresh())->get('/dashboard')->assertOk()->assertSee('5,000');
    }

    public function test_no_account_until_registration_otp_and_number_can_retry(): void
    {
        $this->get('/locale/country/1');
        $this->post('/register', $this->regData(['phone' => '01812340001']))->assertRedirect(route('otp.show'));
        $this->assertDatabaseMissing('users', ['phone' => '01812340001']);
        $this->post('/verify-otp', ['code' => '000000'])->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['phone' => '01812340001']);

        // OTP না বসিয়ে চলে গেল, পরে আবার একই নম্বরে রেজিস্ট্রেশন → "আগেই অ্যাকাউন্ট আছে" দেখায় না
        $this->flushSession();
        $this->travel(2)->minutes();
        $this->get('/locale/country/1');
        $this->post('/register', $this->regData(['phone' => '01812340001', 'name' => 'Karim']))->assertSessionHasNoErrors()->assertRedirect(route('otp.show'));
        $this->assertDatabaseMissing('users', ['phone' => '01812340001']);
        preg_match('/(\d{6})/', SmsLog::where('phone', '01812340001')->latest('id')->value('message'), $m);
        $this->post('/verify-otp', ['code' => $m[1]])->assertRedirect(route('dashboard'));
        $this->assertSame('Karim', User::where('phone', '01812340001')->value('name'));
        $this->assertSame(1, User::where('phone', '01812340001')->count());
        $this->post('/logout');
        $this->post('/register', $this->regData(['phone' => '01812340001']))->assertSessionHasErrors('phone'); // এখন সত্যিই অ্যাকাউন্ট আছে

        // আগের ভার্সনের ফেলে রাখা অসম্পূর্ণ অ্যাকাউন্ট নম্বর আটকায় না, পরিষ্কারও হয়
        $old = User::create(['name' => 'Old', 'phone' => '01812340002', 'password' => 'x12345678', 'role' => 'shopkeeper', 'account_type' => 'shop', 'status' => 'active']);
        ShopkeeperProfile::create(['user_id' => $old->id, 'business_name' => 'B', 'owner_name' => 'O', 'address' => 'x', 'upazila_id' => 1, 'shop_id' => $this->shop->id, 'verification_status' => 'approved']);
        Setting::set('otp_register', '0');
        $this->post('/register', $this->regData(['phone' => '01812340002', 'name' => 'New']))->assertRedirect(route('dashboard'));
        $this->assertSame('New', User::where('phone', '01812340002')->value('name'));
        $this->assertNull(User::withTrashed()->find($old->id));

        $old2 = User::create(['name' => 'Old2', 'phone' => '01812340003', 'password' => 'x12345678', 'role' => 'shopkeeper', 'account_type' => 'shop', 'status' => 'active']);
        $this->travel(2)->hours();
        $this->artisan('wc:purge-unverified')->assertSuccessful();
        $this->assertNull(User::withTrashed()->find($old2->id));
    }

    public function test_super_admin_deletes_account_and_number_can_register_again(): void
    {
        // কোনো লেনদেন নেই → একদম মুছে যায়
        $a = $this->buyer('01911110001');
        $this->actingAs($this->admin)->get("/admin/shopkeepers/{$a->id}")->assertOk()->assertSee('অ্যাকাউন্ট ডিলিট করুন');
        $this->delete("/admin/shopkeepers/{$a->id}", ['confirm_phone' => '01900000000'])->assertSessionHasErrors('confirm_phone');
        $this->delete("/admin/shopkeepers/{$a->id}", ['confirm_phone' => '01911110001'])->assertRedirect(route('admin.shopkeepers.index'));
        $this->assertNull(User::withTrashed()->find($a->id));

        // অর্ডার/ওয়ালেট আছে → হিসাব থাকে, অ্যাকাউন্ট বন্ধ, নম্বর খালি
        $b = $this->buyer('01911110002');
        app(\App\Services\WalletService::class)->credit($b, 300, 'admin_adjust');
        $order = Order::create(['order_no' => 'WC-9', 'shopkeeper_id' => $b->id, 'shop_id' => $this->shop->id, 'status' => 'processing', 'payment_type' => 'wallet', 'subtotal' => 100, 'total' => 100]);
        $this->get("/admin/shopkeepers/{$b->id}")->assertOk()->assertSee('এখনো চলছে');
        $this->delete("/admin/shopkeepers/{$b->id}", ['confirm_phone' => '01911110002'])->assertSessionHas('error'); // চলমান অর্ডার
        $order->update(['status' => 'delivered']);
        $this->delete("/admin/shopkeepers/{$b->id}", ['confirm_phone' => '01911110002'])->assertSessionHas('error'); // ব্যালেন্স আছে, টিক দেয়নি
        $this->delete("/admin/shopkeepers/{$b->id}", ['confirm_phone' => '01911110002', 'forfeit' => '1'])->assertRedirect(route('admin.shopkeepers.index'));
        $closed = User::withTrashed()->find($b->id);
        $this->assertNotNull($closed->deleted_at);
        $this->assertNotSame('01911110002', $closed->phone);
        $this->get('/admin/shopkeepers')->assertOk()->assertDontSee('01911110002');
        $this->get("/admin/orders/{$order->id}")->assertOk()->assertSee('WC-9'); // পুরনো অর্ডার ঠিক আছে
        $this->get('/admin/analytics?range=30')->assertOk();

        // ক্রেডিট বকেয়া থাকলে ডিলিট হয় না
        $c = $this->buyer('01911110003');
        \App\Models\CreditAccount::create(['user_id' => $c->id, 'credit_limit' => 1000, 'credit_used' => 400, 'status' => 'active']);
        $this->delete("/admin/shopkeepers/{$c->id}", ['confirm_phone' => '01911110003'])->assertSessionHas('error');
        $this->assertNotNull(User::find($c->id));

        // শুধু সুপার অ্যাডমিন
        $plain = User::create(['name' => 'A2', 'phone' => '01711111111', 'password' => 'admin12345', 'role' => 'admin', 'status' => 'active']);
        $this->actingAs($plain)->delete("/admin/shopkeepers/{$c->id}", ['confirm_phone' => '01911110003'])->assertForbidden();

        // একই নম্বরে আবার রেজিস্ট্রেশন
        auth()->logout();
        $this->flushSession();
        $this->get('/locale/country/1');
        $this->post('/register', $this->regData(['phone' => '01911110002']))->assertSessionHasNoErrors()->assertRedirect(route('otp.show'));
        preg_match('/(\d{6})/', SmsLog::where('phone', '01911110002')->latest('id')->value('message'), $m);
        $this->post('/verify-otp', ['code' => $m[1]])->assertRedirect(route('dashboard'));
        $this->assertSame('0.00', (string) User::where('phone', '01911110002')->value('wallet_balance'));
    }

    public function test_easy_nid_submit_any_photo_and_same_nid_refused(): void
    {
        Storage::fake('local');
        $a = $this->buyer('01911110011', 'customer');
        // বড় ছবি (৫০০০px), PNG আর HEIC — সবই নেয়; লিমিট তালিকার বাইরে হলেও এরর নয়
        $heic = \Illuminate\Http\UploadedFile::fake()->create('back.heic', 900, 'image/heic');
        $this->actingAs($a)->post('/credit/nid', ['nid_no' => '১৯৯০ ১২৩৪ ৫৬৭৮৯', 'nid_front' => \Illuminate\Http\UploadedFile::fake()->image('front.png', 5000, 3000),
            'nid_back' => $heic, 'requested_limit' => 777])->assertSessionHasNoErrors()->assertSessionHas('success');
        $k = \App\Models\KycRequest::where('user_id', $a->id)->firstOrFail();
        $this->assertSame('1990123456789', $k->nid_no);
        $this->assertStringEndsWith('.jpg', $k->nid_front_path);
        $size = getimagesizefromstring(Storage::disk('local')->get($k->nid_front_path));
        $this->assertLessThanOrEqual(1600, max($size[0], $size[1])); // সার্ভারে ছোট করা
        $this->assertTrue(Storage::disk('local')->exists($k->nid_back_path)); // HEIC পড়া না গেলেও রেখে দেয়
        $this->assertNull($k->requested_limit);

        // পেছনের ছবি ছাড়া হবে না, বাংলায় বলে
        $b = $this->buyer('01911110012', 'customer');
        $this->actingAs($b)->post('/credit/nid', ['nid_no' => '1990123456780', 'nid_front' => \Illuminate\Http\UploadedFile::fake()->image('f.jpg')])->assertSessionHasErrors('nid_back');
        // একই NID অন্য অ্যাকাউন্টে দ্বিতীয়বার → এরর
        $this->post('/credit/nid', ['nid_no' => '1990123456789', 'nid_front' => \Illuminate\Http\UploadedFile::fake()->image('f.jpg'), 'nid_back' => \Illuminate\Http\UploadedFile::fake()->image('b.jpg')])
            ->assertSessionHas('error');
        $this->assertFalse(\App\Models\KycRequest::where('user_id', $b->id)->exists());
        $this->get('/credit')->assertOk()->assertSee('NID পেছনে *');
    }

    public function test_shopkeeper_and_customer_auto_active_after_otp(): void
    {
        $this->get('/locale/country/1');
        $this->post('/register', $this->regData(['account_type' => 'shop', 'business_name' => 'Dokan', 'phone' => '01812340021']))->assertRedirect(route('otp.show'));
        preg_match('/(\d{6})/', SmsLog::where('phone', '01812340021')->latest('id')->value('message'), $m);
        $this->post('/verify-otp', ['code' => $m[1]])->assertRedirect(route('dashboard'));
        $shop = User::where('phone', '01812340021')->firstOrFail();
        $this->assertSame('approved', $shop->profile->verification_status);
        $this->assertNotNull($shop->profile->verified_at);
        $this->get('/dashboard')->assertOk()->assertDontSee('এখনো যাচাই হয়নি');
        $this->actingAs($this->admin)->get('/admin/shopkeepers?status=pending')->assertOk()->assertDontSee('01812340021');

        auth()->logout();
        $this->flushSession();
        $this->get('/locale/country/1');
        $this->post('/register', $this->regData(['phone' => '01812340022']))->assertRedirect(route('otp.show'));
        preg_match('/(\d{6})/', SmsLog::where('phone', '01812340022')->latest('id')->value('message'), $m);
        $this->post('/verify-otp', ['code' => $m[1]])->assertRedirect(route('dashboard'));
        $cust = User::where('phone', '01812340022')->firstOrFail();
        $this->assertSame('approved', $cust->profile->verification_status);
        $this->get('/dashboard')->assertOk()->assertDontSee('এখনো যাচাই হয়নি');
    }

    public function test_admin_opens_deleted_or_profileless_shopkeeper(): void
    {
        $u = User::create(['name' => 'No Profile', 'role' => 'shopkeeper', 'phone' => '01812340031', 'password' => 'x12345678', 'status' => 'active']);
        $this->actingAs($this->admin)->get("/admin/shopkeepers/{$u->id}")->assertOk();
        $u->delete();
        $this->get("/admin/shopkeepers/{$u->id}")->assertOk()->assertSee('ডিলিট করা হয়েছে');
    }
}
