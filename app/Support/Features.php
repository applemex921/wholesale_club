<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;

/**
 * ফিচার পারমিশন (সুপার অ্যাডমিন → "ফিচার পারমিশন" পেজ থেকে অন/অফ)।
 *
 *   Features::on('sk.wallet')        → বর্তমান ইউজারের জন্য ওয়ালেট চালু কিনা
 *   Blade:  @feature('sk.wallet') ... @endfeature
 *   রুট:    ->middleware('feature:sk.wallet')   (বন্ধ থাকলে সুন্দর 403 পেজ)
 *
 * sk.* = দোকানদারের জন্য, mg.* = শপ ম্যানেজারের জন্য। সুপার অ্যাডমিনের কিছু কখনো বন্ধ হয় না।
 * সব মান settings টেবিলের 'features' কী-তে JSON হিসেবে থাকে; নতুন কী যোগ করলে ডিফল্ট "চালু"।
 *
 * নতুন ফিচার যোগ করতে: নিচের DEFINITIONS-এ এক লাইন যোগ করো, তারপর মেনু/রুটে কী ব্যবহার করো।
 */
class Features
{
    /** [গ্রুপ => [কী => লেবেল]] — পারমিশন পেজে এই ক্রমে দেখায় */
    public const DEFINITIONS = [
        'দোকানদার: মেনু ও পেজ' => [
            'sk.catalog' => 'প্রোডাক্ট, কার্ট ও চেকআউট',
            'sk.categories' => 'ক্যাটাগরি পেজ',
            'sk.orders' => 'আমার অর্ডার',
            'sk.order_cancel' => 'অর্ডার বাতিল করা',
            'sk.installments' => 'কিস্তি ও কিস্তি পরিশোধ',
            'sk.wallet' => 'ওয়ালেট',
            'sk.wallet_topup' => 'ওয়ালেট টপআপ',
            'sk.rewards' => 'রিওয়ার্ড ব্যালেন্স ও মেইন ব্যালেন্সে ট্রান্সফার',
            'sk.credit' => 'ক্রেডিট অ্যাকাউন্ট ও লিমিটের আবেদন',
            'sk.statement' => 'স্টেটমেন্ট',
            'sk.voucher_download' => 'ভাউচার ডাউনলোড',
            'sk.my_shop' => 'আমার শপ',
            'sk.support' => 'সহায়তা (সাপোর্ট টিকেট)',
            'sk.settings' => 'সেটিংস পেজ',
        ],
        'দোকানদার: পেমেন্ট মেথড' => [
            'sk.pay_credit' => 'ক্রেডিটে (কিস্তিতে) কেনা',
            'sk.pay_wallet' => 'ওয়ালেট দিয়ে কেনা',
            'sk.pay_reward' => 'রিওয়ার্ড ব্যালেন্স দিয়ে কেনা',
            'sk.pay_gateway' => 'অনলাইন পেমেন্ট (বিকাশ API / SSLCommerz)',
            'sk.pay_manual' => 'বিকাশ/নগদ/রকেট/ব্যাংকে পাঠিয়ে TrxID দেওয়া',
            'sk.buy_now' => '"এখনই কিনুন" বাটন',
            'sk.coupons' => 'কুপন কোড ব্যবহার',
        ],
        'দোকানদার: ড্যাশবোর্ড অংশ' => [
            'sk.w_banners' => 'উপরের স্লাইডার ব্যানার',
            'sk.w_hero' => 'স্বাগতম ব্যানার + ক্রেডিট চার্ট',
            'sk.w_notices' => 'নোটিশ বোর্ড',
            'sk.w_stats' => '৪টি স্ট্যাট কার্ড',
            'sk.w_quick' => 'দ্রুত অ্যাকশন',
            'sk.w_categories' => 'ক্যাটাগরি অনুযায়ী কিনুন',
            'sk.w_credit' => 'ক্রেডিট ব্যবহার',
            'sk.w_tracking' => 'অর্ডার ট্র্যাকিং',
            'sk.w_plans' => 'কিস্তি প্ল্যান কার্ড',
            'sk.w_shop' => 'আপনার শপ কার্ড',
            'sk.w_help' => 'সহায়তা লাগবে? কার্ড',
            'sk.w_recent' => 'সাম্প্রতিক অর্ডার',
        ],
        'দোকানদার: হেডার' => [
            'sk.search' => 'সার্চ বক্স',
            'sk.notifications' => 'নোটিফিকেশন (ঘণ্টা)',
            'sk.lang_toggle' => 'ভাষা বদল (বাং/EN)',
            'sk.dark_mode' => 'ডার্ক মোড বাটন',
            'sk.get_app' => '"অ্যাপ নিন" বাটন',
        ],
        'শপ ম্যানেজার: মেনু ও পেজ' => [
            'mg.shopkeepers' => 'দোকানদার তালিকা',
            'mg.shopkeeper_verify' => 'দোকানদার ভেরিফাই/সুপারিশ',
            'mg.orders' => 'অর্ডার',
            'mg.order_status' => 'অর্ডার স্ট্যাটাস বদলানো/বাতিল',
            'mg.installments' => 'কিস্তি / ডিউ',
            'mg.plans' => 'কিস্তি প্ল্যান',
            'mg.manual_payment' => 'হাতে কিস্তি আদায় (ম্যানুয়াল পেমেন্ট)',
            'mg.payments' => 'পেমেন্ট',
            'mg.wallet' => 'ওয়ালেট লেনদেন',
            'mg.vouchers' => 'ভাউচার',
            'mg.stocks' => 'স্টক দেখা',
            'mg.stock_edit' => 'স্টক ইন / অ্যাডজাস্ট',
            'mg.products' => 'প্রোডাক্ট',
            'mg.categories' => 'ক্যাটাগরি',
            'mg.reports' => 'রিপোর্ট',
            'mg.shop_report' => 'আমার শপ রিপোর্ট (চার্ট, রসিদ, মাসিক প্রিন্ট)',
            'mg.support' => 'সাপোর্ট টিকেট',
            'mg.delivery_otp' => 'ডেলিভারি কোড পাঠানো',
            'mg.cash_handover' => 'দিনশেষে ক্যাশ জমা',
            'mg.collection_notes' => 'আদায় নোট',
            'mg.reversal_request' => 'ভুল ক্যাশ এন্ট্রি রিভার্সাল অনুরোধ',
            'mg.due_print' => 'আজকের ডিউ লিস্ট প্রিন্ট',
            'mg.product_add' => 'নিজের প্রোডাক্ট যোগ/এডিট',
            'mg.purchases' => 'ক্রয় হিসাব (কোন প্রোডাক্ট কত দিয়ে কেনা)',
            'mg.earnings' => 'আমার প্রফিট, উইথড্র ও PDF স্টেটমেন্ট',
        ],
        'শপ ম্যানেজার: ড্যাশবোর্ড ও হেডার' => [
            'mg.w_banners' => 'উপরের স্লাইডার ব্যানার',
            'mg.w_hero' => 'ড্যাশবোর্ড ব্যানার',
            'mg.w_notices' => 'নোটিশ বোর্ড',
            'mg.w_stats' => '৮টি স্ট্যাট কার্ড',
            'mg.w_order_status' => 'অর্ডার স্ট্যাটাস চার্ট',
            'mg.w_todo' => 'আজকের করণীয়',
            'mg.w_quick' => 'দ্রুত অ্যাকশন',
            'mg.w_sales' => 'পেমেন্ট ভিত্তিক বিক্রি',
            'mg.w_activity' => 'সাম্প্রতিক কার্যক্রম',
            'mg.w_recent' => 'সাম্প্রতিক অর্ডার',
            'mg.search' => 'সার্চ বক্স',
            'mg.notifications' => 'নোটিফিকেশন (ঘণ্টা)',
            'mg.lang_toggle' => 'ভাষা বদল (বাং/EN)',
            'mg.dark_mode' => 'ডার্ক মোড বাটন',
            'mg.get_app' => '"অ্যাপ নিন" বাটন',
        ],
    ];

