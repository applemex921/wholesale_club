<?php

/*
| কার্ট ও অর্ডার:
|   cart_items  → দোকানদারের কার্ট (DB ভিত্তিক)
|   orders      → অর্ডার। payment_type: wallet / gateway / credit
|                 status: pending → confirmed → processing → delivered | cancelled
|   order_items → অর্ডারের লাইন; product_name_snapshot রাখা হয় যাতে পরে প্রোডাক্টের
|                 নাম/দাম বদলালেও পুরনো অর্ডার ঠিক থাকে।
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('qty');
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no')->unique();
            $table->foreignId('country_id')->default(1)->constrained();
            $table->foreignId('shopkeeper_id')->constrained('users');
            $table->foreignId('shop_id')->constrained();
            $table->string('payment_type', 20);            // wallet / gateway / credit
            $table->string('payment_status', 20)->default('unpaid'); // unpaid / paid / credit / refunded
            $table->decimal('subtotal', 14, 2);
            $table->decimal('service_charge', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->string('status', 20)->default('pending')->index();
            $table->json('address_snapshot')->nullable();
            $table->string('photo_path')->nullable();      // ক্রেডিট অর্ডারে তোলা ছবি (private)
            $table->string('signature_path')->nullable();  // ডিজিটাল সিগনেচার PNG (private)
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('placed_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('processing_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->string('product_name_snapshot');
            $table->decimal('unit_price', 14, 2);
            $table->integer('qty');
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cart_items');
    }
};
