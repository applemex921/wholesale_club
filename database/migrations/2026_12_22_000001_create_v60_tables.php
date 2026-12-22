<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v6.0 — সাধারণ কাস্টমার + NID যাচাই (ক্রেডিট/কিস্তির আগে)
 *   users.account_type          : shop (দোকানদার, ডিফল্ট) / customer (সাধারণ কাস্টমার) — দুজনেরই role = shopkeeper (কেনার প্যানেল)
 *   products.audience           : all (সবাই) / shop (শুধু দোকানদার) / customer (শুধু সাধারণ কাস্টমার)
 *   products.customer_price     : সাধারণ কাস্টমারের দাম (ফাঁকা = দোকানদারের দামই)
 *   shopkeeper_profiles.nid_verified_at / nid_back_path : NID অনুমোদিত হওয়ার সময় / NID এর পেছনের ছবি
 *   kyc_requests                : ক্রেডিট/কিস্তির জন্য NID জমা → অ্যাডমিন অনুমোদন
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'account_type')) {
                $t->string('account_type', 20)->default('shop')->index();
            }
        });
        Schema::table('products', function (Blueprint $t) {
            if (! Schema::hasColumn('products', 'audience')) {
                $t->string('audience', 10)->default('all')->index();
            }
            if (! Schema::hasColumn('products', 'customer_price')) {
                $t->decimal('customer_price', 12, 2)->nullable();
            }
        });
        Schema::table('shopkeeper_profiles', function (Blueprint $t) {
            if (! Schema::hasColumn('shopkeeper_profiles', 'nid_verified_at')) {
                $t->timestamp('nid_verified_at')->nullable();
            }
            if (! Schema::hasColumn('shopkeeper_profiles', 'nid_back_path')) {
                $t->string('nid_back_path')->nullable();
            }
        });
        if (! Schema::hasTable('kyc_requests')) {
            Schema::create('kyc_requests', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->text('nid_no'); // এনক্রিপ্ট করা
                $t->string('nid_hash', 64)->nullable()->index();
                $t->string('nid_front_path');
                $t->string('nid_back_path')->nullable();
                $t->string('selfie_path')->nullable();
                $t->decimal('requested_limit', 12, 2)->nullable();
                $t->string('status', 20)->default('pending')->index(); // pending / approved / rejected
                $t->decimal('approved_limit', 12, 2)->nullable();
                $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('decided_at')->nullable();
                $t->string('note', 500)->nullable();
                $t->timestamps();
            });
        }
        // আগে রেজিস্ট্রেশনের সময় NID দিয়ে অনুমোদিত দোকানদারদের NID যাচাই হয়ে গেছে ধরা হয় (তাদের ক্রেডিট বন্ধ হবে না)
        DB::table('shopkeeper_profiles')->whereNull('nid_verified_at')->where('verification_status', 'approved')->whereNotNull('nid_no')
            ->update(['nid_verified_at' => DB::raw('COALESCE(verified_at, updated_at)')]);
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_requests');
        Schema::table('shopkeeper_profiles', fn (Blueprint $t) => $t->dropColumn(['nid_verified_at', 'nid_back_path']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['audience', 'customer_price']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('account_type'));
    }
};
