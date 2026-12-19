<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
| v4.0 (Credit-Based E-Commerce স্পেসিফিকেশন):
|   users.supervisor_id / field_area   → ফিল্ড অফিসার কোন ফিল্ড ম্যানেজারের অধীনে, কোন এলাকায়
|   shopkeeper_profiles.credit_verified_* → ফিল্ড যাচাই + অ্যাডমিন অনুমোদনের পরেই ক্রেডিট চালু
|   field_verifications / field_visits → দোকানে গিয়ে যাচাই, লিমিট সুপারিশ, অনুমোদন
|   orders: delivery_charge, cashback, expected_delivery_at, shipped, courier, client_key (ডাবল সাবমিট রোধ)
|   products.delivery_days_cash / delivery_days_credit → প্রোডাক্টভিত্তিক ডেলিভারি সময়
|   cashback_offers (+ product pivot) / cashback_awards
|   profit_runs / profit_distributions → মেইন ব্যালেন্সে প্রফিট
|   wallet_transactions.txn_no / credit_transactions.txn_no → প্রতিটি লেনদেনের ইউনিক আইডি
|   card_gateways: চার্জ ও ডিপোজিট লিমিট
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('supervisor_id')->nullable()->after('role')->constrained('users')->nullOnDelete();
            $table->string('field_area', 150)->nullable()->after('supervisor_id');
        });

        Schema::table('shopkeeper_profiles', function (Blueprint $table) {
            $table->timestamp('credit_verified_at')->nullable();
            $table->foreignId('credit_verified_by')->nullable()->constrained('users')->nullOnDelete();
        });
        // আপগ্রেড: আগে থেকেই অনুমোদিত ও লিমিট পাওয়া দোকানদারদের ক্রেডিট বন্ধ হবে না
        DB::table('shopkeeper_profiles')->where('verification_status', 'approved')->where('credit_limit', '>', 0)
            ->update(['credit_verified_at' => DB::raw('COALESCE(verified_at, CURRENT_TIMESTAMP)')]);

        Schema::create('field_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no', 30)->unique();                         // FV-2026-000123
            $table->foreignId('shopkeeper_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('officer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            // requested → assigned → submitted → reviewed → approved / rejected  (returned = অফিসারকে আবার পাঠানো)
            $table->string('status', 20)->default('requested')->index();
            $table->string('source', 20)->default('admin');                 // shopkeeper (নিজে আবেদন) / admin / field_manager
            $table->decimal('requested_limit', 14, 2)->nullable();
            $table->decimal('recommended_limit', 14, 2)->nullable();
            $table->decimal('approved_limit', 14, 2)->nullable();
            $table->date('due_date')->nullable();                            // কবের মধ্যে ভিজিট করতে হবে
            $table->text('instructions')->nullable();
            $table->string('return_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note')->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('field_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_verification_id')->constrained()->cascadeOnDelete();
            $table->foreignId('officer_id')->constrained('users');
            $table->timestamp('visited_at');
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->unsignedInteger('gps_accuracy')->nullable();             // মিটার
            $table->boolean('shop_exists')->default(false);
            $table->boolean('owner_present')->default(false);
            $table->boolean('nid_matched')->default(false);
            $table->boolean('trade_license_seen')->default(false);
            $table->string('business_type', 100)->nullable();
            $table->string('shop_ownership', 20)->nullable();                // own / rented
            $table->unsignedSmallInteger('years_in_business')->nullable();
            $table->unsignedSmallInteger('employees')->nullable();
            $table->decimal('monthly_sales', 14, 2)->nullable();
            $table->decimal('stock_value', 14, 2)->nullable();
            $table->string('neighbor_reference', 191)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();               // ১–৫ অফিসারের মূল্যায়ন
            $table->decimal('recommended_limit', 14, 2)->nullable();
            $table->string('result', 20);                                    // recommend / not_recommend / revisit
            $table->text('notes')->nullable();
            $table->json('photos')->nullable();                              // private storage এর পাথ
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('delivery_charge', 14, 2)->default(0)->after('service_charge');
            $table->decimal('cashback_amount', 14, 2)->default(0)->after('delivery_charge');
            $table->timestamp('expected_delivery_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->string('courier_name', 100)->nullable();
            $table->string('tracking_no', 100)->nullable();
            $table->string('client_key', 64)->nullable();
            $table->unique(['shopkeeper_id', 'client_key']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedSmallInteger('delivery_days_cash')->nullable();
            $table->unsignedSmallInteger('delivery_days_credit')->nullable();
        });

        Schema::create('cashback_offers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('campaign', 100)->nullable();                     // ক্যাম্পেইনের নাম (যেমন ঈদ অফার)
            $table->string('type', 10);                                      // percent / fixed
            $table->decimal('value', 14, 2);
            $table->decimal('max_cashback', 14, 2)->nullable();              // percent হলে সর্বোচ্চ কত
            $table->decimal('min_purchase', 14, 2)->default(0);
            $table->string('payment_scope', 10)->default('wallet');         // wallet / cash / credit / all
            $table->boolean('all_products')->default(true);
            $table->unsignedInteger('per_user_limit')->nullable();           // একজন কতবার পাবে
            $table->decimal('budget', 14, 2)->nullable();                    // ক্যাম্পেইনের মোট বাজেট
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cashback_offer_product', function (Blueprint $table) {
            $table->foreignId('cashback_offer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['cashback_offer_id', 'product_id']);
        });

        Schema::create('cashback_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cashback_offer_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('order_id')->unique()->constrained();
            $table->decimal('purchase_amount', 14, 2);
            $table->decimal('amount', 14, 2);
            $table->string('status', 15)->default('pending')->index();      // pending / credited / cancelled
            $table->timestamp('credited_at')->nullable();
            $table->timestamps();
        });

        Schema::create('profit_runs', function (Blueprint $table) {
            $table->id();
            $table->string('period_key', 30)->unique();                      // D2026-12-15 / W2026-51 / M2026-12
            $table->string('frequency', 10);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('mode', 15);                                      // percent / per_thousand
            $table->decimal('rate', 10, 4);
            $table->decimal('min_balance', 14, 2)->default(0);
            $table->unsignedInteger('users_count')->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('profit_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profit_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->decimal('basis_balance', 14, 2);
            $table->decimal('amount', 14, 2);
            $table->timestamps();
            $table->unique(['profit_run_id', 'user_id']);
        });

        foreach (['wallet_transactions', 'credit_transactions'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->string('txn_no', 30)->nullable()->unique()->after('id');
            });
            // পুরনো লেনদেনেও ইউনিক আইডি
            DB::table($t)->whereNull('txn_no')->orderBy('id')->get(['id', 'created_at'])->each(function ($r) use ($t) {
                DB::table($t)->where('id', $r->id)->update(['txn_no' => ($t === 'wallet_transactions' ? 'WT' : 'CT') . date('ymd', strtotime($r->created_at ?? 'now')) . strtoupper(Str::random(8))]);
            });
        }

        Schema::table('card_gateways', function (Blueprint $table) {
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->decimal('fee_fixed', 10, 2)->default(0);
            $table->decimal('min_amount', 14, 2)->nullable();
            $table->decimal('max_amount', 14, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('card_gateways', fn (Blueprint $t) => $t->dropColumn(['fee_percent', 'fee_fixed', 'min_amount', 'max_amount']));
        foreach (['wallet_transactions', 'credit_transactions'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropUnique(['txn_no']);
                $table->dropColumn('txn_no');
            });
        }
        Schema::dropIfExists('profit_distributions');
        Schema::dropIfExists('profit_runs');
        Schema::dropIfExists('cashback_awards');
        Schema::dropIfExists('cashback_offer_product');
        Schema::dropIfExists('cashback_offers');
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['delivery_days_cash', 'delivery_days_credit']));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['shopkeeper_id', 'client_key']);
            $table->dropColumn(['delivery_charge', 'cashback_amount', 'expected_delivery_at', 'shipped_at', 'courier_name', 'tracking_no', 'client_key']);
        });
        Schema::dropIfExists('field_visits');
        Schema::dropIfExists('field_verifications');
        Schema::table('shopkeeper_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('credit_verified_by');
            $table->dropColumn('credit_verified_at');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supervisor_id');
            $table->dropColumn('field_area');
        });
    }
};
