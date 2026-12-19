<?php

namespace App\Support;

/**
 * মোবাইল নম্বর এক ফরম্যাটে (01XXXXXXXXX): বাংলা অঙ্ক (০১৭...), +880 / 880 / স্পেস / ড্যাশ সব ঠিক করে।
 * রেজিস্ট্রেশন, লগইন, পাসওয়ার্ড রিসেট — সব জায়গায় একই নম্বর ধরা হয় (PDF v1.1)।
 */
class Phone
{
    public static function normalize(?string $phone): string
    {
        $p = strtr((string) $phone, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
        $p = preg_replace('/[^\d+]/', '', $p);
        $p = preg_replace('/^\+?880/', '0', $p);
        $p = preg_replace('/^\+?88(?=01)/', '', $p);

        return ltrim($p, '+');
    }
}
