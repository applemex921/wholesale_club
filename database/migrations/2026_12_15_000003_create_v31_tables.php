<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| v3.1:
|   products.discount_percent → সুপার অ্যাডমিন প্রোডাক্টে কত % ছাড় দেবেন (দোকানদার ছাড়ের পরের দামে কেনে)
|   product_images            → একটা প্রোডাক্টে যত খুশি ছবি (প্রথমটা মূল ছবি)
|   card_gateways             → ব্যাংকের কার্ড গেটওয়ে (Mastercard Gateway / MPGS — EBL, City, BRAC, Prime, MTB ইত্যাদি), যত খুশি
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('discount_percent', 5, 2)->default(0)->after('compare_price');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        // পুরনো একক ছবি → product_images এ প্রথম ছবি হিসেবে
        $now = now();
        foreach (\Illuminate\Support\Facades\DB::table('products')->whereNotNull('image')->where('image', '!=', '')->get(['id', 'image']) as $p) {
            \Illuminate\Support\Facades\DB::table('product_images')->insert(['product_id' => $p->id, 'path' => $p->image, 'sort' => 0, 'created_at' => $now, 'updated_at' => $now]);
        }

        Schema::create('card_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name');                        // যেমন Eastern Bank PLC (EBL)
            $table->string('display_name')->nullable();         // চেকআউটে যা দেখাবে, যেমন "Visa / Mastercard (EBL)"
            $table->string('provider', 20)->default('mpgs');    // mpgs = Mastercard Payment Gateway Services
            $table->string('base_url');                         // ব্যাংক যে গেটওয়ে URL দেবে, যেমন https://ap-gateway.mastercard.com
            $table->string('merchant_id', 100);
            $table->text('api_password');                       // এনক্রিপ্ট করে রাখা
            $table->unsignedSmallInteger('api_version')->default(72);
            $table->string('operation', 20)->default('PURCHASE'); // PURCHASE / AUTHORIZE / PAY
            $table->string('merchant_name')->nullable();
            $table->string('logo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('card_gateway_id')->nullable()->after('gateway')->constrained()->nullOnDelete();
            $table->string('gateway_ref', 191)->nullable()->after('val_id')->index(); // Nagad paymentRefId / shurjoPay sp_order_id / MPGS successIndicator
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('card_gateway_id');
            $table->dropColumn('gateway_ref');
        });
        Schema::dropIfExists('card_gateways');
        Schema::dropIfExists('product_images');
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('discount_percent'));
    }
};
