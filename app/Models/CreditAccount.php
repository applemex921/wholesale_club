<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** দোকানদারের ক্রেডিট অ্যাকাউন্ট। available = limit − used। */
class CreditAccount extends Model
{
    protected $fillable = ['user_id', 'credit_limit', 'credit_used', 'status', 'blocked_reason'];

    protected $casts = ['credit_limit' => 'decimal:2', 'credit_used' => 'decimal:2'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function available(): string
    {
        return \App\Support\Money::sub($this->credit_limit, $this->credit_used);
    }
}
