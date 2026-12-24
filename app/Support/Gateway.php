<?php

namespace App\Support;

use App\Models\Setting;

/**
 * পেমেন্ট গেটওয়ে ও SMS এর কনফিগ এক জায়গায়।
 * সুপার অ্যাডমিন → "পেমেন্ট ও SMS সেটআপ" পেজে মান দিলে সেটাই চলবে; ফাঁকা থাকলে .env (config/wholesale.php) এর মান।
 */
class Gateway
{
    private static function pick(string $settingKey, $configValue)
    {
        $v = Setting::get($settingKey);

        return ($v === null || $v === '') ? $configValue : $v;
    }

    public static function sslc(): array
    {
        $cfg = config('wholesale.sslcommerz');
        $sandbox = self::pick('sslc_sandbox', $cfg['sandbox'] ? '1' : '0');

        return [
            'enabled' => Setting::enabled('sslc_enabled'),
            'store_id' => self::pick('sslc_store_id', $cfg['store_id']),
            'store_password' => self::pick('sslc_store_password', $cfg['store_password']),
            'sandbox' => in_array((string) $sandbox, ['1', 'true'], true),
            'success_url' => route('payment.success'),
            'fail_url' => route('payment.fail'),
            'cancel_url' => route('payment.cancel'),
            'ipn_url' => route('payment.ipn'),
        ];
    }

    public static function sslcReady(): bool
    {
        $c = self::sslc();

        return $c['enabled'] && $c['store_id'] && $c['store_password'];
    }

    public static function bkash(): array
    {
        $sandbox = Setting::enabled('bkash_sandbox');

        return [
            'enabled' => Setting::enabled('bkash_enabled'),
            'sandbox' => $sandbox,
            'base_url' => $sandbox ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta' : 'https://tokenized.pay.bka.sh/v1.2.0-beta',
            'app_key' => Setting::get('bkash_app_key'),
            'app_secret' => Setting::get('bkash_app_secret'),
            'username' => Setting::get('bkash_username'),
            'password' => Setting::get('bkash_password'),
        ];
    }

    public static function bkashReady(): bool
    {
        $c = self::bkash();

        return $c['enabled'] && $c['app_key'] && $c['app_secret'] && $c['username'] && $c['password'];
    }

    /** নগদ মার্চেন্ট API (Checkout v-0.2.0)। নগদ অফিস থেকে Merchant ID, নম্বর, PG Public Key পাওয়া যায়; প্রাইভেট কী আপনি বানিয়ে পাবলিক অংশ নগদকে দেন। */
    public static function nagad(): array
    {
        $sandbox = Setting::enabled('nagad_sandbox');

        return [
            'enabled' => Setting::enabled('nagad_enabled'),
            'sandbox' => $sandbox,
            'base_url' => $sandbox ? 'http://sandbox.mynagad.com:10080/remote-payment-gateway-1.0/api/dfs/' : 'https://api.mynagad.com/api/dfs/',
            'merchant_id' => (string) Setting::get('nagad_merchant_id'),
            'merchant_number' => (string) Setting::get('nagad_merchant_number'),
            'public_key' => self::pem((string) Setting::get('nagad_pg_public_key'), 'PUBLIC KEY'),
            'private_key' => self::pem((string) Setting::get('nagad_merchant_private_key'), 'RSA PRIVATE KEY'),
            'callback_url' => route('payment.nagad.callback'),
        ];
    }

    public static function nagadReady(): bool
    {
        $c = self::nagad();

        return $c['enabled'] && $c['merchant_id'] && $c['merchant_number'] && $c['public_key'] && $c['private_key'];
    }

    /** aamarPay: Store ID + Signature Key (স্যান্ডবক্সে aamarpaytest / dbb74894e82415a2f7ff0ec3a97e4183) */
    public static function aamarpay(): array
    {
        $sandbox = Setting::enabled('aamarpay_sandbox');

        return [
            'enabled' => Setting::enabled('aamarpay_enabled'),
            'sandbox' => $sandbox,
            'base_url' => $sandbox ? 'https://sandbox.aamarpay.com' : 'https://secure.aamarpay.com',
            'store_id' => (string) Setting::get('aamarpay_store_id'),
            'signature_key' => (string) Setting::get('aamarpay_signature_key'),
        ];
    }

    public static function aamarpayReady(): bool
    {
        $c = self::aamarpay();

        return $c['enabled'] && $c['store_id'] && $c['signature_key'];
    }

    /** shurjoPay: Username + Password + Order Prefix (স্যান্ডবক্সে sp_sandbox) */
    public static function shurjopay(): array
    {
        $sandbox = Setting::enabled('shurjopay_sandbox');

        return [
            'enabled' => Setting::enabled('shurjopay_enabled'),
            'sandbox' => $sandbox,
            'base_url' => $sandbox ? 'https://sandbox.shurjopayment.com' : 'https://engine.shurjopayment.com',
            'username' => (string) Setting::get('shurjopay_username'),
            'password' => (string) Setting::get('shurjopay_password'),
            'prefix' => (string) (Setting::get('shurjopay_prefix') ?: 'WCB'),
        ];
    }

    public static function shurjopayReady(): bool
    {
        $c = self::shurjopay();

        return $c['enabled'] && $c['username'] && $c['password'];
    }

    /** PayStation: Merchant ID + Password (স্যান্ডবক্সে PayStation এর দেওয়া টেস্ট তথ্য) */
    public static function paystation(): array
    {
        $sandbox = Setting::enabled('paystation_sandbox');

        return [
            'enabled' => Setting::enabled('paystation_enabled'),
            'sandbox' => $sandbox,
            'base_url' => $sandbox ? 'https://sandbox.paystation.com.bd' : 'https://api.paystation.com.bd',
            'merchant_id' => trim((string) Setting::get('paystation_merchant_id')),
            'password' => (string) Setting::get('paystation_password'),
        ];
    }

