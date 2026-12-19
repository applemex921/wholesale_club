<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| v4.1 — শপ ম্যানেজারের প্রোডাক্ট/ক্রয় হিসাব, বিক্রির উপর ম্যানেজারের প্রফিট (কমিশন) ও উইথড্র,
|        দোকানদারভিত্তিক আলাদা ওয়ালেট প্রফিট রেট।
|   products.created_by / products.shop_id / products.cost_price → কে প্রোডাক্ট যোগ করেছে, কোন শপের, শেষ কেনা দাম
|   stock_movements.unit_cost / supplier / invoice_no             → কোন প্রোডাক্ট কত দিয়ে কার কাছ থেকে কেনা হলো
|   shopkeeper_profiles.profit_rate                               → এই দোকানদারের আলাদা প্রফিট রেট (ফাঁকা = সাধারণ রেট)
|   profit_distributions.rate                                     → বিতরণের সময় কোন রেটে দেওয়া হয়েছিল
|   users.commission_rate                                         → এই ম্যানেজারের আলাদা কমিশন % (ফাঁকা = ধাপ অনুযায়ী)
|   manager_commissions                                           → প্রতি মাসে ম্যানেজার কত বিক্রি করলো, কত প্রফিট পেলো
|   manager_withdrawals                                           → ম্যানেজারের উইথড্র অনুরোধ ও পরিশোধ
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('cost_price', 14, 2)->nullable();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('unit_cost', 14, 2)->nullable();
            $table->string('supplier', 150)->nullable();
            $table->string('invoice_no', 80)->nullable();
        });

        Schema::table('shopkeeper_profiles', function (Blueprint $table) {
            $table->decimal('profit_rate', 10, 4)->nullable();
        });

        Schema::table('profit_distributions', function (Blueprint $table) {
            $table->decimal('rate', 10, 4)->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->decimal('commission_rate', 6, 3)->nullable();
        });

        Schema::create('manager_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->string('period_key', 10);                 // 2026-12
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('orders_count')->default(0);
            $table->decimal('sales_amount', 14, 2)->default(0);
            $table->decimal('rate', 6, 3)->default(0);       // %
            $table->decimal('bonus', 14, 2)->default(0);     // ধাপের ফিক্সড বোনাস
            $table->decimal('amount', 14, 2)->default(0);    // মোট প্রফিট
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'period_key']);
        });

        Schema::create('manager_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->string('withdrawal_no', 30)->unique();
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('amount', 14, 2);
            $table->string('method', 20);                     // bkash / nagad / rocket / bank / cash
            $table->string('account_name', 120)->nullable();
            $table->string('account_no', 80)->nullable();
            $table->string('note', 300)->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending / paid / rejected
            $table->string('trx_id', 80)->nullable();
            $table->string('admin_note', 300)->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manager_withdrawals');
        Schema::dropIfExists('manager_commissions');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('commission_rate'));
        Schema::table('profit_distributions', fn (Blueprint $t) => $t->dropColumn('rate'));
        Schema::table('shopkeeper_profiles', fn (Blueprint $t) => $t->dropColumn('profit_rate'));
        Schema::table('stock_movements', fn (Blueprint $t) => $t->dropColumn(['unit_cost', 'supplier', 'invoice_no']));
        Schema::table('products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('created_by');
            $t->dropConstrainedForeignId('shop_id');
            $t->dropColumn('cost_price');
        });
    }
};
