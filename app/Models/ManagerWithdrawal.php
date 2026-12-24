<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** শপ ম্যানেজারের প্রফিট উইথড্র অনুরোধ: pending → paid (TrxID সহ) অথবা rejected (টাকা ব্যালেন্সে ফেরত)। */
class ManagerWithdrawal extends Model
{
    public const METHODS = ['bkash' => 'বিকাশ', 'nagad' => 'নগদ', 'rocket' => 'রকেট', 'bank' => 'ব্যাংক', 'cash' => 'হাতে নগদ'];

    protected $fillable = ['withdrawal_no', 'user_id', 'amount', 'method', 'account_name', 'account_no', 'note', 'status', 'trx_id', 'admin_note', 'processed_by', 'processed_at'];

    protected $casts = ['amount' => 'decimal:2', 'processed_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function methodLabel(): string
    {
        return __(self::METHODS[$this->method] ?? $this->method);
    }
}
