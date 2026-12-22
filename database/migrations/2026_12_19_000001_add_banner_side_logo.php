<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v5.2 — ব্যানারের ডান পাশে লোগো/ছবি + "অ্যাপ নিন" বাটন
 *   side_logo: null/'' = কিছু না, 'site' = সাইটের লোগো (ডিফল্ট), অন্য কিছু = আপলোড করা ছবির পাথ (public disk)
 *   show_app_button: ব্যানারে "অ্যাপ নিন" বাটন (হেডারের Get App পপআপ খোলে)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $t) {
            if (! Schema::hasColumn('banners', 'side_logo')) {
                $t->string('side_logo')->nullable()->default('site');
            }
            if (! Schema::hasColumn('banners', 'show_app_button')) {
                $t->boolean('show_app_button')->default(true);
            }
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $t) {
            $t->dropColumn(['side_logo', 'show_app_button']);
        });
    }
};
