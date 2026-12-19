<?php

/*
| টাকা-পয়সার টেবিল (সব টাকার কলাম DECIMAL(14,2), কখনো float না):
|   wallet_transactions → ওয়ালেট লেজার (প্রতি এন্ট্রিতে balance_after)
|   credit_accounts     → দোকানদারের ক্রেডিট লিমিট ও ব্যবহার
|   credit_transactions → ক্রেডিট লেজার (reserve/release/consume/repay/adjust)
|   installment_plans   → ক্রেডিট অর্ডারের কিস্তি প্ল্যান
|   installments        → প্রতিদিনের কিস্তির রো
|   payments            → SSLCommerz / ম্যানুয়াল পেমেন্ট (tran_id unique = idempotency)
|   vouchers            → ক্রেডিট ভাউচার PDF (immutable, version সহ)
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('type', 10);                    // credit / debit
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_after', 14, 2);
            $table->string('reason', 30);                  // topup / order / refund / admin_adjust
            $table->nullableMorphs('reference');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('credit_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained();
            $table->decimal('credit_limit', 14, 2)->default(0);
            $table->decimal('credit_used', 14, 2)->default(0);
            $table->string('status', 20)->default('active'); // active / blocked
            $table->string('blocked_reason')->nullable();   // overdue / admin
            $table->timestamps();
        });

        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('type', 20);                    // reserve / release / consume / repay / adjust
            $table->decimal('amount', 14, 2);
            $table->decimal('used_after', 14, 2);
            $table->nullableMorphs('reference');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('installment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained();
            $table->foreignId('user_id')->constrained();
            $table->decimal('principal', 14, 2);
            $table->decimal('service_charge', 14, 2)->default(0);
            $table->decimal('total_payable', 14, 2);
            $table->decimal('daily_amount', 14, 2);
            $table->integer('total_installments');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('status', 20)->default('active')->index(); // active/completed/defaulted/cancelled
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('installment_plans')->cascadeOnDelete();
            $table->integer('sequence');
            $table->date('due_date')->index();
            $table->decimal('amount', 14, 2);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('status', 20)->default('pending')->index(); // pending/partial/paid/overdue
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('purpose', 30);                 // wallet_topup / installment / order
            $table->foreignId('plan_id')->nullable()->constrained('installment_plans');
            $table->foreignId('order_id')->nullable()->constrained();
            $table->decimal('amount', 14, 2);
            $table->string('currency', 5)->default('BDT');
            $table->string('gateway', 20);                 // sslcommerz / manual
            $table->string('tran_id')->unique();
            $table->string('val_id')->nullable();
            $table->string('status', 20)->default('initiated')->index(); // initiated/success/failed/cancelled
            $table->string('receipt_no')->nullable();      // ম্যানুয়াল ক্যাশ রিসিপ্ট নং
            $table->json('raw_response')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no')->unique();        // WC-YYYYMM-000123
            $table->foreignId('order_id')->constrained();
            $table->foreignId('plan_id')->nullable()->constrained('installment_plans');
            $table->integer('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->string('pdf_path');
            $table->string('hash', 64);                    // SHA-256
            $table->timestamp('generated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('installments');
        Schema::dropIfExists('installment_plans');
        Schema::dropIfExists('credit_transactions');
        Schema::dropIfExists('credit_accounts');
        Schema::dropIfExists('wallet_transactions');
    }
};
