<?php

namespace App\Policies;

use App\Models\InstallmentPlan;
use App\Models\User;

class InstallmentPlanPolicy
{
    public function view(User $user, InstallmentPlan $plan): bool
    {
        return match ($user->role) {
            User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN => true,
            User::ROLE_SHOP_MANAGER => $plan->order->shop_id === $user->managedShopId(),
            default => $plan->user_id === $user->id,
        };
    }

    /** ম্যানুয়াল ক্যাশ কালেকশন এন্ট্রি */
    public function collect(User $user, InstallmentPlan $plan): bool
    {
        return $user->isAdmin() || ($user->isShopManager() && $plan->order->shop_id === $user->managedShopId());
    }
}