    public static function paystationReady(): bool
    {
        $c = self::paystation();

        return $c['enabled'] && $c['merchant_id'] && $c['password'];
    }

    /** v6.1 EPS: User Name + Password + Store ID + Hash Key (স্যান্ডবক্সে EPS এর দেওয়া টেস্ট তথ্য) */
    public static function eps(): array
    {
        $sandbox = Setting::enabled('eps_sandbox');

        return [
            'enabled' => Setting::enabled('eps_enabled'),
            'sandbox' => $sandbox,
            'base_url' => $sandbox ? 'https://sandboxpgapi.eps.com.bd' : 'https://pgapi.eps.com.bd',
            'username' => trim((string) Setting::get('eps_username')),
            'password' => (string) Setting::get('eps_password'),
            'store_id' => trim((string) Setting::get('eps_store_id')),
            'hash_key' => trim((string) Setting::get('eps_hash_key')),
            'transaction_type' => (int) (Setting::get('eps_transaction_type') ?: 10),
        ];
    }

    public static function epsReady(): bool
    {
        $c = self::eps();

        return $c['enabled'] && $c['username'] && $c['password'] && $c['store_id'] && $c['hash_key'];
    }

    /** ব্যাংক কার্ড গেটওয়ে (MPGS) — সুপার অ্যাডমিন → সেটআপ → কার্ড/ব্যাংক এ যত খুশি যোগ করা যায় */
    public static function cards()
    {
        if (! Setting::enabled('card_payment_enabled')) {
            return collect();
        }

        return \App\Models\CardGateway::active()->orderBy('sort')->orderBy('id')->get()
            ->filter(fn ($g) => $g->base_url && $g->merchant_id && $g->api_password);
    }

    /** অ্যাডমিন কী পেস্ট করলে হেডার/লাইন ভাঙা না থাকলেও ঠিক PEM বানিয়ে নেয় */
    public static function pem(string $key, string $type): string
    {
        $key = trim($key);
        if ($key === '') {
            return '';
        }
        if (str_contains($key, '-----BEGIN')) {
            return $key;
        }
        $body = preg_replace('/\s+/', '', $key);

        return "-----BEGIN {$type}-----\n" . chunk_split($body, 64, "\n") . "-----END {$type}-----";
    }

    public static function sms(): array
    {
        $cfg = config('wholesale.sms');

        return [
            'driver' => self::pick('sms_driver', $cfg['driver']),
            'api_key' => self::pick('sms_api_key', $cfg['api_key']),
            'sender_id' => self::pick('sms_sender_id', $cfg['sender_id']),
            'bulksmsbd_url' => $cfg['bulksmsbd_url'],
            'greenweb_url' => $cfg['greenweb_url'],
            'sslwireless_url' => $cfg['sslwireless_url'],
            'custom_url' => Setting::get('sms_custom_url'),
            'custom_method' => strtoupper((string) Setting::get('sms_custom_method')),
            'custom_params' => (string) Setting::get('sms_custom_params'),
            'custom_success' => (string) Setting::get('sms_custom_success'),
            'custom_body' => (string) (Setting::get('sms_custom_body') ?: 'query'),
            'custom_headers' => (string) Setting::get('sms_custom_headers'),
            'custom_auth' => (string) (Setting::get('sms_custom_auth') ?: 'none'),
            'username' => (string) Setting::get('sms_username'),
            'password' => (string) Setting::get('sms_password'),
            'unicode' => Setting::get('sms_unicode') === null ? true : Setting::enabled('sms_unicode'),
            'smsnetbd_url' => 'https://api.sms.net.bd/sendsms',
            'twilio_sid' => (string) Setting::get('sms_twilio_sid'),
            'twilio_token' => (string) Setting::get('sms_twilio_token'),
            'twilio_from' => (string) Setting::get('sms_twilio_from'),
        ];
    }

    /** অনলাইন (গেটওয়ে) পেমেন্ট চালু আছে কি — যেকোনো একটা গেটওয়ে রেডি থাকলেই */
    /**
     * Stripe (আন্তর্জাতিক কার্ড: Visa/Mastercard/Amex, Apple Pay, Google Pay)।
     * currency = যে মুদ্রায় চার্জ হবে (bdt/usd/...)। bdt না হলে rate = ১ ইউনিট মুদ্রা = কত টাকা।
     */
    public static function stripe(): array
    {
        return [
            'enabled' => Setting::enabled('stripe_enabled'),
            'sandbox' => Setting::enabled('stripe_sandbox'),
            'secret_key' => (string) Setting::get('stripe_secret_key'),
            'publishable_key' => (string) Setting::get('stripe_publishable_key'),
            'webhook_secret' => (string) Setting::get('stripe_webhook_secret'),
            'currency' => strtolower((string) (Setting::get('stripe_currency') ?: 'bdt')),
            'rate' => (float) (Setting::get('stripe_rate') ?: 1),
        ];
    }

    public static function stripeReady(): bool
    {
        $c = self::stripe();

        return $c['enabled'] && str_starts_with($c['secret_key'], 'sk_') && $c['rate'] > 0;
    }

    public static function onlineReady(): bool
    {
        return self::sslcReady() || self::bkashReady() || self::nagadReady() || self::aamarpayReady()
            || self::shurjopayReady() || self::paystationReady() || self::epsReady() || self::stripeReady() || self::cards()->isNotEmpty();
    }
}
