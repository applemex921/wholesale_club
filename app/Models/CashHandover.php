<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** শপ ম্যানেজারের দিনশেষের ক্যাশ জমা (সিস্টেমের হিসাব বনাম আসলে জমা) — PDF v1.1 A9 */
class CashHandover extends Model
{
    protected $fillable = ['shop_id', 'handover_date', 'expected_amount', 'submitted_amount', 'difference', 'submitted_by', 'received_by', 'note', 'status'];

    protected $casts = ['handover_date' => 'date', 'expected_amount' => 'decimal:2', 'submitted_amount' => 'decimal:2', 'difference' => 'decimal:2'];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }
}
