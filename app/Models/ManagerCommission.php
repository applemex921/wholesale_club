<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** শপ ম্যানেজারের এক মাসের বিক্রি ও তার উপর প্রফিট (কমিশন)। একজনের একই মাস দুবার হয় না। */
class ManagerCommission extends Model
{
    protected $fillable = ['user_id', 'shop_id', 'period_key', 'period_start', 'period_end', 'orders_count', 'sales_amount', 'rate', 'bonus', 'amount', 'created_by'];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'sales_amount' => 'decimal:2',
        'rate' => 'decimal:3',
        'bonus' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }
}
