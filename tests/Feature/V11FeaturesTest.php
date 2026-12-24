<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Notice;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\PaymentRequest;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\User;
use App\Services\CreditService;
use App\Services\OrderService;
use App\Services\StockService;
use App\Services\WalletService;
use Database\Seeders\LocationSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PDF v1.1 ও v3 এর নতুন ফিচার: Buy Now, কুপন (একবার ব্যবহার), TrxID পেমেন্ট যাচাই,
 * ডেলিভারি OTP, পেমেন্ট না হলে অটো-ক্যানসেল, ব্যানার/নোটিশ ড্যাশবোর্ডে, নতুন অ্যাডমিন পেজ।
 * চালাও: php artisan test --filter=V11FeaturesTest
 */
class V11FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;
    private Product $rice;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'bn']); // এই টেস্টগুলো বাংলা UI এর লেখা মেলায় (সাইটের ডিফল্ট ইংরেজি)
        Storage::fake('local');
        Storage::fake('public');
        $this->seed([LocationSeeder::class, SettingSeeder::class]);

        $this->admin = User::create(['name' => 'Admin', 'phone' => '01700000000', 'password' => 'admin12345', 'role' => 'super_admin', 'status' => 'active']);
        $this->shop = Shop::create(['name' => 'Shop 1', 'upazila_id' => 1, 'is_default' => true]);
        $cat = Category::create(['name' => 'Cat', 'slug' => 'cat']);
        $this->rice = Product::create(['category_id' => $cat->id, 'name' => 'চাল', 'sku' => 'R1', 'price' => 1000]);
        app(StockService::class)->stockIn($this->shop->id, $this->rice->id, 20);
    }

    private function shopkeeper(string $phone = '01911111111'): User
    {
        $user = User::create(['name' => 'SK', 'phone' => $phone, 'password' => 'secret123', 'role' => 'shopkeeper', 'status' => 'active', 'phone_verified_at' => now()]);
        ShopkeeperProfile::create(['user_id' => $user->id, 'business_name' => 'B', 'owner_name' => 'O', 'address' => 'Bazar',
            'upazila_id' => 1, 'shop_id' => $this->shop->id, 'verification_status' => 'approved']);
        app(CreditService::class)->setLimit($user, 10000);
        ShopkeeperProfile::where('user_id', $user->id)->update(['credit_verified_at' => now(), 'nid_verified_at' => now()]); // v4: ফিল্ড যাচাই সম্পন্ন

        return $user;
    }

    private function info(): array
    {
        return ['customer_name' => 'C', 'business_name' => 'B', 'address' => 'Bazar', 'contact_phone' => '01911111111'];
    }

    public function test_buy_now_with_single_use_coupon(): void
    {
        $user = $this->shopkeeper();
        app(WalletService::class)->credit($user, 5000, 'admin_adjust');
        Coupon::create(['code' => 'ONCE100', 'type' => 'fixed', 'value' => 100, 'usage_limit' => 1, 'is_active' => true]);
        $this->actingAs($user);

        $this->post('/buy-now', ['product_id' => $this->rice->id, 'qty' => 2])->assertRedirect(route('checkout.show', ['mode' => 'buy']));
        $this->get('/checkout?mode=buy')->assertOk()->assertViewHas('lines', fn ($l) => collect($l)->pluck('name')->contains('চাল'));
        $this->assertSame(0, $user->cartItems()->count()); // কার্টে যায়নি

        $this->postJson('/checkout/coupon', ['code' => 'once100', 'items' => [$this->rice->id => 3]])->assertOk()->assertJson(['ok' => true, 'discount' => 100]);
        $this->postJson('/checkout/coupon', ['code' => 'WRONG', 'items' => [$this->rice->id => 3]])->assertStatus(422);

        // চেকআউটে qty বাড়িয়ে ৩ করা হলো
        $this->post('/checkout', $this->info() + ['mode' => 'buy', 'items' => [$this->rice->id => 3], 'payment_type' => 'wallet', 'coupon_code' => 'ONCE100']);
        $order = Order::firstOrFail();
        $this->assertSame('2900.00', (string) $order->total);
        $this->assertSame('2100.00', $user->fresh()->wallet_balance);
        $this->assertSame(1, Coupon::first()->used_count);

        // দ্বিতীয়বার একই কুপন চলবে না
        $this->postJson('/checkout/coupon', ['code' => 'ONCE100', 'items' => [$this->rice->id => 1]])->assertStatus(422);
    }

    public function test_manual_trx_payment_verified_by_admin(): void
    {
        $user = $this->shopkeeper();
        $method = PaymentMethod::create(['kind' => 'mobile', 'provider' => 'bkash', 'name' => 'bKash', 'account_number' => '01700000001', 'is_active' => true]);
        $this->actingAs($user);
        $this->post('/cart', ['product_id' => $this->rice->id, 'qty' => 1]);

        $this->get('/checkout')->assertOk()->assertSee('01700000001');
        $this->post('/checkout', $this->info() + ['items' => [$this->rice->id => 1], 'payment_type' => 'manual',
            'payment_method_id' => $method->id, 'trx_id' => 'ABC123XYZ', 'sender_number' => '01911111111',
            'proof' => UploadedFile::fake()->image('slip.jpg')]);

        $order = Order::firstOrFail();
        $this->assertSame('awaiting_payment', $order->status);
        $req = PaymentRequest::firstOrFail();
        $this->assertSame('pending', $req->status);
        Storage::disk('local')->assertExists($req->proof_path);

        // একই TrxID আবার দেওয়া যাবে না
        $this->post(route('orders.proof', $order), ['payment_method_id' => $method->id, 'trx_id' => 'ABC123XYZ'])->assertSessionHas('error');

        $this->actingAs($this->admin);
        $this->get('/admin/payment-requests')->assertOk()->assertSee('ABC123XYZ');
        $this->get(route('admin.payment-requests.proof', $req))->assertOk();
        $this->post(route('admin.payment-requests.approve', $req))->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('pending', $order->status);
        $this->assertSame('approved', $req->fresh()->status);
    }

    public function test_delivery_needs_otp_from_shopkeeper(): void
    {
        $user = $this->shopkeeper();
        app(WalletService::class)->credit($user, 5000, 'admin_adjust');
        $orders = app(OrderService::class);
        $order = $orders->place($user, [$this->rice->id => 1], 'wallet', ['address' => ['name' => 'C']]);
        \App\Models\Setting::set('delivery_otp_mode', 'all');
        $orders->changeStatus($order->fresh(), 'confirmed');
        $orders->changeStatus($order->fresh(), 'processing');

        $this->actingAs($this->admin);
        $this->post(route('admin.orders.status', $order), ['status' => 'delivered'])->assertSessionHas('error');
        $this->post(route('admin.orders.delivery-otp', $order))->assertSessionHas('success');
        $this->post(route('admin.orders.status', $order), ['status' => 'delivered', 'delivery_otp' => '000000'])->assertSessionHas('error');

        $this->travel(2)->minutes();
        $code = $orders->sendDeliveryOtp($order->fresh());
        $this->post(route('admin.orders.status', $order), ['status' => 'delivered', 'delivery_otp' => $code])->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertSame('delivered', $order->fresh()->status);
    }

    public function test_unpaid_online_order_expires(): void
    {
        $user = $this->shopkeeper();
        $order = Order::create(['order_no' => 'ORD-X1', 'shopkeeper_id' => $user->id, 'shop_id' => $this->shop->id, 'subtotal' => 1000, 'total' => 1000,
            'payment_type' => 'gateway', 'payment_status' => 'unpaid', 'status' => 'awaiting_payment', 'placed_at' => now(), 'payment_expires_at' => now()->subMinute()]);

        $this->artisan('orders:expire-unpaid')->assertSuccessful();
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_dashboards_show_banners_notices_and_new_admin_pages(): void
    {
        Banner::create(['title' => 'ঈদ অফার ব্যানার', 'audience' => 'shopkeeper', 'theme' => 'sunset', 'is_active' => true]);
        Banner::create(['title' => 'ম্যানেজার ব্যানার', 'audience' => 'shop_manager', 'theme' => 'emerald', 'is_active' => true]);
        Notice::create(['title' => 'জরুরি নোটিশ', 'audience' => 'all', 'level' => 'warning', 'is_active' => true]);

        $this->actingAs($this->shopkeeper());
        $this->get('/dashboard')->assertOk()->assertSee('ঈদ অফার ব্যানার')->assertDontSee('ম্যানেজার ব্যানার')->assertSee('জরুরি নোটিশ')
            ->assertSee('কিনুন নিশ্চিন্তে');

        $this->actingAs($this->admin);
        $this->get('/admin')->assertOk()->assertSee('পুরো ব্যবসা');
        foreach (['/admin/banners', '/admin/banners/create', '/admin/coupons', '/admin/coupons/create', '/admin/payment-methods',
            '/admin/payment-methods/create', '/admin/payment-requests', '/admin/notices', '/admin/cash-handovers', '/admin/reversals',
            '/admin/login-logs', '/admin/ipn-logs', '/admin/setup/payments', '/admin/setup/sms', '/admin/setup/app',
            '/admin/setup/branding', '/admin/setup/rules', '/admin/setup/legal'] as $url) {
            $this->get($url)->assertOk();
        }

        // ব্যানার স্লাইডের সময় সেট
        $this->post(route('admin.banners.settings'), ['banner_interval' => 7, 'banner_show_welcome' => '1'])->assertSessionHas('success');
        $this->assertSame('7', (string) \App\Models\Setting::get('banner_interval'));

        // বাল্ক কুপন: প্রতিটা একবার ব্যবহারযোগ্য
        $this->post(route('admin.coupons.store'), ['bulk_count' => 5, 'prefix' => 'EID', 'type' => 'fixed', 'value' => 50, 'usage_limit' => 1, 'is_active' => '1']);
        $this->assertSame(5, Coupon::where('code', 'like', 'EID%')->count());
    }
}
