<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| v5.0 — এলাকাভিত্তিক সবকিছু, সাপ্লায়ার, ডেলিভারি ম্যান, জোনাল ম্যানেজার, রিওয়ার্ড, লোন মেয়াদ, ইনভয়েস + এগ্রিমেন্ট
|   area_targets            → কোন ব্যানার/অফার/কুপন/নোটিশ/প্রোডাক্ট কোন জেলা/থানা/শপের জন্য (area_scope = custom হলে)
|   *.area_scope            → all (সারা বাংলাদেশ) / custom (নির্দিষ্ট এলাকা)
|   banners.placement       → dashboard / home / both
|   products.supplier_id, supplier_price → কোন সাপ্লায়ার মালটা দেয়, তাকে কত দিতে হবে
|   suppliers, supplier_accounts, supply_orders, supply_order_items, supplier_payouts → সাপ্লায়ার প্যানেল ও পেমেন্ট
|   users.district_id / upazila_id → জোনাল ম্যানেজারের জেলা, ফিল্ড অফিসার/ডেলিভারি ম্যানের থানা
|   users.reward_balance + reward_transactions → রিওয়ার্ড ব্যালেন্স
|   orders.delivery_man_id ... → ডেলিভারি ম্যান ও ডেলিভারি স্ট্যাটাস
|   installment_plans.tenor_days / charge_percent / reward_percent → ১০/২০/৩০ দিনের লোন
|   vouchers.kind           → invoice (সব অর্ডার) / agreement (ক্রেডিট: সেলফি + সিগনেচার)
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('area_targets', function (Blueprint $table) {
            $table->id();
            $table->morphs('targetable');
            $table->foreignId('district_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('upazila_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->index(['district_id', 'targetable_type']);
        });

        foreach (['banners', 'cashback_offers', 'coupons', 'notices', 'products'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->string('area_scope', 10)->default('all');
            });
        }
        Schema::table('banners', function (Blueprint $table) {
            $table->string('placement', 12)->default('dashboard');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('upazila_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('reward_balance', 14, 2)->default(0);
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained();
            $table->string('business_name', 150);
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('upazila_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();   // আমাদের নিজস্ব দোকান হলে
            $table->string('address', 300)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('supplier_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                  // bank / bkash / nagad / rocket
            $table->string('account_name', 120);
            $table->string('account_no', 80);
            $table->string('bank_name', 120)->nullable();
            $table->string('branch', 120)->nullable();
            $table->string('routing_no', 30)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('supplier_price', 14, 2)->nullable();
        });

        Schema::create('supplier_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('payout_no', 30)->unique();
            $table->foreignId('supplier_id')->constrained();
            $table->decimal('amount', 14, 2);
            $table->string('source', 10)->default('daily');      // daily (প্রতিদিনের হিসাব) / request (সাপ্লায়ারের উইথড্র)
            $table->date('period_date')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending / paid / rejected
            $table->foreignId('supplier_account_id')->nullable()->constrained()->nullOnDelete();
            $table->json('account_snapshot')->nullable();
            $table->string('trx_id', 80)->nullable();
            $table->string('admin_note', 300)->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('delivery_man_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->string('delivery_note', 300)->nullable();
        });

        Schema::create('supply_orders', function (Blueprint $table) {
            $table->id();
            $table->string('supply_no', 30)->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained();
            $table->string('status', 20)->default('new')->index(); // new / accepted / ready / handed_over / delivered / cancelled
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('handed_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->foreignId('payout_id')->nullable()->constrained('supplier_payouts')->nullOnDelete();
            $table->timestamps();
            $table->unique(['order_id', 'supplier_id']);
        });

        Schema::create('supply_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supply_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->string('product_name', 190);
            $table->integer('qty');
            $table->decimal('unit_price', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('reward_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('txn_no', 30)->unique();
            $table->foreignId('user_id')->constrained();
            $table->string('type', 10);                   // credit / debit
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_after', 14, 2);
            $table->string('source', 20);                 // hold / purchase / early_installment / cashback / convert / admin
            $table->nullableMorphs('reference');
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'source']);
        });

        Schema::table('installment_plans', function (Blueprint $table) {
            $table->unsignedSmallInteger('tenor_days')->nullable();
            $table->decimal('charge_percent', 6, 3)->nullable();
            $table->decimal('reward_percent', 6, 3)->nullable();
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->string('kind', 12)->default('invoice')->index();
        });
        // আগের ক্রেডিট অর্ডারের ভাউচারগুলো আসলে এগ্রিমেন্ট (ছবি + সিগনেচারসহ)
        DB::table('vouchers')->whereIn('order_id', DB::table('orders')->where('payment_type', 'credit')->select('id'))->update(['kind' => 'agreement']);
    }

    public function down(): void
    {
        Schema::table('vouchers', fn (Blueprint $t) => $t->dropColumn('kind'));
        Schema::table('installment_plans', fn (Blueprint $t) => $t->dropColumn(['tenor_days', 'charge_percent', 'reward_percent']));
        Schema::dropIfExists('reward_transactions');
        Schema::dropIfExists('supply_order_items');
        Schema::dropIfExists('supply_orders');
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('delivery_man_id');
            $t->dropColumn(['assigned_at', 'picked_up_at', 'delivery_note']);
        });
        Schema::dropIfExists('supplier_payouts');
        Schema::table('products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('supplier_id');
            $t->dropColumn('supplier_price');
        });
        Schema::dropIfExists('supplier_accounts');
        Schema::dropIfExists('suppliers');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('district_id');
            $t->dropConstrainedForeignId('upazila_id');
            $t->dropColumn('reward_balance');
        });
        Schema::table('banners', fn (Blueprint $t) => $t->dropColumn('placement'));
        foreach (['banners', 'cashback_offers', 'coupons', 'notices', 'products'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('area_scope'));
        }
        Schema::dropIfExists('area_targets');
    }
};
