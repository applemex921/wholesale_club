<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * প্রথম super_admin তৈরি। লগইন: /admin/login
 * ফোন ও পাসওয়ার্ড .env এর ADMIN_PHONE / ADMIN_PASSWORD থেকে নেয়।
 * লাইভে প্রথম লগইনের পর অবশ্যই পাসওয়ার্ড বদলাবে।
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['phone' => env('ADMIN_PHONE', '01700000000')], [
            'name' => 'Super Admin',
            'role' => User::ROLE_SUPER_ADMIN,
            'password' => env('ADMIN_PASSWORD', 'admin12345'),
            'status' => 'active',
            'phone_verified_at' => now(),
        ]);
    }
}
