<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ওয়ালেট লেজারের একটি এন্ট্রি। কখনো এডিট/ডিলিট করা হয় না। */
class WalletTransaction extends Model
{
    protected $fillable = ['txn_no', 'user_id', 'type', 'amount', 'balance_after', 'reason', 'reference_type', 'reference_id', 'note', 'created_by'];

    /** প্রতিটি লেনদেনের ইউনিক আইডি (যেমন WT261215K7Q2M9XA) — স্টেটমেন্ট/রিপোর্টে দেখায় */
    protected static function booted(): void
    {
        static::creating(function (self $t) {
            $t->txn_no ??= 'WT' . now()->format('ymd') . strtoupper(\Illuminate\Support\Str::random(8));
        });
    }

    protected $casts = ['amount' => 'decimal:2', 'balance_after' => 'decimal:2'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function reference()
    {
        return $this->morphTo();
    }
}