    private static ?array $cache = null;

    /** সব কী => true/false (সেভ না থাকলে true) */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $saved = json_decode((string) Setting::get('features', '{}'), true) ?: [];
        $out = [];
        foreach (self::DEFINITIONS as $items) {
            foreach ($items as $key => $label) {
                $out[$key] = (bool) ($saved[$key] ?? true);
            }
        }

        return self::$cache = $out;
    }

    /** এই ইউজারের জন্য ফিচার চালু কিনা। sk.* শুধু দোকানদারকে, mg.* শুধু ম্যানেজারকে আটকায়। */
    public static function on(string $key, ?User $user = null): bool
    {
        $user ??= auth()->user();
        if ($user?->isAdmin()) {
            return true;
        }
        if (str_starts_with($key, 'sk.') && $user && ! $user->isShopkeeper()) {
            return true;
        }
        if (str_starts_with($key, 'mg.') && $user && ! $user->isShopManager()) {
            return true;
        }

        return self::all()[$key] ?? true;
    }

    /** পারমিশন পেজ থেকে সেভ: $enabled = যেসব কী চালু রাখা হয়েছে */
    public static function save(array $enabled): void
    {
        $map = [];
        foreach (self::DEFINITIONS as $items) {
            foreach ($items as $key => $label) {
                $map[$key] = in_array($key, $enabled, true);
            }
        }
        Setting::set('features', json_encode($map));
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
