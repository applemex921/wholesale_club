<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** অর্ডারে পাওয়া ক্যাশব্যাক: pending (ডেলিভারি/পরিশোধের অপেক্ষায়) → credited (ওয়ালেটে জমা) / cancelled */
class CashbackAward extends Model
{
    protected $fillable = ['cashback_offer_id', 'user_id', 'order_id', 'purchase_amount', 'amount', 'status', 'credited_at'];

    protected $casts = ['purchase_amount' => 'decimal:2', 'amount' => 'decimal:2', 'credited_at' => 'datetime'];

    public function offer()
    {
        return $this->belongsTo(CashbackOffer::class, 'cashback_offer_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
