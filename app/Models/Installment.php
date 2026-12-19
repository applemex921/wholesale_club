<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** একদিনের কিস্তি। */
class Installment extends Model
{
    protected $fillable = ['plan_id', 'sequence', 'due_date', 'amount', 'paid_amount', 'status', 'paid_at', 'principal_part', 'charge_part', 'principal_paid', 'waived_at', 'waived_by', 'waive_reason'];

    protected $casts = [
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'waived_at' => 'datetime',
        'principal_part' => 'decimal:2',
        'charge_part' => 'decimal:2',
        'principal_paid' => 'decimal:2',
    ];

    /**
     * v5.0: কিস্তি শুরু হয়েছে কিনা — installment_start = after_delivery হলে অর্ডার ডেলিভারি না হওয়া পর্যন্ত
     * কোনো কিস্তি "বকেয়া" ধরা হয় না, রিমাইন্ডারও যায় না।
     */
    public function scopeStarted($q)
    {
        if (Setting::get('installment_start', 'after_delivery') !== 'after_delivery') {
            return $q;
        }

        return $q->whereHas('plan.order', fn ($o) => $o->where('status', 'delivered'));
    }

    public function plan()
    {
        return $this->belongsTo(InstallmentPlan::class, 'plan_id');
    }

    public function due(): string
    {
        return \App\Support\Money::sub($this->amount, $this->paid_amount);
    }
}
