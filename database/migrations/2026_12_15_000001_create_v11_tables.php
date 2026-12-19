<?php

/*
| v1.1 আপডেট (নতুন PDF + ফাহিমের নতুন চাহিদা):
|   - ব্যানার স্লাইডার, কুপন, পেমেন্ট মেথড (বিকাশ/নগদ/রকেট/ব্যাংক কার্ড) ও ম্যানুয়াল পেমেন্ট প্রুফ
|   - PDF v1.1 সেকশন 5.3-এর নতুন টেবিল: order_status_histories, ipn_logs, sequences, cash_handovers,
|     collection_notes, login_logs, notices
|   - পুরনো টেবিলে নতুন কলাম (স্টক রিজার্ভ, ডেলিভারি OTP, সম্মতির প্রমাণ, জামিনদার, ভাউচার ভার্সন ইত্যাদি)
| পুরনো ডাটা মোছে না: `php artisan migrate` চালালেই হবে।
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            $table->string('image_path')->nullable();          // storage/app/public/banners
            $table->string('link_url')->nullable();
            $table->string('button_text', 60)->nullable();
            $table->string('audience', 20)->default('all');    // all / shopkeeper / shop_manager
            $table->string('theme', 20)->default('violet');    // ছবি না থাকলে কোন রঙের গ্রেডিয়েন্ট
            $table->integer('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('description')->nullable();
            $table->string('type', 10)->default('fixed');      // fixed / percent
            $table->decimal('value', 14, 2);
            $table->decimal('min_order', 14, 2)->default(0);
            $table->decimal('max_discount', 14, 2)->nullable(); // percent হলে সর্বোচ্চ ছাড়
            $table->unsignedInteger('usage_limit')->default(1); // ডিফল্ট: পুরো সিস্টেমে মাত্র একবার
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20)->default('mobile');     // mobile (বিকাশ/নগদ/রকেট) / bank (ব্যাংক/কার্ড)
            $table->string('provider', 30);                    // bkash / nagad / rocket / upay / bank / card / other
            $table->string('name');                            // যেমন "বিকাশ (মার্চেন্ট)" বা "ডাচ-বাংলা ব্যাংক"
            $table->string('account_name')->nullable();
            $table->string('account_number', 60);
            $table->string('account_type', 30)->nullable();    // personal / merchant / agent / savings / current
            $table->string('bank_name')->nullable();
            $table->string('branch')->nullable();
            $table->string('routing_no', 30)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('image_path')->nullable();          // কার্ড/QR এর ছবি
            $table->text('instructions')->nullable();
            $table->boolean('require_proof')->default(false);  // প্রুফ ফাইল বাধ্যতামূলক কিনা
            $table->integer('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payment_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('purpose', 30);                     // order / wallet_topup / installment
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('installment_plans')->nullOnDelete();
            $table->foreignId('payment_method_id')->constrained();
            $table->decimal('amount', 14, 2);
            $table->string('trx_id', 60);
            $table->string('sender_number', 40)->nullable();
            $table->string('proof_path')->nullable();          // private storage
            $table->string('status', 20)->default('pending')->index(); // pending / approved / rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['payment_method_id', 'trx_id']);  // একই TrxID দুবার জমা নয়
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('ipn_logs', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20)->default('sslcommerz');
            $table->string('tran_id')->nullable()->index();
            $table->json('payload')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('validation_result', 40)->nullable();
            $table->boolean('processed')->default(false);
            $table->string('error')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sequences', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30);
            $table->string('period', 10);
            $table->unsignedBigInteger('last_value')->default(0);
            $table->unique(['name', 'period']);
        });

        Schema::create('cash_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained();
            $table->date('handover_date');
            $table->decimal('expected_amount', 14, 2);
            $table->decimal('submitted_amount', 14, 2);
            $table->decimal('difference', 14, 2);
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->string('status', 20)->default('submitted'); // submitted / verified / disputed
            $table->timestamps();
            $table->unique(['shop_id', 'handover_date']);
        });

        Schema::create('collection_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();       // কোন দোকানদার
            $table->foreignId('plan_id')->nullable()->constrained('installment_plans')->nullOnDelete();
            $table->text('note');
            $table->date('promised_date')->nullable();
            $table->string('outcome', 20)->default('called'); // called / visited / promised / unreachable
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('login_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20)->nullable();
            $table->string('guard', 20)->default('shopkeeper');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->boolean('success')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('audience', 20)->default('all');    // all / shopkeeper / shop_manager
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->string('level', 20)->default('info');      // info / success / warning / danger
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('discount', 14, 2)->default(0)->after('subtotal');
            $table->foreignId('coupon_id')->nullable()->after('discount')->constrained()->nullOnDelete();
            $table->string('coupon_code', 40)->nullable()->after('coupon_id');
            $table->decimal('down_payment', 14, 2)->default(0)->after('total');
            $table->string('note', 500)->nullable();
            $table->timestamp('payment_expires_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('placed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('consent_at')->nullable();
            $table->string('consent_ip', 45)->nullable();
            $table->string('consent_user_agent')->nullable();
            $table->string('terms_version', 20)->nullable();
            $table->string('photo_hash', 64)->nullable();
            $table->string('signature_hash', 64)->nullable();
            $table->string('delivery_otp_hash')->nullable();
            $table->timestamp('delivery_otp_sent_at')->nullable();
            $table->timestamp('delivery_otp_verified_at')->nullable();
            $table->string('delivery_override_reason')->nullable();
        });

        Schema::table('shop_stocks', function (Blueprint $table) {
            $table->integer('reserved_qty')->default(0)->after('quantity');
            $table->integer('low_stock_threshold')->nullable()->after('reserved_qty');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('min_order_qty')->default(1)->after('unit');
            $table->unsignedInteger('qty_step')->default(1)->after('min_order_qty');
            $table->decimal('compare_price', 14, 2)->nullable()->after('price'); // আগের দাম (ছাড় দেখাতে)
        });

        Schema::table('shopkeeper_profiles', function (Blueprint $table) {
            $table->string('nid_hash', 64)->nullable()->unique();
            $table->string('alt_phone', 20)->nullable();
            $table->string('guarantor_name')->nullable();
            $table->string('guarantor_phone', 20)->nullable();
            $table->string('guarantor_relation', 60)->nullable();
            $table->string('reference_name')->nullable();
            $table->string('reference_phone', 20)->nullable();
            $table->string('shop_photo_path')->nullable();
            $table->decimal('shop_lat', 10, 7)->nullable();
            $table->decimal('shop_lng', 10, 7)->nullable();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->string('terms_version', 20)->nullable();
        });

        Schema::table('installment_plans', function (Blueprint $table) {
            $table->decimal('rounding_adjustment', 14, 2)->default(0);
            $table->timestamp('settled_early_at')->nullable();
            $table->unsignedInteger('rescheduled_count')->default(0);
            $table->timestamp('defaulted_at')->nullable();
        });

        Schema::table('installments', function (Blueprint $table) {
            $table->decimal('principal_part', 14, 2)->default(0);
            $table->decimal('charge_part', 14, 2)->default(0);
            $table->decimal('principal_paid', 14, 2)->default(0);
            $table->timestamp('waived_at')->nullable();
            $table->foreignId('waived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('waive_reason')->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable();
            $table->decimal('gateway_fee', 14, 2)->default(0);
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reversed_of_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->string('reverse_reason')->nullable();
            $table->string('reversal_status', 20)->nullable();  // requested / approved / rejected
            $table->foreignId('reversal_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->foreignId('supersedes_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('verify_token', 20)->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('failed_login_count')->default(0);
            $table->timestamp('locked_until')->nullable();
        });

        Schema::table('sms_logs', function (Blueprint $table) {
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('provider_message_id')->nullable();
            $table->timestamp('delivered_at')->nullable();
        });

        Schema::table('otp_codes', function (Blueprint $table) {
            $table->string('ip', 45)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('otp_codes', fn (Blueprint $t) => $t->dropColumn('ip'));
        Schema::table('sms_logs', fn (Blueprint $t) => $t->dropColumn(['attempts', 'provider_message_id', 'delivered_at']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['failed_login_count', 'locked_until']));
        Schema::table('vouchers', function (Blueprint $t) {
            $t->dropConstrainedForeignId('supersedes_id');
            $t->dropColumn(['void_reason', 'voided_at', 'verify_token']);
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('shop_id');
            $t->dropConstrainedForeignId('reversed_of_id');
            $t->dropConstrainedForeignId('reversal_requested_by');
            $t->dropConstrainedForeignId('payment_method_id');
            $t->dropColumn(['expires_at', 'gateway_fee', 'reverse_reason', 'reversal_status']);
        });
        Schema::table('installments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('waived_by');
            $t->dropColumn(['principal_part', 'charge_part', 'principal_paid', 'waived_at', 'waive_reason']);
        });
        Schema::table('installment_plans', fn (Blueprint $t) => $t->dropColumn(['rounding_adjustment', 'settled_early_at', 'rescheduled_count', 'defaulted_at']));
        Schema::table('shopkeeper_profiles', function (Blueprint $t) {
            $t->dropConstrainedForeignId('registered_by');
            $t->dropUnique(['nid_hash']);
            $t->dropColumn(['nid_hash', 'alt_phone', 'guarantor_name', 'guarantor_phone', 'guarantor_relation', 'reference_name',
                'reference_phone', 'shop_photo_path', 'shop_lat', 'shop_lng', 'terms_accepted_at', 'terms_version']);
        });
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['min_order_qty', 'qty_step', 'compare_price']));
        Schema::table('shop_stocks', fn (Blueprint $t) => $t->dropColumn(['reserved_qty', 'low_stock_threshold']));
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('coupon_id');
            $t->dropConstrainedForeignId('cancelled_by');
            $t->dropConstrainedForeignId('placed_by');
            $t->dropColumn(['discount', 'coupon_code', 'down_payment', 'note', 'payment_expires_at', 'consent_at', 'consent_ip',
                'consent_user_agent', 'terms_version', 'photo_hash', 'signature_hash', 'delivery_otp_hash', 'delivery_otp_sent_at',
                'delivery_otp_verified_at', 'delivery_override_reason']);
        });
        foreach (['notices', 'login_logs', 'collection_notes', 'cash_handovers', 'sequences', 'ipn_logs', 'order_status_histories',
            'payment_requests', 'payment_methods', 'coupons', 'banners'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
