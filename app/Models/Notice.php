<?php

namespace App\Models;

use App\Models\Concerns\HasAreaTargets;
use Illuminate\Database\Eloquent\Model;

/** ড্যাশবোর্ডের ঘোষণা (দোকানদার/ম্যানেজারদের জন্য) — PDF v1.1 B */
class Notice extends Model
{
    use HasAreaTargets;

    protected $fillable = ['title', 'body', 'audience', 'shop_id', 'level', 'starts_at', 'ends_at', 'is_active', 'area_scope'];

    protected $casts = ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function scopeLiveFor($q, User $user)
    {
        $shopId = $user->isShopkeeper() ? $user->profile?->shop_id : $user->managedShop?->id;

        return $q->where('is_active', true)
            ->whereIn('audience', ['all', $user->role])
            ->where(fn ($w) => $w->whereNull('shop_id')->orWhere('shop_id', $shopId))
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->when(! $user->isAdmin(), fn ($w) => $w->forArea(\App\Support\Area::of($user))) // v5.0: এলাকাভিত্তিক
            ->latest();
    }
}
