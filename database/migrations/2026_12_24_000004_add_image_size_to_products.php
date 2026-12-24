<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v6.1: প্রতিটি প্রোডাক্টের ছবির নিজস্ব মাপ (প্রস্থ × উচ্চতা px) আর বসানোর ধরন — খালি থাকলে সাইটের সাধারণ সেটিং */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedSmallInteger('img_w')->nullable()->after('image');
            $table->unsignedSmallInteger('img_h')->nullable()->after('img_w');
            $table->string('img_fit', 10)->nullable()->after('img_h'); // cover = কেটে ঠিক মাপ, contain = পুরো ছবি (চারপাশে সাদা)
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['img_w', 'img_h', 'img_fit']);
        });
    }
};
