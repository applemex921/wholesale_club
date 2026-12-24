<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** একজন দোকানদার একটি পিরিয়ডে কত প্রফিট পেল */
class ProfitDistribution extends Model
{
    protected $fillable = ['profit_run_id', 'user_id', 'basis_balance', 'amount', 'rate'];

    protected $casts = ['basis_balance' => 'decimal:2', 'amount' => 'decimal:2'];

    public function run()
    {
        return $this->belongsTo(ProfitRun::class, 'profit_run_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }
}
