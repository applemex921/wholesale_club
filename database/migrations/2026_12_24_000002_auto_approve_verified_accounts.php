<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * v6.1: OTP দিয়ে মোবাইল যাচাই করা অ্যাকাউন্ট এখন নিজে থেকেই চালু (অ্যাডমিন অনুমোদন লাগে না)।
 * আগের বিল্ডে "যাচাইয়ের অপেক্ষায়" পড়ে থাকা এমন অ্যাকাউন্টগুলোও চালু করে দেয়। বাতিল (rejected) করাগুলো বদলায় না।
 */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('users')->where('role', 'shopkeeper')->whereNotNull('phone_verified_at')->whereNull('deleted_at')->pluck('id');
        foreach ($ids->chunk(500) as $chunk) {
            DB::table('shopkeeper_profiles')->whereIn('user_id', $chunk->all())->where('verification_status', 'pending')
                ->update(['verification_status' => 'approved', 'verified_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
