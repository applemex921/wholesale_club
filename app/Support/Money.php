<?php

namespace App\Support;

/**
 * টাকার হিসাব নিরাপদে করার হেল্পার।
 * float দিয়ে হিসাব করলে ০.১ + ০.২ ≠ ০.৩ এর মতো ভুল হয়, তাই সব হিসাব
 * পয়সায় (integer) করা হয়, তারপর আবার টাকায় (2 decimal string) ফেরত।
 *
 *   Money::toPaisa('200.50')  → 20050
 *   Money::fromPaisa(20050)   → '200.50'
 *   Money::sub('5000', '600') → '4400.00'
 */
class Money
{
    public static function toPaisa($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromPaisa(int $paisa): string
    {
        return number_format($paisa / 100, 2, '.', '');
    }

    public static function add($a, $b): string
    {
        return self::fromPaisa(self::toPaisa($a) + self::toPaisa($b));
    }

    public static function sub($a, $b): string
    {
        return self::fromPaisa(self::toPaisa($a) - self::toPaisa($b));
    }

    public static function cmp($a, $b): int
    {
        return self::toPaisa($a) <=> self::toPaisa($b);
    }

    /** দেখানোর জন্য: ৳ 5,000.00 */
    public static function format($amount): string
    {
        return '৳ ' . number_format((float) $amount, 2);
    }
}
