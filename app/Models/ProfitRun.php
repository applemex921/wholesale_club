<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** একবারের প্রফিট বিতরণ (একটি পিরিয়ড একবারই — period_key ইউনিক) */
class ProfitRun extends Model
{
    protected $fillable = ['period_key', 'frequency', 'period_start', 'period_end', 'mode', 'rate', 'min_balance', 'users_count', 'total_amount', 'run_by'];

    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'rate' => 'decimal:4', 'min_balance' => 'decimal:2', 'total_amount' => 'decimal:2'];

    public function distributions()
    {
        return $this->hasMany(ProfitDistribution::class);
    }

    public function runner()
    {
        return $this->belongsTo(User::class, 'run_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }
}
