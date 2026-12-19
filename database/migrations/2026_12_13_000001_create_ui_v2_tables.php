<?php

/*
|--------------------------------------------------------------------------
| UI v2: ভাষা/দেশ, ক্যাটাগরি আইকন, সাপোর্ট টিকেট
|--------------------------------------------------------------------------
| countries.locale  → ওই দেশ বাছাই করলে সাইট কোন ভাষায় দেখাবে (bn / en / hi)
| users.locale      → ইউজার শেষবার কোন ভাষা বেছেছে (লগইনের পর এটা দিয়ে ভাষা ঠিক হয়)
| categories.icon/color → দোকানদারের "ক্যাটাগরি অনুযায়ী কিনুন" কার্ডের আইকন ও রং
| support_tickets / support_messages → দোকানদার ↔ শপ ম্যানেজার/অ্যাডমিন সাপোর্ট চ্যাট
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('countries', function (Blueprint $table) {
            $table->string('locale', 5)->default('en')->after('currency_symbol');
            $table->string('name_local')->nullable()->after('name');
            $table->string('flag', 16)->nullable()->after('locale');
            $table->string('dial_code', 6)->nullable()->after('flag');
        });

        // আগে থেকে থাকা বাংলাদেশ (id=1) → বাংলা
        \Illuminate\Support\Facades\DB::table('countries')->where('code', 'BD')->update(['locale' => 'bn', 'name_local' => 'বাংলাদেশ', 'flag' => '🇧🇩', 'dial_code' => '+880']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('locale', 5)->nullable()->after('status');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('icon', 40)->nullable()->after('slug');
            $table->string('color', 20)->nullable()->after('icon');
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();       // যে দোকানদার টিকেট খুলেছে
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete(); // তার শপ → ওই শপের ম্যানেজার দেখবে
            $table->string('subject');
            $table->string('category', 30)->default('general');  // order / payment / installment / wallet / account / product / general
            $table->string('priority', 10)->default('normal');   // normal / urgent
            $table->string('status', 15)->default('open');       // open / answered / closed
            $table->boolean('staff_unread')->default(true);     // ম্যানেজার/অ্যাডমিন এখনো পড়েনি
            $table->boolean('user_unread')->default(false);     // দোকানদার উত্তর এখনো পড়েনি
            $table->timestamp('last_reply_at')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'status']);
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn(['icon', 'color']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('locale'));
        Schema::table('countries', fn (Blueprint $t) => $t->dropColumn(['locale', 'name_local', 'flag', 'dial_code']));
    }
};
