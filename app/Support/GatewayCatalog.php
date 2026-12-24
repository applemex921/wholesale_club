<?php

namespace App\Support;

use App\Models\Setting;

/**
 * সুপার অ্যাডমিন → সেটআপ → পেমেন্ট গেটওয়ে পেজের সব গেটওয়ের বর্ণনা এক জায়গায়:
 * কোন ফিল্ড লাগে, কোনটা গোপন, কোন URL গেটওয়েকে দিতে হয়, আর কোথা থেকে কী আনতে হয়।
 * নতুন ফিল্ড লাগলে এখানে যোগ করে Setting::DEFAULTS এ কী যোগ করুন — ফর্ম ও ভ্যালিডেশন নিজে থেকে চলে আসবে।
 */
class GatewayCatalog
{
    public static function all(): array
    {
        return [
            'bkash' => [
                'name' => 'bKash',
                'title' => __('বিকাশ পেমেন্ট গেটওয়ে (Tokenized Checkout)'),
                'logo' => 'images/pay/bkash.svg',
                'color' => '#e2136e',
                'desc' => __('দোকানদার বিকাশ নম্বর → OTP → PIN দিলেই টাকা অটো যোগ হবে'),
                'enabled' => 'bkash_enabled',
                'sandbox' => 'bkash_sandbox',
                'ready' => Gateway::bkashReady(),
                'fields' => [
                    ['key' => 'bkash_username', 'label' => 'Username', 'max' => 100],
                    ['key' => 'bkash_password', 'label' => 'Password', 'secret' => true, 'max' => 200],
                    ['key' => 'bkash_app_key', 'label' => 'App Key', 'secret' => true, 'max' => 200],
                    ['key' => 'bkash_app_secret', 'label' => 'App Secret', 'secret' => true, 'max' => 300],
                ],
                'urls' => ['Callback URL' => route('payment.bkash.callback')],
                'steps' => [
                    __('বিকাশ মার্চেন্ট (PGW) অ্যাকাউন্টের জন্য আবেদন করুন: ট্রেড লাইসেন্স, NID, ব্যাংক অ্যাকাউন্ট ও ওয়েবসাইট লাগে।'),
                    __('অনুমোদনের পর বিকাশ ইমেইলে Username, Password, App Key, App Secret পাঠায় (প্রথমে স্যান্ডবক্স, পরে লাইভ)।'),
                    __('এখানে ৪টা তথ্য বসিয়ে সেভ করুন, তারপর “সংযোগ পরীক্ষা” চাপুন।'),
                    __('স্যান্ডবক্সে টেস্ট সফল হলে বিকাশকে জানান; লাইভ তথ্য পেলে স্যান্ডবক্স টিক তুলে দিন।'),
                ],
                'docs' => 'https://developer.bka.sh',
            ],
            'nagad' => [
                'name' => 'Nagad',
                'title' => __('নগদ পেমেন্ট গেটওয়ে (Merchant API)'),
                'logo' => 'images/pay/nagad.svg',
                'color' => '#f6921e',
                'desc' => __('দোকানদার নগদ নম্বর → OTP → PIN দিলেই টাকা অটো যোগ হবে'),
                'enabled' => 'nagad_enabled',
                'sandbox' => 'nagad_sandbox',
                'ready' => Gateway::nagadReady(),
                'fields' => [
                    ['key' => 'nagad_merchant_id', 'label' => 'Merchant ID', 'max' => 50, 'placeholder' => '683002007104225'],
                    ['key' => 'nagad_merchant_number', 'label' => 'Merchant Number', 'max' => 20, 'placeholder' => '01XXXXXXXXX'],
                    ['key' => 'nagad_pg_public_key', 'label' => 'Nagad PG Public Key', 'textarea' => true, 'max' => 5000, 'placeholder' => 'MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA...'],
                    ['key' => 'nagad_merchant_private_key', 'label' => 'Merchant Private Key', 'textarea' => true, 'secret' => true, 'max' => 10000, 'placeholder' => 'MIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIBAQ...'],
                ],
                'urls' => ['Callback URL' => route('payment.nagad.callback')],
                'steps' => [
                    __('নগদ মার্চেন্ট অ্যাকাউন্ট (e-commerce / PGW) এর জন্য আবেদন করুন।'),
                    __('নগদ আপনাকে Merchant ID, Merchant Number ও তাদের PG Public Key দেবে।'),
                    __('নিজের জন্য RSA 2048 কী-জোড়া বানান (নিচের কমান্ড)। পাবলিক কী নগদকে দিন, প্রাইভেট কী এখানে বসান — কাউকে দেবেন না।'),
                    __('Callback URL ও সার্ভারের IP নগদকে দিন (তারা হোয়াইটলিস্ট করে)।'),
                ],
                'command' => "openssl genrsa -out merchant_private.pem 2048\nopenssl rsa -in merchant_private.pem -pubout -out merchant_public.pem",
                'docs' => 'https://nagad.com.bd',
            ],
            'sslcommerz' => [
                'name' => 'SSLCommerz',
                'title' => 'SSLCommerz',
                'logo' => 'images/pay/card.svg',
                'color' => '#0f4c81',
                'desc' => __('এক গেটওয়েতে বিকাশ, নগদ, রকেট, উপায়, সব ব্যাংকের Visa/Master/Amex কার্ড ও ইন্টারনেট ব্যাংকিং'),
                'enabled' => 'sslc_enabled',
                'sandbox' => 'sslc_sandbox',
                'ready' => Gateway::sslcReady(),
                'fields' => [
                    ['key' => 'sslc_store_id', 'label' => 'Store ID', 'max' => 100],
                    ['key' => 'sslc_store_password', 'label' => 'Store Password', 'secret' => true, 'max' => 200],
                ],
                'urls' => ['IPN URL' => route('payment.ipn'), 'Success URL' => route('payment.success'), 'Fail URL' => route('payment.fail'), 'Cancel URL' => route('payment.cancel')],
                'steps' => [
                    __('developer.sslcommerz.com এ স্যান্ডবক্স অ্যাকাউন্ট খুলুন — সাথে সাথে Store ID/Password পাবেন।'),
                    __('লাইভের জন্য sslcommerz.com এ মার্চেন্ট আবেদন করুন (ট্রেড লাইসেন্স, NID, ব্যাংক অ্যাকাউন্ট)।'),
                    __('মার্চেন্ট প্যানেলে IPN URL বসান।'),
                ],
                'docs' => 'https://developer.sslcommerz.com',
            ],
            'aamarpay' => [
                'name' => 'aamarPay',
                'title' => 'aamarPay',
                'logo' => 'images/pay/card.svg',
                'color' => '#1a73e8',
                'desc' => __('বিকাশ, নগদ, রকেট, উপায়, সব কার্ড ও ইন্টারনেট ব্যাংকিং — এক গেটওয়েতে'),
                'enabled' => 'aamarpay_enabled',
                'sandbox' => 'aamarpay_sandbox',
                'ready' => Gateway::aamarpayReady(),
                'fields' => [
                    ['key' => 'aamarpay_store_id', 'label' => 'Store ID', 'max' => 100, 'placeholder' => 'aamarpaytest'],
                    ['key' => 'aamarpay_signature_key', 'label' => 'Signature Key', 'secret' => true, 'max' => 200],
                ],
                'urls' => ['Success URL' => route('payment.aamarpay.return', 'success'), 'Fail URL' => route('payment.aamarpay.return', 'fail'), 'Cancel URL' => route('payment.aamarpay.return', 'cancel')],
                'steps' => [
                    __('টেস্টের জন্য Store ID: aamarpaytest, Signature Key: dbb74894e82415a2f7ff0ec3a97e4183 (স্যান্ডবক্স টিক দিন)।'),
                    __('লাইভের জন্য aamarpay.com এ মার্চেন্ট আবেদন করুন; অনুমোদনের পর লাইভ Store ID ও Signature Key পাবেন।'),
                ],
                'docs' => 'https://aamarpay.readme.io',
            ],
            'shurjopay' => [
                'name' => 'shurjoPay',
                'title' => 'shurjoPay',
                'logo' => 'images/pay/card.svg',
                'color' => '#00a651',
                'desc' => __('বিকাশ, নগদ, রকেট, উপায়, সব কার্ড ও ব্যাংক — এক গেটওয়েতে'),
                'enabled' => 'shurjopay_enabled',
                'sandbox' => 'shurjopay_sandbox',
                'ready' => Gateway::shurjopayReady(),
                'fields' => [
                    ['key' => 'shurjopay_username', 'label' => 'Merchant Username', 'max' => 100, 'placeholder' => 'sp_sandbox'],
                    ['key' => 'shurjopay_password', 'label' => 'Merchant Password', 'secret' => true, 'max' => 200],
                    ['key' => 'shurjopay_prefix', 'label' => 'Order Prefix', 'max' => 10, 'placeholder' => 'WCB'],
                ],
                'urls' => ['Return URL' => url('/payment/shurjopay') . '/{tran}'],
                'steps' => [
                    __('shurjopay.com.bd এ মার্চেন্ট আবেদন করুন; স্যান্ডবক্স ও লাইভ Username/Password পাবেন।'),
                    __('Order Prefix হিসেবে shurjoPay যে প্রিফিক্স দেয় সেটাই বসান।'),
                    __('সার্ভারের IP shurjoPay কে দিন (লাইভে হোয়াইটলিস্ট লাগে)।'),
                ],
                'docs' => 'https://shurjopay.com.bd/developers',
            ],
            'paystation' => [
                'name' => 'PayStation',
                'title' => 'PayStation',
                'logo' => 'images/pay/card.svg',
                'color' => '#1a56db',
                'desc' => __('বিকাশ, নগদ, রকেট, উপায়, সব কার্ড ও ব্যাংক — এক গেটওয়েতে (PayStation)'),
                'enabled' => 'paystation_enabled',
                'sandbox' => 'paystation_sandbox',
                'ready' => Gateway::paystationReady(),
                'fields' => [
                    ['key' => 'paystation_merchant_id', 'label' => 'Merchant ID', 'max' => 100, 'placeholder' => '104-XXXXXXXXXX'],
                    ['key' => 'paystation_password', 'label' => 'Password', 'secret' => true, 'max' => 200],
                ],
                'urls' => ['Callback URL' => url('/payment/paystation') . '/{tran}', 'IPN URL' => route('payment.paystation.ipn')],
                'steps' => [
                    __('paystation.com.bd এ মার্চেন্ট অ্যাকাউন্টের জন্য আবেদন করুন; অনুমোদনের পর Merchant ID ও Password পাবেন।'),
                    __('টেস্ট করতে "স্যান্ডবক্স" টিক রেখে PayStation এর দেওয়া স্যান্ডবক্স Merchant ID ও Password বসান, তারপর "সংযোগ পরীক্ষা" চাপুন।'),
                    __('উপরের IPN URL টা PayStation কে দিন (মার্চেন্ট প্যানেল বা সাপোর্ট)। পেমেন্ট সফল হলে PayStation সরাসরি জানায়, ব্রাউজার বন্ধ হলেও টাকা যোগ হয়।'),
                    __('লাইভ তথ্য পেলে বসিয়ে "স্যান্ডবক্স" টিক তুলে দিন। প্রতিটি পেমেন্ট PayStation এর সার্ভার থেকে যাচাই করে তবেই টাকা যোগ হয়।'),
                ],
                'docs' => 'https://paystation.com.bd/documentation',
            ],
            'eps' => [
                'name' => 'EPS',
                'title' => 'EPS (Easy Payment System)',
                'logo' => 'images/pay/card.svg',
                'color' => '#0f766e',
                'desc' => __('বিকাশ, নগদ, রকেট, উপায়, সব কার্ড ও ব্যাংক — এক গেটওয়েতে (EPS)'),
                'enabled' => 'eps_enabled',
                'sandbox' => 'eps_sandbox',
                'ready' => Gateway::epsReady(),
                'fields' => [
                    ['key' => 'eps_username', 'label' => 'User Name', 'max' => 150, 'placeholder' => 'merchant@example.com'],
                    ['key' => 'eps_password', 'label' => 'Password', 'secret' => true, 'max' => 200],
                    ['key' => 'eps_store_id', 'label' => 'Store ID', 'max' => 100, 'placeholder' => 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx'],
                    ['key' => 'eps_hash_key', 'label' => 'Hash Key', 'secret' => true, 'max' => 300],
                ],
                'urls' => ['Success / Fail / Cancel URL' => url('/payment/eps') . '/{tran}/success|fail|cancel'],
                'steps' => [
                    __('EPS (eps.com.bd) থেকে মার্চেন্ট অ্যাকাউন্ট নিন। ওরা User Name, Password, Store ID আর Hash Key দেবে (স্যান্ডবক্সের জন্য আলাদা)।'),
                    __('Hash Key ছাড়া EPS কাজ করে না — প্রতিটি রিকোয়েস্টের x-hash এই কী দিয়েই বানানো হয় (HMAC-SHA512)। EPS এর কাছে "Sandbox Hash Key" চেয়ে নিন।'),
                    __('"স্যান্ডবক্স" টিক রেখে চারটি তথ্য বসিয়ে সেভ করুন, তারপর "সংযোগ পরীক্ষা" চাপুন। সফল হলে চেকআউট/ওয়ালেট/কিস্তিতে EPS দেখাবে।'),
                    __('লাইভ তথ্য পেলে বসিয়ে "স্যান্ডবক্স" টিক তুলে দিন। প্রতিটি পেমেন্ট EPS এর সার্ভার থেকে যাচাই করে তবেই টাকা যোগ হয়।'),
                ],
                'docs' => 'https://eps.com.bd/eps-gateway',
            ],
            'stripe' => [
                'name' => 'Stripe',
                'title' => __('আন্তর্জাতিক পেমেন্ট গেটওয়ে (Stripe)'),
                'logo' => 'images/pay/stripe.svg',
                'color' => '#635bff',
                'desc' => __('বিদেশি Visa/Mastercard/Amex, Apple Pay, Google Pay — দেশের বাইরে থেকে পেমেন্ট'),
                'enabled' => 'stripe_enabled',
                'sandbox' => 'stripe_sandbox',
                'ready' => Gateway::stripeReady(),
                'fields' => [
                    ['key' => 'stripe_publishable_key', 'label' => 'Publishable Key', 'max' => 300, 'placeholder' => 'pk_live_...'],
                    ['key' => 'stripe_secret_key', 'label' => 'Secret Key', 'secret' => true, 'max' => 300, 'placeholder' => 'sk_live_...'],
                    ['key' => 'stripe_webhook_secret', 'label' => 'Webhook Signing Secret', 'secret' => true, 'max' => 300, 'placeholder' => 'whsec_...'],
                    ['key' => 'stripe_currency', 'label' => __('মুদ্রা (Currency)'), 'max' => 3, 'placeholder' => 'bdt / usd'],
                    ['key' => 'stripe_rate', 'label' => __('রেট: ১ ইউনিট মুদ্রা = কত টাকা'), 'max' => 12, 'placeholder' => '1 (bdt) / 122 (usd)'],
                ],
                'urls' => ['Webhook URL' => route('payment.stripe.webhook')],
                'steps' => [
                    __('Stripe বাংলাদেশি কোম্পানিকে সরাসরি অ্যাকাউন্ট দেয় না; বিদেশে (যেমন US LLC / UK Ltd) রেজিস্টার্ড কোম্পানি লাগবে।'),
                    __('dashboard.stripe.com → Developers → API keys থেকে Publishable ও Secret Key কপি করুন (টেস্টে sk_test_, লাইভে sk_live_)।'),
                    __('Developers → Webhooks → Add endpoint: উপরের Webhook URL দিন, ইভেন্ট checkout.session.completed বাছুন; Signing secret (whsec_) এখানে বসান।'),
                    __('মুদ্রা bdt রাখলে রেট 1; usd দিলে ১ ডলার = কত টাকা লিখুন (চার্জ সেই হিসাবে হবে)।'),
                ],
                'docs' => 'https://docs.stripe.com/payments/checkout',
            ],
        ];
    }

    /** চেকআউটে যে কী দিয়ে গেটওয়ে চেনা হয় (card_{id} বাদে) */
    public const KEYS = ['bkash', 'nagad', 'sslcommerz', 'aamarpay', 'shurjopay', 'paystation', 'eps', 'stripe'];

    /**
     * প্রতিটি গেটওয়ের "দেখানো ও চার্জ" সেটিং (সেটিং কী: gw_{gateway}_{field}):
     *   label   → চেকআউটে দেখানোর নাম (ফাঁকা = ডিফল্ট)
     *   logo    → নিজের লোগো (public/storage/gateways/...)
     *   fee_percent / fee_fixed → ট্রানজ্যাকশন চার্জ (দোকানদারের কাছ থেকে নেওয়া হলে)
     *   min / max → ওয়ালেটে জমার (ডিপোজিট) সর্বনিম্ন/সর্বোচ্চ সীমা
     */
    public const EXTRA = ['label', 'logo', 'fee_percent', 'fee_fixed', 'min', 'max'];

    public static function extra(string $gateway, string $field): ?string
    {
        $v = Setting::get('gw_' . $gateway . '_' . $field);

        return $v === null || $v === '' ? null : (string) $v;
    }

    public static function displayName(string $key, string $default): string
    {
        if (str_starts_with($key, 'card_')) {
            return $default;
        }

        return self::extra($key, 'label') ?? $default;
    }

    public static function customLogo(string $key): ?string
    {
        if (str_starts_with($key, 'card_')) {
            return null;
        }
        $path = self::extra($key, 'logo');

        return $path ? \Illuminate\Support\Facades\Storage::disk('public')->url($path) : null;
    }

    /** পেমেন্ট রেকর্ডের gateway (+card id) থেকে দেখানোর নাম — রিপোর্ট/ভাউচারে */
    public static function label(string $gateway, ?int $cardId = null): string
    {
        if ($gateway === 'card' && $cardId) {
            return \App\Models\CardGateway::find($cardId)?->label() ?? __('ব্যাংক কার্ড');
        }

        return self::extra($gateway, 'label') ?? match ($gateway) {
            'bkash' => __('বিকাশ'),
            'nagad' => __('নগদ'),
            'sslcommerz' => 'SSLCommerz',
            'aamarpay' => 'aamarPay',
            'shurjopay' => 'shurjoPay',
            'paystation' => 'PayStation',
            'eps' => 'EPS',
            'stripe' => 'Stripe',
            'manual' => __('ম্যানুয়াল / ক্যাশ'),
            'wallet' => __('ওয়ালেট'),
            'reward' => __('রিওয়ার্ড ব্যালেন্স'),
            'card' => __('ব্যাংক কার্ড'),
            default => $gateway,
        };
    }

    /** [min, max] ডিপোজিট সীমা (null = সীমা নেই) */
    public static function limits(string $key): array
    {
        if (str_starts_with($key, 'card_')) {
            $c = \App\Models\CardGateway::find((int) substr($key, 5));

            return [$c?->min_amount !== null && (float) $c->min_amount > 0 ? (string) $c->min_amount : null, $c?->max_amount !== null && (float) $c->max_amount > 0 ? (string) $c->max_amount : null];
        }
        $min = self::extra($key, 'min');
        $max = self::extra($key, 'max');

        return [$min !== null && (float) $min > 0 ? $min : null, $max !== null && (float) $max > 0 ? $max : null];
    }

    /** [percent, fixed] এই গেটওয়ের চার্জ */
    public static function feeRate(string $key): array
    {
        if (str_starts_with($key, 'card_')) {
            $c = \App\Models\CardGateway::find((int) substr($key, 5));

            return [(float) ($c->fee_percent ?? 0), (string) ($c->fee_fixed ?? '0')];
        }

        return [(float) (self::extra($key, 'fee_percent') ?? Setting::get('gateway_fee_percent', 0)), (string) (self::extra($key, 'fee_fixed') ?? '0')];
    }

    /** দোকানদারের কাছ থেকে নেওয়া চার্জ (সেটিং gateway_fee_payer = shopkeeper হলে; নাহলে কোম্পানি বহন করে = 0) */
    public static function customerFee(string $key, string $amount): string
    {
        if (Setting::get('gateway_fee_payer') !== 'shopkeeper') {
            return '0.00';
        }
        [$pct, $fixed] = self::feeRate($key);
        $paisa = (int) ceil(Money::toPaisa($amount) * $pct / 100) + Money::toPaisa($fixed);

        return Money::fromPaisa(max(0, $paisa));
    }

    /** দোকানদারকে দেখানোর ছোট লেখা: "চার্জ 1.5% + ৳5 · ডিপোজিট ৳100 – ৳50,000" (কিছু না থাকলে null) */
    public static function feeNote(string $key): ?string
    {
        $parts = [];
        if (Setting::get('gateway_fee_payer') === 'shopkeeper') {
            [$pct, $fixed] = self::feeRate($key);
            $fee = array_filter([$pct > 0 ? rtrim(rtrim(number_format($pct, 2), '0'), '.') . '%' : null, (float) $fixed > 0 ? '৳' . number_format((float) $fixed, 0) : null]);
            if ($fee) {
                $parts[] = __('চার্জ') . ' ' . implode(' + ', $fee);
            }
        }
        [$min, $max] = self::limits($key);
        if ($min || $max) {
            $parts[] = __('ডিপোজিট') . ' ' . ($min ? '৳' . number_format((float) $min, 0) : '৳0') . ' – ' . ($max ? '৳' . number_format((float) $max, 0) : '∞');
        }

        return $parts ? implode(' · ', $parts) : null;
    }

    /** ফর্ম ভ্যালিডেশন রুল (সব ফিল্ড ঐচ্ছিক; গোপন ফিল্ড ফাঁকা রাখলে আগেরটাই থাকে) */
    public static function rules(): array
    {
        $rules = [];
        foreach (self::all() as $key => $g) {
            foreach ($g['fields'] as $f) {
                $rules[$f['key']] = ['nullable', 'string', 'max:' . ($f['max'] ?? 200)];
            }
            $rules['gw_' . $key . '_label'] = ['nullable', 'string', 'max:80'];
            $rules['gw_' . $key . '_fee_percent'] = ['nullable', 'numeric', 'min:0', 'max:20'];
            $rules['gw_' . $key . '_fee_fixed'] = ['nullable', 'numeric', 'min:0', 'max:1000'];
            $rules['gw_' . $key . '_min'] = ['nullable', 'numeric', 'min:0', 'max:100000000'];
            $rules['gw_' . $key . '_max'] = ['nullable', 'numeric', 'min:0', 'max:100000000'];
            $rules['gw_' . $key . '_logo_file'] = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:1024'];
        }
        $rules['stripe_currency'] = ['nullable', 'string', 'size:3', 'alpha'];
        $rules['stripe_rate'] = ['nullable', 'numeric', 'min:0.0001', 'max:100000'];

        return $rules;
    }

    /** চালু/স্যান্ডবক্স চেকবক্সগুলো */
    public static function bools(): array
    {
        $b = [];
        foreach (self::all() as $g) {
            $b[] = $g['enabled'];
            $b[] = $g['sandbox'];
        }

        return $b;
    }
}
