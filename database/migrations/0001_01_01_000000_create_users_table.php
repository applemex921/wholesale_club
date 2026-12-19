<?php

/*
| users টেবিল: তিন ধরনের ইউজার একই টেবিলে, role কলাম দিয়ে আলাদা:
|   super_admin  = কোম্পানি মালিক / মূল অ্যাডমিন
|   shop_manager = প্রতিটি শপের ম্যানেজার
|   shopkeeper   = দোকানদার (কাস্টমার)
| wallet_balance: বর্তমান ওয়ালেট ব্যালেন্স। এটা শুধু WalletService বদলায়,
| প্রতিটি পরিবর্তনের লেজার wallet_transactions টেবিলে থাকে।
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->default(1)->constrained();
            $table->string('role', 20)->default('shopkeeper')->index();
            $table->string('name');
            $table->string('phone', 20)->unique();
            $table->string('email')->nullable()->unique();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('password');
            $table->string('status', 20)->default('pending')->index(); // pending/active/blocked
            $table->decimal('wallet_balance', 14, 2)->default(0);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
