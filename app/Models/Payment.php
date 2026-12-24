<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** একটি পেমেন্ট: gateway = sslcommerz / bkash / nagad / aamarpay / shurjopay / paystation / card (ব্যাংক MPGS) / manual / wallet */
class Payment extends Model
{
    protected $fillable = [
        'user_id', 'purpose', 'plan_id', 'order_id', 'amount', 'currency', 'gateway', 'tran_id', 'val_id', 'status',
        'receipt_no', 'raw_response', 'note', 'collected_by', 'paid_at',
        'expires_at', 'gateway_fee', 'shop_id', 'reversed_of_id', 'reverse_reason', 'reversal_status', 'reversal_requested_by', 'payment_method_id', 'card_gateway_id', 'gateway_ref',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'raw_response' => 'array',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
        'gateway_fee' => 'decimal:2',
    ];

    public function cardGateway()
    {
        return $this->belongsTo(CardGateway::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function plan()
    {
        return $this->belongsTo(InstallmentPlan::class, 'plan_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function collector()
    {
        return $this->belongsTo(User::class, 'collected_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function method()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function reversalRequester()
    {
        return $this->belongsTo(User::class, 'reversal_requested_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }
}
