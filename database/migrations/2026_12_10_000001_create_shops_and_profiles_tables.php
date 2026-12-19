<?php

/*
| shops: এলাকাভিত্তিক শপ (প্রতি উপজেলায় ১–২টা)। manager_user_id = শপ ম্যানেজার।
| shopkeeper_profiles: দোকানদারের ব্যবসার তথ্য, ডকুমেন্ট ও ভেরিফিকেশন।
|   nid_no Laravel encrypted cast দিয়ে এনক্রিপ্ট হয়ে সেভ হয় (তাই text কলাম)।
|   photo_path / nid_photo_path → storage/app/private এ থাকে, public এ না।
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->default(1)->constrained();
            $table->foreignId('upazila_id')->constrained();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->foreignId('manager_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_default')->default(false); // একই উপজেলায় ২টা শপ থাকলে কোনটা ডিফল্ট
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('shopkeeper_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('business_name');
            $table->string('owner_name');
            $table->text('nid_no')->nullable();                 // encrypted
            $table->string('trade_license_no')->nullable();
            $table->string('address')->nullable();
            $table->foreignId('division_id')->nullable()->constrained();
            $table->foreignId('district_id')->nullable()->constrained();
            $table->foreignId('upazila_id')->nullable()->constrained();
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->string('photo_path')->nullable();
            $table->string('nid_photo_path')->nullable();
            $table->string('verification_status', 20)->default('pending')->index(); // pending/approved/rejected
            $table->string('rejection_reason')->nullable();
            $table->boolean('manager_recommended')->default(false); // শপ ম্যানেজারের "ভেরিফাই সুপারিশ"
            $table->decimal('credit_limit', 14, 2)->default(0);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopkeeper_profiles');
        Schema::dropIfExists('shops');
    }
};
