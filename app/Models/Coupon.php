<?php

namespace App\Models;

use App\Models\Concerns\HasAreaTargets;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

/**
 * কুপন কোড। usage_limit ডিফল্ট ১ → পুরো সিস্টেমে কোডটা মাত্র একবার ব্যবহার করা যায়।
 * type: fixed (৳ ছাড়) / percent (% ছাড়, max_discount পর্যন্ত)
 */
class Coupon extends Model
{
    use HasAreaTargets;

    protected $fillable = ['code', 'description', 'type', 'value', 'min_order', 'max_discount', 'usage_limit', 'used_count', 'starts_at', 'expires_at', 'is_active', 'created_by', 'area_scope'];

    protected $casts = [
        'value' => 'decimal:2',
        'min_order' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function setCodeAttribute($value): void
    {
        $this->attributes['code'] = strtoupper(trim((string) $value));
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function remaining(): int
    {
        return max(0, $this->usage_limit - $this->used_count);
    }

    /** বর্তমান অবস্থা: active / used / expired / scheduled / inactive */
    public function state(): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }
        if ($this->remaining() === 0) {
            return 'used';
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'expired';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'scheduled';
        }

        return 'active';
    }

    /** এই সাবটোটালে কত টাকা ছাড় (পয়সায় হিসাব, টাকা স্ট্রিং ফেরত) */
    public function discountFor($subtotal): string
    {
        $sub = Money::toPaisa($subtotal);
        if ($this->type === 'percent') {
            $d = intdiv($sub * (int) round((float) $this->value * 100), 10000);
            if ($this->max_discount !== null && Money::toPaisa($this->max_discount) > 0) {
                $d = min($d, Money::toPaisa($this->max_discount));
            }
        } else {
            $d = Money::toPaisa($this->value);
        }

        return Money::fromPaisa(max(0, min($d, $sub)));
    }
}
