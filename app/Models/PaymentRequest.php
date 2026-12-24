<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * দোকানদারের জমা দেওয়া ম্যানুয়াল পেমেন্ট প্রুফ (TrxID + প্রেরকের নম্বর + স্ক্রিনশট/PDF)।
 * purpose: order (অর্ডারের টাকা) / wallet_topup / installment
 * status: pending → approved (তখন আসল Payment রো তৈরি হয় ও টাকা যোগ হয়) বা rejected
 */
class PaymentRequest extends Model
{
    protected $fillable = ['user_id', 'purpose', 'order_id', 'plan_id', 'payment_method_id', 'amount', 'trx_id', 'sender_number', 'proof_path',
        'status', 'reviewed_by', 'reviewed_at', 'reject_reason', 'payment_id'];

    protected $casts = ['amount' => 'decimal:2', 'reviewed_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function plan()
    {
        return $this->belongsTo(InstallmentPlan::class, 'plan_id');
    }

    public function method()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}
