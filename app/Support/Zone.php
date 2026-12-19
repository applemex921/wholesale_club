<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * জোনাল ম্যানেজারের জেলা-স্কোপ (v5.0)। জোনাল ম্যানেজার শুধু নিজের জেলার (users.district_id) ডাটা দেখে;
 * অ্যাডমিন ?district_id= দিয়ে যেকোনো জেলা দেখতে পারে।
 */
class Zone
{
    public static function districtId(?User $user = null): ?int
    {
        $user ??= auth()->user();
        if ($user?->isZonalManager()) {
            return $user->district_id ? (int) $user->district_id : -1; // জেলা না থাকলে কিছুই দেখাবে না
        }

        return request()->integer('district_id') ?: null;
    }

    /** @return array<int> জেলার শপগুলোর id */
    public static function shopIds(?int $districtId): array
    {
        if (! $districtId) {
            return [];
        }

        return Shop::whereHas('upazila', fn ($q) => $q->where('district_id', $districtId))->pluck('id')->all();
    }

    public static function orders(?int $districtId): Builder
    {
        return Order::query()->when($districtId, fn ($q) => $q->whereIn('shop_id', self::shopIds($districtId) ?: [0]));
    }

    public static function shopkeepers(?int $districtId): Builder
    {
        return User::where('role', User::ROLE_SHOPKEEPER)->when($districtId, fn ($q) => $q->whereHas('profile', fn ($p) => $p
            ->where(fn ($w) => $w->where('district_id', $districtId)->orWhereIn('shop_id', self::shopIds($districtId) ?: [0]))));
    }

    /** জোনাল ম্যানেজার এই অর্ডার দেখতে/চালাতে পারে কিনা */
    public static function ownsOrder(User $user, Order $order): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if ($user->isShopManager()) {
            return (int) $order->shop_id === (int) $user->managedShopId();
        }
        if ($user->isZonalManager()) {
            return in_array((int) $order->shop_id, self::shopIds($user->district_id), true);
        }

        return false;
    }
}
