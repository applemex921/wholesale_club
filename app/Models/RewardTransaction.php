<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** রিওয়ার্ড ব্যালেন্সের লেজার (users.reward_balance)। */
class RewardTransaction extends Model
{
    public const SOURCES = [
        'hold' => 'মেইন ব্যালেন্সে টাকা রাখার রিওয়ার্ড',
        'purchase' => 'কেনাকাটার রিওয়ার্ড',
        'early_installment' => 'আগাম কিস্তি পরিশোধের রিওয়ার্ড',
        'cashback' => 'ক্যাশব্যাক অফার',
        'convert' => 'মেইন ব্যালেন্সে ট্রান্সফার',
        'admin' => 'অ্যাডমিন সমন্বয়',
        'reversal' => 'রিওয়ার্ড ফেরত',
        'order' => 'রিওয়ার্ড ব্যালেন্স দিয়ে কেনাকাটা',
        'refund' => 'অর্ডার বাতিল: রিওয়ার্ড ফেরত',
    ];

    protected $fillable = ['txn_no', 'user_id', 'type', 'amount', 'balance_after', 'source', 'reference_type', 'reference_id', 'note'];

    protected $casts = ['amount' => 'decimal:2', 'balance_after' => 'decimal:2'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function sourceLabel(): string
    {
        return __(self::SOURCES[$this->source] ?? $this->source);
    }
}
