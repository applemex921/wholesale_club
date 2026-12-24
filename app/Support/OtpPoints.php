<?php

namespace App\Support;

use App\Models\Setting;

/**
 * v6.1 কোথায় কোথায় OTP যায় — সুপার অ্যাডমিন → "OTP ও SMS" পেজে সব এক জায়গায়, প্রতিটা অন/অফ।
 *   BUILTIN : সিস্টেমের নিজের OTP (রেজিস্ট্রেশন, লগইন, পাসওয়ার্ড রিসেট, অ্যাডমিন লগইন, ডেলিভারি কোড)
 *   gates() : "এই পেজে ঢোকার আগে OTP" — তৈরি করা ৫টা (চেকআউট, ক্রেডিট, ওয়ালেট, প্রোফাইল, কিস্তি পেমেন্ট)
 *             + অ্যাডমিন নিজে যত খুশি পেজ যোগ করতে পারেন (যেকোনো লিংক, যেমন /orders বা /admin/payments)।
 *             App\Http\Middleware\OtpGate প্রতিটা পেজ খোলার সময় দেখে; একবার OTP দিলে নির্দিষ্ট মিনিট আর লাগে না।
 */
class OtpPoints
{
    /** key => [লেবেল, ব্যাখ্যা, সেটিং কী] */
    public const BUILTIN = [
        'register' => ['রেজিস্ট্রেশন', 'নতুন অ্যাকাউন্ট খোলার সময় মোবাইলে OTP — বন্ধ করলে সাথে সাথে লগইন হয়ে যাবে', 'otp_register'],
        'login' => ['OTP দিয়ে লগইন', 'দোকানদার/কাস্টমার মোবাইল নম্বর দিয়ে OTP চেয়ে লগইন করতে পারবে (পাসওয়ার্ড দিয়েও পারবে)', 'otp_login'],
        'reset' => ['পাসওয়ার্ড ভুলে গেলে', 'OTP দিয়ে নতুন পাসওয়ার্ড সেট — বন্ধ করলে অফিসে যোগাযোগ করতে বলবে', 'otp_reset'],
        'admin' => ['অ্যাডমিন লগইন (২-ধাপ)', 'সুপার অ্যাডমিন/অ্যাডমিন পাসওয়ার্ডের পর ফোনের OTP দিয়ে ঢুকবে', 'admin_2fa'],
    ];

    /** তৈরি করা "পেজে ঢোকার আগে OTP" (ডিফল্ট বন্ধ) */
    public const PRESET_GATES = [
        ['id' => 'checkout', 'label' => 'চেকআউট (অর্ডার কনফার্মের আগে)', 'path' => 'checkout', 'minutes' => 30],
        ['id' => 'credit', 'label' => 'ক্রেডিট ব্যালেন্স / NID পেজ', 'path' => 'credit', 'minutes' => 30],
        ['id' => 'wallet', 'label' => 'ওয়ালেট (টাকা যোগ / লেনদেন)', 'path' => 'wallet', 'minutes' => 30],
        ['id' => 'pay', 'label' => 'কিস্তি পরিশোধ', 'path' => 'pay', 'minutes' => 30],
        ['id' => 'profile', 'label' => 'প্রোফাইল ও পাসওয়ার্ড বদল', 'path' => 'profile', 'minutes' => 30],
    ];

    /** পেজ বাছাইয়ের ঘরে পরামর্শ (অ্যাডমিন নিজের লিংকও লিখতে পারেন) */
    public const SUGGEST = [
        'orders' => 'আমার অর্ডার', 'installments' => 'কিস্তির তালিকা', 'vouchers' => 'ভাউচার', 'rewards' => 'রিওয়ার্ড', 'statement' => 'স্টেটমেন্ট',
        'settings' => 'সেটিংস', 'cart' => 'কার্ট', 'products' => 'প্রোডাক্ট', 'support' => 'সাপোর্ট',
        'admin/payments' => 'অ্যাডমিন: পেমেন্ট', 'admin/orders' => 'অ্যাডমিন: অর্ডার', 'admin/settings' => 'অ্যাডমিন: সেটিংস', 'admin/earnings' => 'ম্যানেজার: প্রফিট ও উইথড্র', 'admin/supplier/payouts' => 'সাপ্লায়ার: টাকা তোলা',
    ];

    public static function on(string $key): bool
    {
        return Setting::enabled(self::BUILTIN[$key][2]);
    }

    /** সব গেট (তৈরি করা + অ্যাডমিনের যোগ করা) — প্রতিটা: id, label, path, minutes, on, preset */
    public static function gates(): array
    {
        $saved = json_decode((string) Setting::get('otp_gates'), true);
        $saved = is_array($saved) ? $saved : [];
        $byId = collect($saved)->keyBy('id');
        $out = [];
        foreach (self::PRESET_GATES as $g) {
            $s = $byId->get($g['id'], []);
            $out[] = ['id' => $g['id'], 'label' => __($g['label']), 'path' => $g['path'], 'minutes' => (int) ($s['minutes'] ?? $g['minutes']), 'on' => (bool) ($s['on'] ?? false), 'preset' => true];
        }
        foreach ($saved as $s) {
            if (! empty($s['id']) && ! collect(self::PRESET_GATES)->contains('id', $s['id']) && ! empty($s['path'])) {
                $out[] = ['id' => (string) $s['id'], 'label' => (string) ($s['label'] ?? $s['path']), 'path' => self::cleanPath((string) $s['path']), 'minutes' => max(1, (int) ($s['minutes'] ?? 30)), 'on' => (bool) ($s['on'] ?? true), 'preset' => false];
            }
        }

        return $out;
    }

    public static function save(array $gates): void
    {
        Setting::set('otp_gates', json_encode(array_values(array_map(fn ($g) => [
            'id' => (string) $g['id'], 'label' => mb_substr((string) $g['label'], 0, 80), 'path' => self::cleanPath((string) $g['path']),
            'minutes' => max(1, min(1440, (int) $g['minutes'])), 'on' => (bool) $g['on'],
        ], $gates)), JSON_UNESCAPED_UNICODE));
    }

    /** "https://site.com/wallet?x=1" বা "/wallet/" → "wallet" */
    public static function cleanPath(string $path): string
    {
        $p = parse_url(trim($path), PHP_URL_PATH) ?? '';

        return trim(preg_replace('#[^A-Za-z0-9/_\-]#', '', $p), '/');
    }

    /** এই লিংকের জন্য চালু গেট (না থাকলে null) */
    public static function gateFor(string $path): ?array
    {
        $path = trim($path, '/');
        foreach (self::gates() as $g) {
            if ($g['on'] && $g['path'] !== '' && ($path === $g['path'] || str_starts_with($path, $g['path'] . '/'))) {
                return $g;
            }
        }

        return null;
    }
}
