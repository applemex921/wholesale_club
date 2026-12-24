<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** v6.1: ক্রেডিট লিমিট বারবার ব্যবহার — "একসাথে একটাই বকেয়া ক্রেডিট কেনা" নিয়ম বন্ধ (সেটিংস থেকে আবার চালু করা যায়) */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->where('key', 'credit_single_open_purchase')->update(['value' => '0']);
        \Illuminate\Support\Facades\Cache::forget('settings.all');
    }

    public function down(): void
    {
    }
};
