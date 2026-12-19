<?php

/*
|--------------------------------------------------------------------------
| লোকেশন টেবিল: countries → divisions → districts → upazilas
|--------------------------------------------------------------------------
| Phase 2-ready: countries টেবিলে আপাতত শুধু BD থাকবে (Section 5.2)।
| এই ফাইলের নাম 0001_00_... তাই users টেবিলের আগেই রান হবে
| (users.country_id এর foreign key এর জন্য)।
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 5)->unique();          // BD
            $table->string('currency_code', 5);           // BDT
            $table->string('currency_symbol', 5);         // ৳
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained();
            $table->string('name');
            $table->string('name_bn');
            $table->timestamps();
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained();
            $table->string('name');
            $table->string('name_bn');
            $table->timestamps();
        });

        Schema::create('upazilas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained();
            $table->string('name');
            $table->string('name_bn');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upazilas');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('divisions');
        Schema::dropIfExists('countries');
    }
};
