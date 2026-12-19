<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Voucher;

/** ভাউচার ডাউনলোড: মালিক দোকানদার, ওই শপের ম্যানেজার, অ্যাডমিন। অন্য কেউ → 403 */
class VoucherPolicy
{
    public function view(User $user, Voucher $voucher): bool
    {
        $order = $voucher->order;

        return match ($user->role) {
            User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN => true,
            User::ROLE_SHOP_MANAGER => $order->shop_id === $user->managedShopId(),
            User::ROLE_ZONAL_MANAGER => \App\Support\Zone::ownsOrder($user, $order), // v5.0
            default => $order->shopkeeper_id === $user->id,
        };
    }
}
