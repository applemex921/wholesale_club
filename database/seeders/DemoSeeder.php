<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Notice;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\Upazila;
use App\Models\User;
use App\Services\CreditService;
use App\Services\InstallmentService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\StockService;
use App\Services\WalletService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * v4: অ্যাডমিন (01711111111 / admin12345), ফিল্ড ম্যানেজার (01611111111) ও ২ জন ফিল্ড অফিসার
 * (01622222222, 01633333333) — পাসওয়ার্ড field12345; ফিল্ড যাচাইয়ের নমুনা, ক্যাশব্যাক অফার, চার্জ সেটিং।
 *
 * ডেমো/টেস্ট ডাটা (শুধু লোকাল/স্টেজিং এ চালাও, লাইভে না):
 *   php artisan db:seed --class=DemoSeeder
 *
 * তৈরি হয়: ২টা শপ + ২ জন ম্যানেজার, ক্যাটাগরি/প্রোডাক্ট/স্টক, ৩ জন দোকানদার
 * (২ জন approved, ১ জন pending), একটা ওয়ালেট অর্ডার, একটা ৫,০০০ টাকার ক্রেডিট অর্ডার
 * (দৈনিক ২০০ → ২৫ কিস্তি + ভাউচার PDF), এবং ৬০০ টাকা ক্যাশ কালেকশন (৩ কিস্তি paid,
 * credit_used ৫০০০ → ৪৪০০) — PDF এর উদাহরণ হুবহু।
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        auth()->login($admin); // অডিট লগে "কে" হিসেবে অ্যাডমিন থাকবে

        // ----- শপ ও ম্যানেজার -----
        $savar = Upazila::where('name', 'like', 'Savar%')->first() ?? Upazila::first();
        $dhamrai = Upazila::where('name', 'like', 'Dhamrai%')->first() ?? Upazila::skip(1)->first();

        $m1 = User::firstOrCreate(['phone' => '01811111111'], ['name' => 'Rahim Uddin', 'role' => 'shop_manager', 'password' => 'manager123', 'status' => 'active']);
        $m2 = User::firstOrCreate(['phone' => '01822222222'], ['name' => 'Karim Hossain', 'role' => 'shop_manager', 'password' => 'manager123', 'status' => 'active']);
        $shop1 = Shop::firstOrCreate(['name' => 'Savar Shop'], ['upazila_id' => $savar->id, 'manager_user_id' => $m1->id, 'phone' => '01811111111', 'address' => 'Savar Bazar', 'is_default' => true]);
        $shop2 = Shop::firstOrCreate(['name' => 'Dhamrai Shop'], ['upazila_id' => $dhamrai->id, 'manager_user_id' => $m2->id, 'phone' => '01822222222', 'address' => 'Dhamrai Bazar', 'is_default' => true]);

        // ----- ক্যাটাগরি ও প্রোডাক্ট -----
        $food = Category::firstOrCreate(['slug' => 'grocery'], ['name' => 'Grocery', 'icon' => 'shopping-bag', 'color' => 'green']);
        $care = Category::firstOrCreate(['slug' => 'personal-care'], ['name' => 'Personal Care', 'icon' => 'sparkles', 'color' => 'violet']);
        $rice = Category::firstOrCreate(['slug' => 'rice-flour'], ['name' => 'Rice & Flour', 'icon' => 'wheat', 'color' => 'amber']);
        $oil = Category::firstOrCreate(['slug' => 'oil-ghee'], ['name' => 'Oil & Ghee', 'icon' => 'droplet', 'color' => 'orange']);
        $drink = Category::firstOrCreate(['slug' => 'beverage'], ['name' => 'Beverages', 'icon' => 'cup-soda', 'color' => 'cyan']);
        $snack = Category::firstOrCreate(['slug' => 'biscuit-snacks'], ['name' => 'Biscuits & Snacks', 'icon' => 'cookie', 'color' => 'pink']);
        $products = [
            // SKU, নাম, ক্যাটাগরি, দাম, ইউনিট, ছাড় %
            ['ATTA-10', 'Atta Flour (10 kg)', $rice, 650, 'bag', 5],
            ['GHEE-1', 'Pure Ghee 1 kg', $oil, 1400, 'pcs', 0],
            ['COLA-CTN', 'Soft Drink (24 bottles)', $drink, 720, 'carton', 8],
            ['BISC-CTN', 'Biscuits (carton)', $snack, 560, 'carton', 0],
            ['RICE-50', 'Miniket Rice (50 kg sack)', $food, 2500, 'bag', 0],
            ['OIL-5L', 'Soybean Oil 5 Litre', $food, 900, 'pcs', 10],
            ['SUGAR-1', 'Sugar 1 kg', $food, 130, 'kg', 0],
            ['SOAP-BOX', 'Soap (box of 12)', $care, 480, 'box', 12],
            ['PASTE-CTN', 'Toothpaste (carton)', $care, 1500, 'carton', 0],
        ];
        $stock = app(StockService::class);
        foreach ($products as [$sku, $name, $cat, $price, $unit, $off]) {
            $p = Product::firstOrCreate(['sku' => $sku], ['name' => $name, 'category_id' => $cat->id, 'price' => $price, 'unit' => $unit, 'discount_percent' => $off,
                'description' => 'Wholesale pack. Delivered from your nearest shop.']);
            $this->productImages($p);
            if (! $p->stocks()->exists()) {
                // কেনা দাম (ক্রয় হিসাবে ওঠে): বিক্রির দামের ~৮৫%
                $buy = ['unit_cost' => round($price * 0.85), 'supplier' => 'Dhaka Wholesale Market', 'invoice_no' => 'INV-' . $sku];
                $stock->stockIn($shop1->id, $p->id, 100, 'Opening stock', $buy);
                $stock->stockIn($shop2->id, $p->id, 50, 'Opening stock', $buy);
            }
        }

        // ----- দোকানদার -----
        // ----- v6.0: সাধারণ কাস্টমারের দাম ও শুধু-কাস্টমার / শুধু-দোকানদার প্রোডাক্ট -----
        foreach (['SUGAR-1' => 145, 'OIL-5L' => 960, 'ATTA-10' => 700] as $sku => $cp) {
            Product::where('sku', $sku)->whereNull('customer_price')->update(['customer_price' => $cp]);
        }
        Product::whereIn('sku', ['COLA-CTN', 'BISC-CTN', 'PASTE-CTN'])->update(['audience' => 'shop']); // কার্টন — শুধু দোকানদার
        foreach ([['FAMILY-PACK', 'Family Grocery Pack', $food, 1850], ['SOAP-3', 'Bath Soap (3 pcs)', $care, 150]] as [$sku, $name, $cat, $price]) {
            $p = Product::firstOrCreate(['sku' => $sku], ['name' => $name, 'category_id' => $cat->id, 'price' => $price, 'unit' => 'pcs', 'audience' => 'customer',
                'description' => 'For general customers. Delivered from your nearest shop.']);
            $this->productImages($p);
            if (! $p->stocks()->exists()) {
                $stock->stockIn($shop1->id, $p->id, 60, 'Opening stock', ['unit_cost' => round($price * 0.85), 'supplier' => 'Dhaka Wholesale Market', 'invoice_no' => 'INV-' . $sku]);
            }
        }

        $sk1 = $this->shopkeeper('01911111111', 'Abul Kalam', 'Kalam Store', $savar, $shop1, 'approved', '1990123456789');
        $sk2 = $this->shopkeeper('01922222222', 'Jasim Uddin', 'Jasim Traders', $dhamrai, $shop2, 'approved', '1985987654321');
        $this->shopkeeper('01933333333', 'New Shopkeeper', 'New Store', $savar, $shop1, 'pending', '1999111122223');

        // v6.0: সাধারণ কাস্টমার (OTP লগইন; পাসওয়ার্ড cust12345), NID জমা দিয়েছে — অ্যাডমিন অনুমোদনের অপেক্ষায়
        $cust = User::firstOrCreate(['phone' => '01977777777'], ['name' => 'Rahima Begum', 'role' => 'shopkeeper', 'account_type' => 'customer',
            'password' => 'cust12345', 'status' => 'active', 'phone_verified_at' => now()]);
        ShopkeeperProfile::firstOrCreate(['user_id' => $cust->id], ['business_name' => 'Rahima Begum', 'owner_name' => 'Rahima Begum', 'address' => 'House 12, Savar',
            'division_id' => $savar->district->division_id, 'district_id' => $savar->district_id, 'upazila_id' => $savar->id, 'shop_id' => $shop1->id,
            'verification_status' => 'approved', 'verified_at' => now()]);
        if (! \App\Models\KycRequest::where('user_id', $cust->id)->exists()) {
            [$nidImg] = $this->fakePhotoAndSignature();
            \App\Models\KycRequest::create(['user_id' => $cust->id, 'nid_no' => '1995777788889', 'nid_hash' => ShopkeeperProfile::nidHash('1995777788889'),
                'nid_front_path' => $nidImg, 'requested_limit' => 5000, 'status' => 'pending']);
        }

        if ($sk1->orders()->exists()) {
            return; // আগে একবার চালানো হয়েছে
        }

        // ----- v4: অ্যাডমিন, ফিল্ড ম্যানেজার, ফিল্ড অফিসার -----
        User::firstOrCreate(['phone' => '01711111111'], ['name' => 'Office Admin', 'role' => User::ROLE_ADMIN, 'password' => 'admin12345', 'status' => 'active']);
        $fm = User::firstOrCreate(['phone' => '01611111111'], ['name' => 'Field Manager Selim', 'role' => User::ROLE_FIELD_MANAGER, 'password' => 'field12345', 'status' => 'active', 'field_area' => 'Savar & Dhamrai']);
        $fo1 = User::firstOrCreate(['phone' => '01622222222'], ['name' => 'Officer Rafiq', 'role' => User::ROLE_FIELD_OFFICER, 'password' => 'field12345', 'status' => 'active', 'supervisor_id' => $fm->id, 'field_area' => 'Savar']);
        $fo2 = User::firstOrCreate(['phone' => '01633333333'], ['name' => 'Officer Nasima', 'role' => User::ROLE_FIELD_OFFICER, 'password' => 'field12345', 'status' => 'active', 'supervisor_id' => $fm->id, 'field_area' => 'Dhamrai']);

        // ----- v4: চার্জ, ডেলিভারি সময়, ক্যাশব্যাক, প্রফিট (সব অ্যাডমিন বদলাতে পারেন) -----
        foreach ([
            'cash_service_charge_type' => 'percent', 'cash_service_charge_percent' => '1',
            'delivery_charge_cash' => '50', 'delivery_charge_credit' => '80', 'delivery_free_above' => '10000',
            'delivery_days_cash' => '2', 'delivery_days_credit' => '3',
            'profit_mode' => 'percent', 'profit_rate' => '0.5', 'profit_frequency' => 'monthly', 'profit_min_balance' => '1000',
        ] as $k => $v) {
            \App\Models\Setting::set($k, $v);
        }
        \App\Models\CashbackOffer::firstOrCreate(['name' => 'Main balance cashback 2%'], ['campaign' => 'Winter offer', 'type' => 'percent', 'value' => 2, 'max_cashback' => 300,
            'min_purchase' => 1000, 'payment_scope' => 'wallet', 'all_products' => true, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonths(2), 'is_active' => true, 'created_by' => $admin->id]);
        $oilOffer = \App\Models\CashbackOffer::firstOrCreate(['name' => '৳50 back on Soybean Oil'], ['campaign' => 'Product offer', 'type' => 'fixed', 'value' => 50,
            'min_purchase' => 500, 'payment_scope' => 'cash', 'all_products' => false, 'per_user_limit' => 3, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(), 'is_active' => true, 'created_by' => $admin->id]);
        $oilOffer->products()->syncWithoutDetaching([Product::where('sku', 'OIL-5L')->value('id')]);

        // ----- v4: ফিল্ড যাচাই: অফিসার ভিজিট → অ্যাডমিন অনুমোদন → ক্রেডিট লিমিট -----
        $field = app(\App\Services\FieldVerificationService::class);
        [$shopPhoto] = $this->fakePhotoAndSignature();
        $visit = fn ($limit, $result = 'recommend') => ['lat' => 23.8583, 'lng' => 90.2667, 'gps_accuracy' => 12, 'shop_exists' => 1, 'owner_present' => 1, 'nid_matched' => 1,
            'trade_license_seen' => 1, 'business_type' => 'Grocery', 'shop_ownership' => 'rented', 'years_in_business' => 6, 'employees' => 2,
            'monthly_sales' => 250000, 'stock_value' => 180000, 'neighbor_reference' => 'Pharmacy next door', 'rating' => 4, 'result' => $result, 'recommended_limit' => $limit, 'notes' => 'Busy shop near the bazar.'];
        foreach ([[$sk1, $fo1, 10000], [$sk2, $fo2, 5000]] as [$sk, $officer, $limit]) {
            $fv = $field->request($sk, 'admin', $limit);
            $field->assign($fv, $officer, $fm, today()->toDateString());
            $field->submitVisit($fv->fresh(), $officer, $visit($limit), [$shopPhoto]);
            $field->forward($fv->fresh(), $fm, 'Checked, looks good.');
            $field->approve($fv->fresh(), $admin, $limit, 'Approved after field visit');
        }
        // একজন দোকানদার: ভিজিট হয়েছে, অ্যাডমিনের অনুমোদনের অপেক্ষায়
        $sk4 = $this->shopkeeper('01944444444', 'Monir Hossain', 'Monir Enterprise', $savar, $shop1, 'approved', '1988444455556');
        $fv4 = $field->request($sk4, 'shopkeeper', 5000);
        $field->assign($fv4, $fo1, $fm, today()->addDay()->toDateString());
        $field->submitVisit($fv4->fresh(), $fo1, $visit(5000), [$shopPhoto]);
        // pending দোকানদার: আবেদন এসেছে, অফিসার দেওয়া হয়েছে
        $sk3 = User::where('phone', '01933333333')->first();
        $fv3 = $field->request($sk3, 'manager', 2000);
        $field->assign($fv3, $fo2, $fm, today()->addDays(2)->toDateString(), 'Check the trade license.');
        // v6.0: সাধারণ কাস্টমার NID জমা দিয়েছেন → ফিল্ড অফিসার পরিদর্শনে গিয়ে আসল NID মিলিয়ে নেবেন
        if (! $field->openFor($cust)) {
            $fvc = $field->request($cust, 'kyc', 5000, 'NID যাচাই: আসল NID কার্ড দেখে জমা দেওয়া ছবি ও নম্বর মিলিয়ে নিন।');
            if ($fvc->status === 'requested') {
                $field->assign($fvc, $fo1, $fm, today()->addDay()->toDateString());
            }
        }

        $credit = app(CreditService::class);

        // ওয়ালেটে ৫,০০০ জমা → ওয়ালেট দিয়ে অর্ডার
        app(WalletService::class)->credit($sk1, 5000, 'admin_adjust', null, 'Demo top-up');
        $orders = app(OrderService::class);
        $walletOrder = $orders->place($sk1, [Product::where('sku', 'OIL-5L')->value('id') => 2, Product::where('sku', 'SUGAR-1')->value('id') => 10], 'wallet');
        $orders->changeStatus($walletOrder, 'confirmed');
        $orders->changeStatus($walletOrder->fresh(), 'processing');
        $orders->changeStatus($walletOrder->fresh(), 'shipped', null, null, ['courier_name' => 'Shop van', 'tracking_no' => 'SV-1001']);

        // ক্রেডিট অর্ডার: ৫,০০০ টাকা (চাল ২ বস্তা), দৈনিক ২০০
        [$photo, $sign] = $this->fakePhotoAndSignature();
        $creditOrder = $orders->place($sk1, [Product::where('sku', 'RICE-50')->value('id') => 2], 'credit', [
            'daily_amount' => 200, 'photo_path' => $photo, 'signature_path' => $sign, 'terms_accepted' => true,
        ]);
        $orders->changeStatus($creditOrder, 'confirmed');
        $orders->changeStatus($creditOrder->fresh(), 'processing');
        $code = $orders->sendDeliveryOtp($creditOrder->fresh());
        $orders->changeStatus($creditOrder->fresh(), 'delivered', $code);

        // ৬০০ টাকা ক্যাশ কালেকশন → ৩ কিস্তি paid, credit_used ৪,৪০০
        app(PaymentService::class)->recordManual($creditOrder->fresh()->plan, 600, 'R-0001', 'Demo cash');

        // দ্বিতীয় দোকানদারের একটা pending ক্রেডিট অর্ডার (শপ ম্যানেজার কনফার্ম করবে)
        [$photo2, $sign2] = $this->fakePhotoAndSignature();
        $orders->place($sk2, [Product::where('sku', 'SOAP-BOX')->value('id') => 5], 'credit', [
            'daily_amount' => 100, 'photo_path' => $photo2, 'signature_path' => $sign2, 'terms_accepted' => true,
        ]);

        // ডেমো সাপোর্ট টিকেট: একটায় ম্যানেজার উত্তর দিয়েছে, একটা নতুন
        $support = app(\App\Services\SupportService::class);
        $t1 = $support->open($sk1, ['subject' => 'When will the rice sacks arrive?', 'category' => 'order', 'body' => 'Hello, I ordered rice yesterday. Please let me know when it will be delivered.']);
        $support->reply($t1, $m1, 'Hello! It will be delivered by this afternoon.');
        $support->open($sk2, ['subject' => 'Can the installment amount be reduced?', 'category' => 'installment', 'priority' => 'urgent', 'body' => 'Is it possible to pay 50 Taka daily instead of 100?']);

        $this->marketing($admin);
        $this->v41($m1, $shop1, $sk1, $admin);
        $this->v50($admin, $shop1, $shop2, $savar, $dhamrai, $sk1);

        auth()->logout();
    }

    /**
     * v5.0 ডেমো: জোনাল ম্যানেজার (ঢাকা) 01511111111, ডেলিভারি ম্যান 01522222222 (staff12345),
     * সাপ্লায়ার 01533333333 (supply12345) + অ্যাকাউন্ট, সাপ্লাই অর্ডার → ডেলিভারি → দৈনিক হিসাব (পেন্ডিং),
     * জেলাভিত্তিক প্রোডাক্ট/ব্যানার/কুপন, হোম পেজ ব্যানার, থানাভিত্তিক ফিল্ড অফিসার, রিওয়ার্ড।
     */
    private function v50(User $admin, Shop $shop1, Shop $shop2, Upazila $savar, Upazila $dhamrai, User $sk1): void
    {
        auth()->login($admin);
        $dhaka = (int) $savar->district_id;
        $ctg = \App\Models\District::where('name', 'like', 'Chatt%')->value('id');

        // প্রতিটি থানায় একজন ফিল্ড অফিসার; স্টাফের জেলা
        User::where('phone', '01622222222')->update(['district_id' => $dhaka, 'upazila_id' => $savar->id]);
        User::where('phone', '01633333333')->update(['district_id' => $dhaka, 'upazila_id' => $dhamrai->id]);
        User::where('phone', '01611111111')->update(['district_id' => $dhaka]);

        $zonal = User::firstOrCreate(['phone' => '01511111111'], ['name' => 'Zonal Manager Dhaka', 'role' => User::ROLE_ZONAL_MANAGER, 'password' => 'staff12345', 'status' => 'active', 'phone_verified_at' => now(), 'district_id' => $dhaka]);
        $man = User::firstOrCreate(['phone' => '01522222222'], ['name' => 'Sohel Rana (Delivery)', 'role' => User::ROLE_DELIVERY_MAN, 'password' => 'staff12345', 'status' => 'active', 'phone_verified_at' => now(), 'district_id' => $dhaka, 'upazila_id' => $savar->id]);

        // সাপ্লায়ার = আমাদের নিজস্ব সাভার ডিপো
        $su = User::firstOrCreate(['phone' => '01533333333'], ['name' => 'Jamal Mia', 'role' => User::ROLE_SUPPLIER, 'password' => 'supply12345', 'status' => 'active', 'phone_verified_at' => now(), 'district_id' => $dhaka, 'upazila_id' => $savar->id]);
        $supplier = \App\Models\Supplier::firstOrCreate(['user_id' => $su->id], ['business_name' => 'Savar Wholesale Depot', 'district_id' => $dhaka, 'upazila_id' => $savar->id, 'shop_id' => $shop1->id, 'address' => 'Savar Bus Stand, Dhaka', 'status' => 'active']);
        if (! $supplier->accounts()->exists()) {
            $supplier->accounts()->create(['type' => 'bkash', 'account_name' => 'Jamal Mia', 'account_no' => '01533333333', 'is_default' => false]);
            $supplier->accounts()->create(['type' => 'bank', 'account_name' => 'Savar Wholesale Depot', 'account_no' => '2051234567001', 'bank_name' => 'Dutch-Bangla Bank PLC', 'branch' => 'Savar', 'routing_no' => '090264725', 'is_default' => true]);
        }
        foreach (['OIL-5L' => 820, 'RICE-50' => 2300, 'SOAP-BOX' => null] as $sku => $price) {
            Product::where('sku', $sku)->update(['supplier_id' => $supplier->id, 'supplier_price' => $price]);
        }

        // জেলাভিত্তিক প্রোডাক্ট: ঢাকার জন্য একটি, চট্টগ্রামের জন্য একটি (সাভারের দোকানদার চট্টগ্রামেরটা দেখবে না)
        $cat = Product::where('sku', 'SUGAR-1')->value('category_id');
        $dhakaP = Product::firstOrCreate(['sku' => 'DHK-SWEET'], ['name' => 'Dhaka Special Sweet Box 1 kg', 'category_id' => $cat, 'price' => 450, 'unit' => 'box', 'cost_price' => 380, 'created_by' => $zonal->id, 'description' => 'Only for Dhaka district.']);
        $dhakaP->syncAreas('custom', [$dhaka]);
        app(StockService::class)->stockIn($shop1->id, $dhakaP->id, 40, 'Opening stock');
        if ($ctg) {
            $ctgP = Product::firstOrCreate(['sku' => 'CTG-SHUTKI'], ['name' => 'Chattogram Dry Fish (Shutki) 500 g', 'category_id' => $cat, 'price' => 520, 'unit' => 'pack', 'description' => 'Only for Chattogram district.']);
            $ctgP->syncAreas('custom', [$ctg]);
        }

        // ব্যানার: হোম পেজে ২টা (সারা দেশ), ঢাকা জেলার ড্যাশবোর্ড ব্যানার, চট্টগ্রামের ব্যানার
        foreach ([
            ['Wholesale prices, delivered to your district', 'Buy with main balance or credit — 10, 20 or 30 day loans', 'home', 'all', 'violet', 1],
            ['Earn rewards on every taka', 'Keep money in your main balance, buy, and repay early to earn more', 'home', 'all', 'sunset', 2],
            ['Dhaka district: free delivery this week', 'For orders above ৳5,000 from Savar and Dhamrai shops', 'dashboard', 'dhaka', 'ocean', 4],
            ['Chattogram: new dry fish stock arrived', 'Only for shopkeepers in Chattogram district', 'dashboard', 'ctg', 'emerald', 5],
        ] as [$title, $sub, $place, $area, $theme, $sort]) {
            $b = Banner::firstOrCreate(['title' => $title], ['subtitle' => $sub, 'placement' => $place, 'audience' => $place === 'home' ? 'all' : 'shopkeeper', 'theme' => $theme, 'sort' => $sort, 'is_active' => true,
                'link_url' => $place === 'home' ? '/register' : '/products', 'button_text' => $place === 'home' ? 'Join now' : 'Shop now']);
            if ($area === 'dhaka') {
                $b->syncAreas('custom', [$dhaka]);
            } elseif ($area === 'ctg' && $ctg) {
                $b->syncAreas('custom', [$ctg]);
            }
        }
        // v5.1: প্রতিটি প্যানেলের নিজের ব্যানার (সুপার অ্যাডমিন → ব্যানার → "কাকে দেখাবে")
        foreach ([
            ['admin', 'This month: 500 new shopkeepers', 'Admin panel banner — only admins and the super admin see this', 'navy'],
            ['field', 'Finish today\'s shop visits on time', 'Field team banner — photo + GPS with every report', 'emerald'],
            ['zonal_manager', 'Grow your district\'s sales', 'Zonal manager banner — check every thana\'s shops', 'sunset'],
            ['delivery_man', 'Match the delivery code at every shop', 'Delivery man banner — collect from the supplier, deliver the same day', 'ocean'],
            ['supplier', 'Supply on time, get paid faster', 'Supplier panel banner — accept new orders quickly', 'rose'],
        ] as $n => [$aud, $title, $sub, $theme]) {
            Banner::firstOrCreate(['title' => $title], ['subtitle' => $sub, 'placement' => 'dashboard', 'audience' => $aud, 'theme' => $theme, 'sort' => 10 + $n, 'is_active' => true]);
        }
        $coupon = Coupon::firstOrCreate(['code' => 'DHAKA50'], ['description' => '৳50 off — Dhaka district only', 'type' => 'fixed', 'value' => 50, 'min_order' => 500, 'usage_limit' => 1, 'is_active' => true, 'created_by' => $admin->id]);
        $coupon->syncAreas('custom', [$dhaka]);

        // সাপ্লাই অর্ডারের পুরো চক্র: দোকানদার ২ এর ওয়ালেট অর্ডার → সাপ্লায়ার গ্রহণ/রেডি → ডেলিভারি ম্যান → ডেলিভারড → দৈনিক হিসাব
        $sk2 = User::where('phone', '01922222222')->first();
        $orders = app(OrderService::class);
        $supply = app(\App\Services\SupplyService::class);
        app(WalletService::class)->credit($sk2, 6000, 'admin_adjust', null, 'Demo top-up');
        $o = $orders->place($sk2->fresh(), [Product::where('sku', 'OIL-5L')->value('id') => 2], 'wallet');
        $orders->changeStatus($o, 'confirmed');
        foreach ($o->supplyOrders()->get() as $so) {
            $supply->accept($so);
            $supply->ready($so->fresh());
        }
        $o->update(['delivery_man_id' => $man->id, 'assigned_at' => now()]);
        $orders->changeStatus($o->fresh(), 'processing');
        $orders->changeStatus($o->fresh(), 'shipped', null, null, ['courier_name' => $man->name]);
        $o->update(['picked_up_at' => now()]);
        $code = $orders->sendDeliveryOtp($o->fresh());
        $orders->changeStatus($o->fresh(), 'delivered', $code);
        $supply->settle(now()->addMinute());

        // দ্বিতীয় সাপ্লাই অর্ডার: নতুন (সাপ্লায়ারের ড্যাশবোর্ডে "নতুন" দেখাবে), ডেলিভারি ম্যান দেওয়া
        $o2 = $orders->place($sk2->fresh(), [Product::where('sku', 'RICE-50')->value('id') => 1], 'wallet');
        $o2->update(['delivery_man_id' => $man->id, 'assigned_at' => now()]);

        // সাভারের চলমান (শিপড) অর্ডারটিও ডেলিভারি ম্যানকে
        \App\Models\Order::where('shopkeeper_id', $sk1->id)->where('status', 'shipped')->update(['delivery_man_id' => $man->id, 'assigned_at' => now()]);

        // রিওয়ার্ড (ডেমো): টাকা রাখার ও কেনাকাটার রিওয়ার্ড
        $rewards = app(\App\Services\RewardService::class);
        $rewards->credit($sk1, 42.50, 'hold', null, 'Demo: main balance kept 24h+');
        $rewards->credit($sk1, 75, 'purchase', null, 'Demo: purchase reward');

        auth()->logout();
    }

    /** ডেমো ব্যানার, কুপন, পেমেন্ট অ্যাকাউন্ট ও নোটিশ (PDF v1.1 / v3 ফিচার দেখানোর জন্য) */
    private function marketing(User $admin): void
    {
        foreach ([
            ['Eid offer: up to 12% off', 'Use coupon WELCOME100 for ৳100 off your first order', '/products', 'Shop now', 'all', 'sunset', 1],
            ['Buy on installments, grow your shop', 'Easy 30-day installments with no hidden charges', '/products', 'View products', 'shopkeeper', 'ocean', 2],
            ["Today's target: 100% collection", 'Contact overdue shopkeepers today', '/admin/installments', 'Due list', 'shop_manager', 'emerald', 3],
        ] as [$title, $sub, $url, $btn, $aud, $theme, $sort]) {
            Banner::firstOrCreate(['title' => $title], ['subtitle' => $sub, 'link_url' => $url, 'button_text' => $btn, 'audience' => $aud, 'theme' => $theme, 'sort' => $sort, 'is_active' => true]);
        }

        Coupon::firstOrCreate(['code' => 'WELCOME100'], ['description' => '৳100 off your first order', 'type' => 'fixed', 'value' => 100, 'min_order' => 1000, 'usage_limit' => 1, 'is_active' => true, 'created_by' => $admin->id]);
        Coupon::firstOrCreate(['code' => 'EID5'], ['description' => '5% off (up to ৳500)', 'type' => 'percent', 'value' => 5, 'min_order' => 2000, 'max_discount' => 500, 'usage_limit' => 1, 'is_active' => true, 'created_by' => $admin->id]);

        foreach ([
            ['mobile', 'bkash', 'bKash (Personal)', '01700000001', 'personal', null, 'Use Send Money, then enter the TrxID.', 1],
            ['mobile', 'nagad', 'Nagad (Personal)', '01700000002', 'personal', null, 'Use Send Money, then enter the TrxID.', 2],
            ['mobile', 'rocket', 'Rocket (Personal)', '017000000033', 'personal', null, 'Use Send Money, then enter the TrxID.', 3],
            ['bank', 'bank', 'Dutch-Bangla Bank', '1234567890123', 'current', 'Dutch-Bangla Bank PLC', 'Deposit or transfer, then upload a photo or PDF of the slip.', 4],
        ] as [$kind, $provider, $name, $number, $type, $bank, $ins, $sort]) {
            PaymentMethod::firstOrCreate(['name' => $name], ['kind' => $kind, 'provider' => $provider, 'account_name' => 'Wholesale Club', 'account_number' => $number,
                'account_type' => $type, 'bank_name' => $bank, 'branch' => $bank ? 'Savar Branch' : null, 'instructions' => $ins, 'require_proof' => $kind === 'bank', 'sort' => $sort, 'is_active' => true]);
        }

        Notice::firstOrCreate(['title' => 'New: pay by bKash/Nagad/Rocket and submit the TrxID'], ['body' => 'Checkout, wallet top-up and installments now accept direct transfers with a TrxID.', 'audience' => 'all', 'level' => 'info', 'is_active' => true]);
    }

    /** database/seeders/demo-products/{SKU}-1..3.webp → প্রোডাক্টের একাধিক ছবি (ক্যাটালগে হোভার/সোয়াইপে স্লাইড দেখাতে) */
    private function productImages(Product $p): void
    {
        if ($p->images()->exists()) {
            return;
        }
        foreach (glob(__DIR__ . '/demo-products/' . $p->sku . '-*.webp') ?: [] as $i => $file) {
            $path = 'products/demo-' . strtolower($p->sku) . '-' . ($i + 1) . '.webp';
            Storage::disk('public')->put($path, file_get_contents($file));
            $p->images()->create(['path' => $path, 'sort' => $i]);
            if ($i === 0) {
                $p->update(['image' => $path]);
            }
        }
    }

    private function shopkeeper(string $phone, string $name, string $business, Upazila $upazila, Shop $shop, string $status, string $nid): User
    {
        $user = User::firstOrCreate(['phone' => $phone], [
            'name' => $name, 'role' => 'shopkeeper', 'password' => 'shop12345',
            'status' => $status === 'approved' ? 'active' : 'pending', 'phone_verified_at' => now(),
        ]);
        ShopkeeperProfile::firstOrCreate(['user_id' => $user->id], [
            'business_name' => $business, 'owner_name' => $name, 'nid_no' => $nid, 'address' => 'Bazar Road',
            'division_id' => $upazila->district->division_id, 'district_id' => $upazila->district_id, 'upazila_id' => $upazila->id,
            'shop_id' => $shop->id, 'verification_status' => $status, 'nid_hash' => ShopkeeperProfile::nidHash($nid),
            'verified_at' => $status === 'approved' ? now() : null,
            'nid_verified_at' => $status === 'approved' ? now() : null, // v6.0: অনুমোদিত ডেমো দোকানদারের NID যাচাই হয়ে আছে
        ]);
        if ($status === 'approved') {
            app(CreditService::class)->account($user);
        }

        return $user->fresh();
    }

    /** ডেমোর জন্য GD দিয়ে একটা নকল ছবি ও সিগনেচার PNG বানায় (storage/app/private এ) */
    private function fakePhotoAndSignature(): array
    {
        $img = imagecreatetruecolor(300, 340);
        imagefill($img, 0, 0, imagecolorallocate($img, 209, 250, 229));
        imagefilledellipse($img, 150, 120, 140, 160, imagecolorallocate($img, 120, 113, 108));
        imagefilledellipse($img, 150, 330, 260, 220, imagecolorallocate($img, 6, 95, 70));
        ob_start(); imagepng($img); $photo = ob_get_clean();

        $sig = imagecreatetruecolor(400, 120);
        imagesavealpha($sig, true);
        imagefill($sig, 0, 0, imagecolorallocatealpha($sig, 255, 255, 255, 127));
        $ink = imagecolorallocate($sig, 17, 24, 39);
        imagesetthickness($sig, 3);
        $prev = [20, 80];
        for ($x = 20; $x <= 380; $x += 12) {
            $y = (int) (60 + 30 * sin($x / 25) * cos($x / 70));
            imageline($sig, $prev[0], $prev[1], $x, $y, $ink);
            $prev = [$x, $y];
        }
        ob_start(); imagepng($sig); $signature = ob_get_clean();

        $id = uniqid();
        Storage::disk('local')->put("orders/photos/{$id}.png", $photo);
        Storage::disk('local')->put("orders/signatures/{$id}.png", $signature);

        return ["orders/photos/{$id}.png", "orders/signatures/{$id}.png"];
    }

    /**
     * v4.1 ডেমো: শপ ম্যানেজারের নিজের যোগ করা প্রোডাক্ট + ক্রয়, গত মাসের প্রফিট, উইথড্র,
     * এবং টপ সেলার দোকানদারের আলাদা ওয়ালেট প্রফিট রেট।
     */
    private function v41(User $m1, Shop $shop1, User $sk1, User $admin): void
    {
        auth()->login($m1);
        $dal = Product::firstOrCreate(['sku' => 'DAL-1'], ['name' => 'Red Lentil (Masur Dal) 1 kg', 'category_id' => Product::where('sku', 'SUGAR-1')->value('category_id'),
            'price' => 125, 'unit' => 'kg', 'cost_price' => 98, 'created_by' => $m1->id, 'shop_id' => $shop1->id, 'description' => 'Added by the Savar shop manager.']);
        app(StockService::class)->stockIn($shop1->id, $dal->id, 80, 'New product: first stock', ['unit_cost' => 98, 'supplier' => 'Savar Pulse Traders', 'invoice_no' => 'SPT-221']);
        app(StockService::class)->stockIn($shop1->id, Product::where('sku', 'SUGAR-1')->value('id'), 40, 'Restock', ['unit_cost' => 112, 'supplier' => 'Savar Pulse Traders', 'invoice_no' => 'SPT-222']);

        // গত মাসের প্রফিট (ডেমো): ১,৮৫,০০০ টাকা বিক্রি → ১.৫% ধাপ
        [$key, $start, $end] = \App\Services\ManagerCommissionService::monthRange();
        \App\Models\ManagerCommission::firstOrCreate(['user_id' => $m1->id, 'period_key' => $key], ['shop_id' => $shop1->id, 'period_start' => $start->toDateString(), 'period_end' => $end->toDateString(),
            'orders_count' => 42, 'sales_amount' => 185000, 'rate' => 1.5, 'bonus' => 0, 'amount' => 2775]);
        $svc = app(\App\Services\ManagerCommissionService::class);
        $paid = $svc->requestWithdraw($m1, ['amount' => 1500, 'method' => 'bkash', 'account_no' => '01811111111']);
        $svc->markPaid($paid, $admin, 'BK7Q2X91LM', 'Sent from company bKash');
        $svc->requestWithdraw($m1, ['amount' => 600, 'method' => 'nagad', 'account_no' => '01811111111', 'note' => 'Please send by evening']);
        auth()->logout();

        // টপ সেলার দোকানদার: সাধারণ ০.৫% এর বদলে ০.৭৫%
        $sk1->profile?->forceFill(['profit_rate' => 0.75])->save();
    }
}
