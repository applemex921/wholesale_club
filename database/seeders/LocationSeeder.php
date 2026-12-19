<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * database/data/*.json থেকে বাংলাদেশের সব বিভাগ/জেলা/উপজেলা (বাংলা + ইংরেজি) সিড করে।
 * JSON ফাইলগুলো nuhil/bangladesh-geocode রিপো থেকে ডাউনলোড করা (গাইডের ধাপ ২ দেখো)।
 */
class LocationSeeder extends Seeder
{
    public function run(): void
    {
        // বাংলাদেশ সবসময় id = 1 (মডেলগুলোতে country_id এর ডিফল্ট 1)
        DB::table('countries')->updateOrInsert(['id' => 1], [
            'name' => 'Bangladesh', 'code' => 'BD', 'currency_code' => 'BDT', 'currency_symbol' => '৳', 'locale' => 'bn', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $bd = Country::findOrFail(1);
        $now = now();

        foreach ($this->load('divisions') as $d) {
            DB::table('divisions')->updateOrInsert(['id' => (int) $d['id']], [
                'country_id' => $bd->id, 'name' => $d['name'], 'name_bn' => $d['bn_name'], 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        foreach ($this->load('districts') as $d) {
            DB::table('districts')->updateOrInsert(['id' => (int) $d['id']], [
                'division_id' => (int) $d['division_id'], 'name' => $d['name'], 'name_bn' => $d['bn_name'], 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        foreach ($this->load('upazilas') as $u) {
            DB::table('upazilas')->updateOrInsert(['id' => (int) $u['id']], [
                'district_id' => (int) $u['district_id'], 'name' => $u['name'], 'name_bn' => $u['bn_name'], 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    /**
     * JSON পড়ে রো গুলো ফেরত দেয়। ডাউনলোড করা ফাইলটা phpMyAdmin এক্সপোর্ট ফরম্যাটে
     * ([header, database, {type: table, data: [...]}]) — সেখান থেকে "data" অংশটা নেয়।
     * সাধারণ অ্যারে ফরম্যাট হলেও কাজ করবে।
     */
    private function load(string $file): array
    {
        $json = json_decode(file_get_contents(database_path("data/{$file}.json")), true);
        foreach ($json as $item) {
            if (is_array($item) && ($item['type'] ?? null) === 'table') {
                return $item['data'];
            }
        }

        return $json;
    }
}
