<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ক্রেডিট অর্ডারের কিস্তি প্ল্যান। */
class InstallmentPlan extends Model
{
    protected $fillable = [
        'order_id', 'user_id', 'principal', 'service_charge', 'total_payable', 'daily_amount', 'total_installments',
        'start_date', 'end_date', 'paid_amount', 'status', 'completed_at',
        'rounding_adjustment', 'settled_early_at', 'rescheduled_count', 'defaulted_at',
        'tenor_days', 'charge_percent', 'reward_percent',
    ];

    protected $casts = [
        'principal' => 'decimal:2',
        'service_charge' => 'decimal:2',
        'total_payable' => 'decimal:2',
        'daily_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'completed_at' => 'datetime',
        'settled_early_at' => 'datetime',
        'defaulted_at' => 'datetime',
        'rounding_adjustment' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function installments()
    {
        return $this->hasMany(Installment::class, 'plan_id')->orderBy('sequence');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'plan_id');
    }

    public function remaining(): string
    {
        // মওকুফ (waived) কিস্তি বাদে সব অপরিশোধিত কিস্তির বাকি
        $waived = $this->installments()->where('status', 'waived')->get()
            ->sum(fn ($i) => \App\Support\Money::toPaisa($i->amount) - \App\Support\Money::toPaisa($i->paid_amount));

        return \App\Support\Money::fromPaisa(max(0, \App\Support\Money::toPaisa($this->total_payable) - \App\Support\Money::toPaisa($this->paid_amount) - $waived));
    }

    public function notes()
    {
        return $this->hasMany(CollectionNote::class, 'plan_id')->latest();
    }

    public function paymentRequests()
    {
        return $this->hasMany(PaymentRequest::class, 'plan_id');
    }
}
