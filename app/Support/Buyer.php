<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;

/**
 * v6.0: কে কিনছে — দোকানদার (shop) না সাধারণ কাস্টমার (customer)।
 * দাম (Product::salePrice), কোন প্রোডাক্ট দেখাবে, লোনের মেয়াদ/চার্জ, ক্রেডিট লিমিটের অপশন, সর্বনিম্ন অর্ডার — সব এর উপর নির্ভর করে।
 * লগইন করা ইউজার থেকে App\Http\Middleware\SetBuyerType প্রতিটি রিকোয়েস্টে সেট করে; অর্ডার/কার্ট সার্ভিসও নিজে সেট করে।
 */
class Buyer
{
    public const SHOP = 'shop';

    public const CUSTOMER = 'customer';

    private static string $type = self::SHOP;

    public static function type(): string
    {
        return self::$type;
    }

    public static function isCustomer(): bool
    {
        return self::$type === self::CUSTOMER;
    }

    public static function set(?string $type): void
    {
        self::$type = $type === self::CUSTOMER ? self::CUSTOMER : self::SHOP;
    }

    /** ইউজারের ধরন সেট করে (অ্যাডমিন/স্টাফ হলে দোকানদার ধরা হয়) */
    public static function use(?User $user): void
    {
        self::set($user?->isShopkeeper() ? $user->account_type : self::SHOP);
    }

    /** কিছুক্ষণের জন্য অন্য ধরন ধরে কাজ করে আগেরটায় ফেরত */
    public static function as(?string $type, callable $fn)
    {
        $old = self::$type;
        self::set($type);
        try {
            return $fn();
        } finally {
            self::$type = $old;
        }
    }

    /** সাধারণ কাস্টমারের জন্য আলাদা সেটিং থাকলে সেটা (খালি থাকলে দোকানদারেরটা) */
    public static function setting(string $key, $default = null)
    {
        if (self::isCustomer()) {
            $v = Setting::get($key . '_customer');
            if ($v !== null && trim((string) $v) !== '') {
                return $v;
            }
        }

        return Setting::get($key, $default);
    }

    public static function label(?string $type): string
    {
        return $type === self::CUSTOMER ? __('সাধারণ কাস্টমার') : __('দোকানদার');
    }
}
