<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/** কে কোন অর্ডার দেখতে/ম্যানেজ করতে পারবে (Laravel নিজে Order মডেলের সাথে এটা জুড়ে দেয়)। */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return match ($user->role) {
            User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN => true,
            User::ROLE_SHOP_MANAGER => $order->shop_id === $user->managedShopId(),
            User::ROLE_ZONAL_MANAGER => \App\Support\Zone::ownsOrder($user, $order), // v5.0: নিজের জেলার অর্ডার
            default => $order->shopkeeper_id === $user->id,
        };
    }

    /** স্ট্যাটাস বদলানো/ক্যানসেল: অ্যাডমিন বা ওই শপের ম্যানেজার */
    public function manage(User $user, Order $order): bool
    {
        return $user->isAdmin() || ($user->isShopManager() && $order->shop_id === $user->managedShopId());
    }
}
