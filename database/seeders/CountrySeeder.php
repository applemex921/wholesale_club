<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

/**
 * লগইন পেজের দেশের তালিকা ও প্রতিটা দেশের ভাষা।
 *   locale: bn = বাংলা, hi = हिन्दी, en = English
 * বাংলাদেশ সবসময় id = 1 (সব ডাটা Phase 1-এ বাংলাদেশের)। নতুন দেশ যোগ করতে নিচে এক লাইন যোগ করে
 *   php artisan db:seed --class=CountrySeeder
 */
class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $countries = [
            // [id, name, name_local, code, currency, symbol, locale, flag, dial]
            [1, 'Bangladesh', 'বাংলাদেশ', 'BD', 'BDT', '৳', 'bn', '🇧🇩', '+880'],
            [2, 'India', 'भारत', 'IN', 'INR', '₹', 'hi', '🇮🇳', '+91'],
            [3, 'United Kingdom', 'United Kingdom', 'GB', 'GBP', '£', 'en', '🇬🇧', '+44'],
            [4, 'United States', 'United States', 'US', 'USD', '$', 'en', '🇺🇸', '+1'],
            [5, 'United Arab Emirates', 'United Arab Emirates', 'AE', 'AED', 'AED', 'en', '🇦🇪', '+971'],
            [6, 'Saudi Arabia', 'Saudi Arabia', 'SA', 'SAR', 'SAR', 'en', '🇸🇦', '+966'],
            [7, 'Malaysia', 'Malaysia', 'MY', 'MYR', 'RM', 'en', '🇲🇾', '+60'],
            [8, 'Singapore', 'Singapore', 'SG', 'SGD', 'S$', 'en', '🇸🇬', '+65'],
        ];
        foreach ($countries as [$id, $name, $local, $code, $cur, $sym, $locale, $flag, $dial]) {
            DB::table('countries')->updateOrInsert(['code' => $code], [
                'id' => $id, 'name' => $name, 'name_local' => $local, 'currency_code' => $cur, 'currency_symbol' => $sym,
                'locale' => $locale, 'flag' => $flag, 'dial_code' => $dial, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
}
