<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * কাস্টমারের অর্ডার থেকে সাপ্লায়ারের কাছে যাওয়া সাপ্লাই অর্ডার।
 * new → accepted → ready → handed_over (ডেলিভারি ম্যানকে দিয়েছে) → delivered (টাকা পেন্ডিং ট্রান্সফারে) / cancelled
 */
class SupplyOrder extends Model
{
    public const STATUSES = [
        'new' => 'নতুন',
        'accepted' => 'গ্রহণ করেছে',
        'ready' => 'মাল প্রস্তুত',
        'handed_over' => 'ডেলিভারি ম্যানকে দেওয়া হয়েছে',
        'delivered' => 'ডেলিভারি সম্পন্ন',
        'cancelled' => 'বাতিল',
    ];

    protected $fillable = ['supply_no', 'order_id', 'supplier_id', 'status', 'amount', 'accepted_at', 'ready_at', 'handed_at', 'delivered_at', 'payout_id'];

    protected $casts = ['amount' => 'decimal:2', 'accepted_at' => 'datetime', 'ready_at' => 'datetime', 'handed_at' => 'datetime', 'delivered_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(SupplyOrderItem::class);
    }

    public function payout()
    {
        return $this->belongsTo(SupplierPayout::class, 'payout_id');
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'new' => 'amber', 'accepted', 'ready' => 'sky', 'handed_over' => 'violet', 'delivered' => 'emerald', default => 'slate',
        };
    }
}
