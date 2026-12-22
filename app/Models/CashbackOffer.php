<?php

namespace App\Models;

use App\Models\Concerns\HasAreaTargets;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

/**
 * ক্যাশব্যাক অফার / ক্যাম্পেইন।
 *   type          percent (value % , max_cashback পর্যন্ত) / fixed (value টাকা)
 *   payment_scope wallet = শুধু মেইন ব্যালেন্সে কেনা, cash = মেইন ব্যালেন্স + অনলাইন, credit = শুধু ক্রেডিট, all = সব
 *   all_products  false হলে শুধু products() এ থাকা প্রোডাক্টের দামের উপর
 */
class CashbackOffer extends Model
{
    use HasAreaTargets;

    public const SCOPES = ['wallet', 'cash', 'credit', 'all'];

    protected $fillable = [
        'name', 'campaign', 'type', 'value', 'max_cashback', 'min_purchase', 'payment_scope', 'all_products',
        'per_user_limit', 'budget', 'starts_at', 'ends_at', 'is_active', 'created_by', 'area_scope',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'max_cashback' => 'decimal:2',
        'min_purchase' => 'decimal:2',
        'budget' => 'decimal:2',
        'all_products' => 'boolean',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function products()
    {
        return $this->belongsToMany(Product::class);
    }

    public function awards()
    {
        return $this->hasMany(CashbackAward::class);
    }

    public function scopeRunning($query)
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    /** এই পেমেন্ট টাইপে অফার খাটে কিনা (order.payment_type: wallet / gateway / manual / credit) */
    public function appliesTo(string $paymentType): bool
    {
        return match ($this->payment_scope) {
            'wallet' => $paymentType === 'wallet',
            'cash' => in_array($paymentType, ['wallet', 'gateway', 'manual', 'reward'], true),
            'credit' => $paymentType === 'credit',
            default => true,
        };
    }

    /** কত টাকার উপর কত ক্যাশব্যাক (পয়সার হিসাবে, তাই রাউন্ডিং ভুল হয় না) */
    public function cashbackFor(string $eligibleAmount): string
    {
        if ($this->type === 'fixed') {
            $paisa = Money::toPaisa($this->value);
        } else {
            $paisa = intdiv(Money::toPaisa($eligibleAmount) * (int) round((float) $this->value * 100), 10000);
            if ($this->max_cashback !== null && Money::toPaisa($this->max_cashback) > 0) {
                $paisa = min($paisa, Money::toPaisa($this->max_cashback));
            }
        }

        return Money::fromPaisa(min($paisa, Money::toPaisa($eligibleAmount)));
    }

    public function label(): string
    {
        return $this->type === 'percent' ? rtrim(rtrim((string) $this->value, '0'), '.') . '%' : '৳' . number_format((float) $this->value);
    }

    public function scopeLabel(): string
    {
        return match ($this->payment_scope) {
            'wallet' => __('শুধু মেইন ব্যালেন্সে কেনা'),
            'cash' => __('মেইন ব্যালেন্স ও অনলাইন পেমেন্ট'),
            'credit' => __('শুধু ক্রেডিটে কেনা'),
            default => __('সব ধরনের কেনাকাটা'),
        };
    }

    public function usedBudget(): string
    {
        return Money::fromPaisa((int) round((float) $this->awards()->where('status', '!=', 'cancelled')->sum('amount') * 100));
    }
}
