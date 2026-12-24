<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v6.1
 *   products.shop_price        : দোকানদারের আলাদা দাম (ফাঁকা = "সবার দাম" price)
 *   orders.is_fake / fake_*    : অ্যাডমিন অর্ডারকে "ফেক" চিহ্নিত করতে পারে (ভিজিটর ও অর্ডার রিপোর্টে আলাদা গোনা)
 *   users.app_seen_at          : এই ইউজার আমাদের অ্যাপ (APK / ইনস্টল করা ওয়েব অ্যাপ) থেকে শেষ কবে ঢুকেছে
 *                                → ব্রাউজারে আবার "ডাউনলোড" চাপলে "আগে থেকেই ইনস্টল করা আছে, আবার ডাউনলোড করবেন?" জিজ্ঞেস করে
 *   visits                     : ওয়েবসাইটের ভিজিটর (প্রতিটা পেজ দেখা) — অ্যাডমিন/শপ ম্যানেজারের "ভিজিটর রিপোর্ট"
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            if (! Schema::hasColumn('products', 'shop_price')) {
                $t->decimal('shop_price', 12, 2)->nullable();
            }
        });
        Schema::table('orders', function (Blueprint $t) {
            if (! Schema::hasColumn('orders', 'is_fake')) {
                $t->boolean('is_fake')->default(false)->index();
                $t->string('fake_reason', 200)->nullable();
                $t->foreignId('fake_marked_by')->nullable();
                $t->timestamp('fake_marked_at')->nullable();
            }
        });
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'app_seen_at')) {
                $t->timestamp('app_seen_at')->nullable();
            }
        });
        if (! Schema::hasTable('visits')) {
            Schema::create('visits', function (Blueprint $t) {
                $t->id();
                $t->string('visitor', 40)->index();       // ব্রাউজারের কুকি (wc_vid) — একই মানুষ বারবার এলে একজনই গোনা হয়
                $t->foreignId('user_id')->nullable()->index();
                $t->string('path', 255);
                $t->string('referrer', 120)->nullable();  // কোন সাইট থেকে এসেছে (শুধু ডোমেইন)
                $t->string('source', 60)->nullable();     // utm_source / facebook / google ...
                $t->string('device', 10)->nullable();     // mobile / tablet / desktop
                $t->string('browser', 30)->nullable();
                $t->string('os', 30)->nullable();
                $t->boolean('in_app')->default(false);
                $t->string('ip_hash', 64)->nullable();
                $t->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('shop_price'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['is_fake', 'fake_reason', 'fake_marked_by', 'fake_marked_at']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('app_seen_at'));
    }
};
