<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * key/value সেটিংস। ব্যবহার:
 *   Setting::get('min_daily_installment', 100)
 *   Setting::set('service_charge_percent', 5)
 * সব মান ক্যাশে থাকে, set() করলে ক্যাশ মুছে যায়।
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** সব সেটিংস ও তাদের ডিফল্ট মান (PDF Section 14 অনুযায়ী) */
    public const DEFAULTS = [
        'company_name' => 'Wholesale Club',
        'company_phone' => '',
        'company_address' => '',
        'company_representative' => 'অনুমোদিত প্রতিনিধি',
        'service_charge_type' => 'percent',     // percent / fixed
        'service_charge_percent' => '0',
        'service_charge_fixed' => '0',
        'min_daily_installment' => '100',
        'max_daily_installment' => '5000',
        'daily_installment_presets' => '100,200,300,500',
        'overdue_block_days' => '3',
        'installment_start' => 'after_delivery', // after_delivery / on_confirm
        'late_fee_enabled' => '0',
        'late_fee_amount' => '0',
        'trade_license_required' => '0',
        'allow_wallet_before_approval' => '1',
        // ---------- v1.1 / নতুন সেটিং ----------
        'company_logo' => '',                    // storage/app/public/branding/... (ফাঁকা হলে ডিফল্ট লোগো)
        'company_tagline' => 'Shop More • Save More • Live Better',
        'banner_interval' => '5',                // ব্যানার স্লাইড কত সেকেন্ড পরপর বদলাবে
        'banner_show_welcome' => '1',            // প্রথম স্লাইডে লাইভ সংখ্যাসহ স্বাগতম ব্যানার
        'app_apk_path' => '',                    // অ্যাপ (APK/ZIP) ফাইল — storage/app/private/app/
        'app_apk_name' => '',
        'app_apk_version' => '',
        'app_apk_size' => '',
        'app_playstore_url' => '',
        'app_desktop_path' => '',                // ল্যাপটপ/কম্পিউটারের অ্যাপ (.exe/.msi/.zip/.dmg) — storage/app/private/app/
        'app_desktop_name' => '',
        'app_desktop_version' => '',
        'app_desktop_size' => '',
        'app_desktop_url' => '',                 // অথবা বাইরের লিংক (Microsoft Store / Google Drive ইত্যাদি)
        'app_ua_token' => 'WholesaleClubApp',    // অ্যাপের WebView এর User-Agent এ এই লেখা থাকলে "অ্যাপ নিন" বাটন লুকাবে
        'app_button_enabled' => '1',
        'pwa_enabled' => '1',
        'sms_driver' => '',                      // ফাঁকা = .env এর SMS_DRIVER
        'sms_api_key' => '',
        'sms_sender_id' => '',
        'sms_custom_url' => '',                  // custom: যেকোনো প্রোভাইডারের API URL
        'sms_custom_method' => 'GET',
        'sms_custom_params' => 'api_key={api_key}&senderid={sender_id}&number={phone}&message={message}',
        'sms_custom_success' => '',              // উত্তরে এই লেখা থাকলে সফল ধরা হবে (ফাঁকা = HTTP 200)
        'sms_custom_body' => 'query',            // query (GET এর URL এ) / form / json
        'sms_custom_headers' => '',              // প্রতি লাইনে Header-Name: value
        'sms_custom_auth' => 'none',             // none / basic / bearer
        'sms_username' => '',                    // যেসব প্রোভাইডার username/password চায়
        'sms_password' => '',
        'sms_unicode' => '1',                    // বাংলা SMS (Unicode)
        'sms_twilio_sid' => '',                  // বিদেশি নম্বরের জন্য Twilio
        'sms_twilio_token' => '',
        'sms_twilio_from' => '',
        'sslc_enabled' => '1',
        'sslc_store_id' => '',
        'sslc_store_password' => '',
        'sslc_sandbox' => '',                    // ফাঁকা = .env
        'bkash_enabled' => '0',
        'bkash_sandbox' => '1',
        'bkash_app_key' => '',
        'bkash_app_secret' => '',
        'bkash_username' => '',
        'bkash_password' => '',
        'nagad_enabled' => '0',                  // নগদ পেমেন্ট গেটওয়ে (মার্চেন্ট API)
        'nagad_sandbox' => '1',
        'nagad_merchant_id' => '',
        'nagad_merchant_number' => '',
        'nagad_pg_public_key' => '',             // নগদ যে পাবলিক কী দেয়
        'nagad_merchant_private_key' => '',      // আপনার মার্চেন্ট প্রাইভেট কী
        'aamarpay_enabled' => '0',               // aamarPay (বিকাশ/নগদ/রকেট/উপায়/সব কার্ড)
        'aamarpay_sandbox' => '1',
        'aamarpay_store_id' => '',
        'aamarpay_signature_key' => '',
        'shurjopay_enabled' => '0',              // shurjoPay (বিকাশ/নগদ/রকেট/সব কার্ড/ব্যাংক)
        'shurjopay_sandbox' => '1',
        'shurjopay_username' => '',
        'shurjopay_password' => '',
        'shurjopay_prefix' => 'WCB',
        'paystation_enabled' => '0',             // PayStation (বিকাশ/নগদ/রকেট/উপায়/সব কার্ড/ব্যাংক)
        'paystation_sandbox' => '1',
        'paystation_merchant_id' => '',
        'paystation_password' => '',
        'eps_enabled' => '0',                    // v6.1 EPS (eps.com.bd) — বিকাশ/নগদ/রকেট/কার্ড/ব্যাংক
        'eps_sandbox' => '1',
        'eps_username' => '',
        'eps_password' => '',
        'eps_store_id' => '',
        'eps_hash_key' => '',
        'eps_transaction_type' => '10',          // EPS এর Postman কালেকশনের transactionTypeId
        'stripe_enabled' => '0',                 // Stripe — আন্তর্জাতিক কার্ড (বিদেশি কোম্পানি অ্যাকাউন্ট লাগে)
        'stripe_sandbox' => '1',                 // শুধু দেখানোর জন্য: sk_test_ কী = টেস্ট, sk_live_ = লাইভ
        'stripe_secret_key' => '',
        'stripe_publishable_key' => '',
        'stripe_webhook_secret' => '',
        'stripe_currency' => 'bdt',
        'stripe_rate' => '1',                    // currency bdt না হলে: ১ ইউনিট = কত টাকা (যেমন usd হলে 122)
        'card_payment_enabled' => '1',           // ব্যাংক কার্ড গেটওয়ে (MPGS) গুলো চেকআউটে দেখাবে
        'manual_payment_enabled' => '1',
        'online_order_expiry_minutes' => '30',
        'delivery_otp_mode' => 'credit',         // credit / all / none
        'down_payment_percent' => '0',
        'topup_min' => '100',
        'topup_max' => '50000',
        'topup_daily_max' => '100000',
        'low_stock_threshold' => '10',
        'default_after_days' => '30',
        'gateway_fee_payer' => 'company',
        'gateway_fee_percent' => '0',
        'require_guarantor' => '0',
        'admin_session_minutes' => '30',
        'shopkeeper_session_minutes' => '120',
        'admin_2fa' => '0',
        'otp_show_on_screen' => '0',              // শুধু টেস্টের জন্য: SMS প্রোভাইডার না থাকলে OTP স্ক্রিনে দেখাবে (লাইভে বন্ধ)
        // ---------- v4.0: ক্রেডিট নিয়ম, ফিল্ড যাচাই, চার্জ, ডেলিভারি, ক্যাশব্যাক, প্রফিট ----------
        'credit_requires_field_verification' => '1', // ফিল্ড অফিসারের যাচাই + অ্যাডমিন অনুমোদন ছাড়া ক্রেডিট নয়
        'credit_single_open_purchase' => '0',    // v6.1: বন্ধ — লিমিট শেষ না হওয়া পর্যন্ত যতবার খুশি ক্রেডিটে কেনা যায় (চালু করলে আগের বকেয়া শোধ না হলে নতুন ক্রেডিট কেনা বন্ধ)
        'credit_limit_options' => '2000,5000,10000,20000', // ফিল্ড অফিসার যেসব লিমিট সুপারিশ করতে পারে
        'field_manager_review' => '1',           // অফিসারের রিপোর্ট আগে ফিল্ড ম্যানেজার দেখে অ্যাডমিনকে পাঠাবে
        'field_require_gps' => '1',              // ভিজিট রিপোর্টে GPS লোকেশন বাধ্যতামূলক
        'field_require_photo' => '1',            // ভিজিট রিপোর্টে দোকানের ছবি বাধ্যতামূলক
        'cash_service_charge_type' => 'percent', // ক্যাশ/মেইন ব্যালেন্সে কেনায় প্রতিটি ভাউচারের সার্ভিস চার্জ
        'cash_service_charge_percent' => '0',
        'cash_service_charge_fixed' => '0',
        'delivery_charge_cash' => '0',           // ক্যাশ/মেইন ব্যালেন্স অর্ডারের ডেলিভারি চার্জ
        'delivery_charge_credit' => '0',         // ক্রেডিট অর্ডারের ডেলিভারি চার্জ
        'delivery_free_above' => '0',            // এত টাকার বেশি কিনলে ডেলিভারি ফ্রি (0 = কখনো না)
        'delivery_days_cash' => '2',             // ক্যাশ/মেইন ব্যালেন্সে কেনা: কত দিনের মধ্যে ডেলিভারি
        'delivery_days_credit' => '3',           // ক্রেডিটে কেনা: কত দিনের মধ্যে ডেলিভারি
        'cashback_credit_enabled' => '0',        // ক্রেডিট কেনায় ক্যাশব্যাক (পুরো কিস্তি শোধ হলে জমা হবে)
        'profit_enabled' => '0',                 // মেইন ব্যালেন্সে প্রফিট
        'profit_mode' => 'percent',              // percent = ব্যালেন্সের % / per_thousand = প্রতি ১,০০০ টাকায় কত টাকা
        'profit_rate' => '0',                    // প্রতি পিরিয়ডে % (যেমন মাসিক 1 = ১%)
        'profit_per_thousand' => '0',            // প্রতি পিরিয়ডে প্রতি ১,০০০ টাকায় কত টাকা
        'profit_frequency' => 'monthly',         // daily / weekly / monthly
        'profit_basis' => 'min',                 // min = পিরিয়ডের সর্বনিম্ন ব্যালেন্স / current = বিতরণের সময়ের ব্যালেন্স
        'profit_min_balance' => '1000',          // এর কম ব্যালেন্সে প্রফিট নেই
        'profit_max_per_user' => '0',            // একজন এক পিরিয়ডে সর্বোচ্চ কত (0 = সীমা নেই)
        'profit_only_approved' => '1',           // শুধু অনুমোদিত দোকানদার পাবে
        // ---------- v5.0 ----------
        'reward_enabled' => '1',                 // রিওয়ার্ড ব্যালেন্স চালু
        'profit_to_reward' => '1',               // মেইন ব্যালেন্সে টাকা রাখার প্রফিট রিওয়ার্ডে যাবে (0 = আগের মতো মেইন ব্যালেন্সে)
        'reward_hold_hours' => '24',             // কমপক্ষে কত ঘণ্টা টাকা রাখলে রিওয়ার্ড
        'reward_purchase_percent' => '0.5',      // কেনাকাটার উপর রিওয়ার্ড % (ডেলিভারির পরে; ক্রেডিটে সব কিস্তি শোধের পরে)
        'reward_purchase_credit' => '1',         // ক্রেডিটে কেনাতেও কেনাকাটার রিওয়ার্ড
        'cashback_to_reward' => '1',             // ক্যাশব্যাক অফারের টাকা রিওয়ার্ডে যাবে
        'reward_min_convert' => '100',           // কমপক্ষে কত টাকা হলে রিওয়ার্ড → মেইন ব্যালেন্সে নেওয়া যাবে
        'credit_grow_enabled' => '1',            // লেনদেনের উপর ক্রেডিট ব্যালেন্স বাড়বে
        'credit_grow_percent' => '5',            // সময়মতো শোধ করা ক্রেডিট / মেইন ব্যালেন্সে কেনাকাটার কত % লিমিটে যোগ হবে
        'credit_grow_cap' => '100000',           // ক্রেডিট লিমিট সর্বোচ্চ কত পর্যন্ত অটো বাড়বে
        'min_order_amount' => '0',               // সর্বনিম্ন অর্ডার (মেইন ব্যালেন্স/অনলাইন), 0 = নেই
        'min_order_credit' => '0',
        // ---- v6.0 সাধারণ কাস্টমার (খালি রাখলে দোকানদারের সেটিংই) ----
        'customer_enabled' => '1',               // রেজিস্ট্রেশনে "সাধারণ কাস্টমার" অপশন
        'customer_credit_enabled' => '1',        // সাধারণ কাস্টমার ক্রেডিট/কিস্তিতে কিনতে পারবে
        'loan_tenors_customer' => '[{"days":10,"percent":3,"reward":0.5},{"days":20,"percent":5,"reward":0.75},{"days":30,"percent":8,"reward":1}]',
        'credit_limit_options_customer' => '1000,2000,5000,10000',
        'min_order_amount_customer' => '',
        'min_order_credit_customer' => '',
        'credit_requires_nid' => '1',            // ক্রেডিট/কিস্তির আগে NID জমা + অ্যাডমিন অনুমোদন
        'otp_login' => '1',                      // দোকানদার/কাস্টমার লগইন: মোবাইল + OTP (পাসওয়ার্ড লাগে না)
        'welcome_sms' => '1',                    // নতুন অ্যাকাউন্টে স্বাগতম SMS               // সর্বনিম্ন ক্রেডিট অর্ডার, 0 = নেই
        'loan_tenor_enabled' => '1',             // ১০/২০/৩০ দিনের লোন (বন্ধ করলে আগের দৈনিক কিস্তি)
        'loan_tenors' => '[{"days":10,"percent":2,"reward":0.5},{"days":20,"percent":4,"reward":0.75},{"days":30,"percent":6,"reward":1}]',
        'loan_early_days' => '1',                // নির্ধারিত শেষ দিনের অন্তত কত দিন আগে পুরো শোধ করলে রিওয়ার্ড
        'supplier_settle_enabled' => '1',        // প্রতিদিন সাপ্লায়ারের পেন্ডিং ট্রান্সফার তৈরি
        'supplier_min_withdraw' => '500',        // সাপ্লায়ার নিজে উইথড্র চাইলে সর্বনিম্ন
        'district_products_only' => '1',         // কাস্টমার শুধু নিজের জেলার (+ সারা বাংলাদেশের) প্রোডাক্ট দেখবে
        'home_getapp_title' => 'আমাদের অ্যাপ ডাউনলোড করুন',
        'home_getapp_text' => 'অর্ডার, কিস্তি, রিওয়ার্ড আর অফার — সবকিছু এক অ্যাপে। মোবাইল বা কম্পিউটারে এখনই ইনস্টল করুন।',
        // ---- v6.1 ----
        'otp_register' => '1',                   // রেজিস্ট্রেশনে মোবাইল OTP যাচাই (বন্ধ = সাথে সাথে লগইন)
        'otp_reset' => '1',                      // পাসওয়ার্ড ভুলে গেলে OTP দিয়ে নতুন পাসওয়ার্ড
        'register_password' => '1',              // রেজিস্ট্রেশনে পাসওয়ার্ড বাছাই (পরে পাসওয়ার্ড বা OTP — দুইভাবেই লগইন)
        'otp_gates' => '',                       // JSON: কোন পেজে ঢোকার আগে OTP লাগবে (অ্যাডমিন → OTP ও SMS)
        'product_img_ratio' => 'square',         // প্রোডাক্টের ছবির আকার: square / portrait / landscape / wide
        'product_img_fit' => 'cover',            // cover (পুরো ঘর ভরে) / contain (পুরো ছবি দেখাবে)
        'product_card_size' => 'medium',         // small / medium / large — এক লাইনে কয়টা প্রোডাক্ট
        'product_img_max' => '1000',             // আপলোডের সময় ছবি সর্বোচ্চ কত px (৬০০–২০০০)
        'product_img_autoplay' => '1',           // মাউস/আঙুল রাখলে ছবি অটো স্লাইড
        'product_img_speed' => '1.2',            // কত সেকেন্ড পরপর পরের ছবি
        'analytics_enabled' => '1',              // ভিজিটর গোনা
        'fb_pixel_id' => '',
        'fb_pixel_enabled' => '0',
        'ga4_id' => '',                          // Google Analytics 4 (G-XXXX)
        'gtm_id' => '',                          // Google Tag Manager (GTM-XXXX)
        'seo_title' => '',                       // ফাঁকা = কোম্পানির নাম
        'seo_description' => '',
        'seo_keywords' => '',
        'seo_og_image' => '',
        'seo_index' => '1',                      // গুগলে দেখাবে কিনা (0 = noindex)
        'seo_public_products' => '0',            // লগইন ছাড়াই /shop এ প্রোডাক্টের পাবলিক পেজ (গুগলে র‍্যাংকের জন্য)
        'seo_public_prices' => '1',
        'agr_mode' => 'builder',                 // builder (ঘর পূরণ করে) / html (পুরো ডিজাইন নিজে)
        'terms_version' => 'v1.1',
        'terms_text' => "১. এই প্ল্যাটফর্মে নিবন্ধনের মাধ্যমে আপনি কোম্পানির নিয়ম মেনে চলতে সম্মত হচ্ছেন।\n২. ক্রেডিটে কেনা পণ্যের দৈনিক কিস্তি নির্ধারিত দিনে পরিশোধ করতে হবে।\n৩. ভুল তথ্য দিলে অ্যাকাউন্ট বাতিল হতে পারে।\n৪. চূড়ান্ত শর্তাবলী আইনজীবীর পরামর্শে হালনাগাদ করা হবে।",
        'privacy_text' => "আমরা আপনার নাম, মোবাইল, NID, ছবি ও দোকানের লোকেশন শুধু অ্যাকাউন্ট যাচাই, ক্রেডিট দেওয়া ও কিস্তি আদায়ের জন্য সংগ্রহ করি।\nএই তথ্য তৃতীয় পক্ষকে বিক্রি করা হয় না। পেমেন্ট গেটওয়ে ও SMS প্রোভাইডারকে শুধু প্রয়োজনীয় তথ্য দেওয়া হয়।\nNID নম্বর এনক্রিপ্ট করে রাখা হয়; ছবি প্রাইভেট স্টোরেজে থাকে।",
        'voucher_terms' => "১. দোকানদার প্রতিদিন নির্ধারিত কিস্তি পরিশোধ করতে বাধ্য থাকবেন।\n২. কিস্তি বকেয়া থাকলে নতুন ক্রেডিট অর্ডার বন্ধ থাকবে।\n৩. পণ্য বুঝে পাওয়ার পর কোনো অভিযোগ গ্রহণযোগ্য নয়।\n৪. এই ভাউচার কোম্পানি ও দোকানদারের মধ্যে ক্রেডিট লেনদেনের ডিজিটাল প্রমাণ।",
    ];

    /** এই কী গুলো DB-তে এনক্রিপ্ট করে রাখা হয় (API key, পাসওয়ার্ড) */
    public const SECRETS = [
        'sms_api_key', 'sms_password', 'sms_twilio_token',
        'sslc_store_password', 'bkash_app_key', 'bkash_app_secret', 'bkash_password',
        'nagad_merchant_private_key', 'aamarpay_signature_key', 'shurjopay_password', 'paystation_password', 'eps_password', 'eps_hash_key',
        'stripe_secret_key', 'stripe_webhook_secret',
    ];

    public static function get(string $key, $default = null)
    {
        $all = Cache::rememberForever('settings.all', fn () => static::query()->pluck('value', 'key')->all());
        $value = $all[$key] ?? null;
        if (is_string($value) && str_starts_with($value, 'enc:')) {
            try {
                $value = \Illuminate\Support\Facades\Crypt::decryptString(substr($value, 4));
            } catch (\Throwable) {
                $value = null; // APP_KEY বদলালে পুরনো গোপন মান আর পড়া যায় না
            }
        }

        return $value ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function enabled(string $key): bool
    {
        return (string) static::get($key) === '1';
    }

    public static function set(string $key, $value): void
    {
        if (in_array($key, self::SECRETS, true) && $value !== null && $value !== '') {
            $value = 'enc:' . \Illuminate\Support\Facades\Crypt::encryptString((string) $value);
        }
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings.all');
    }
}
