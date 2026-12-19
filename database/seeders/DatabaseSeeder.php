<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * php artisan db:seed চালালে এই ক্লাস রান হয়।
 * লাইভ সার্ভারে শুধু এগুলোই চালাবে। ডেমো ডাটা চাইলে আলাদা:
 *   php artisan db:seed --class=DemoSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LocationSeeder::class,   // দেশ + ৮ বিভাগ + ৬৪ জেলা + ৪৯৫ উপজেলা
            CountrySeeder::class,    // লগইনের দেশের তালিকা + ভাষা (BD=বাংলা, IN=हिन्दी, বাকি=English)
            SettingSeeder::class,    // ডিফল্ট সেটিংস
            AdminSeeder::class,      // প্রথম super_admin
        ]);
    }
}
