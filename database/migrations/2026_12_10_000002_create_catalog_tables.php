<?php

/*
| ক্যাটালগ ও ইনভেন্টরি:
|   categories      → প্রোডাক্ট ক্যাটাগরি (parent_id দিয়ে সাব-ক্যাটাগরি)
|   products        → প্রোডাক্ট (দাম সবার জন্য এক)
|   shop_stocks     → কোন শপে কোন প্রোডাক্ট কতটা আছে (shop_id+product_id unique)
|   stock_movements → স্টকের প্রতিটি পরিবর্তনের লগ (in/out/adjust)
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->default(1)->constrained();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->default(1)->constrained();
            $table->foreignId('category_id')->constrained();
            $table->string('name');
            $table->string('sku')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();          // storage/app/public/products (পাবলিক ছবি)
            $table->decimal('price', 14, 2);
            $table->string('unit', 30)->default('pcs');   // pcs, kg, box, carton ...
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('shop_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->timestamps();
            $table->unique(['shop_id', 'product_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_stock_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);                    // in / out / adjust
            $table->integer('qty');                        // adjust হলে +/− হতে পারে
            $table->integer('balance_after');
            $table->nullableMorphs('reference');           // reference_type, reference_id (যেমন Order)
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('shop_stocks');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
