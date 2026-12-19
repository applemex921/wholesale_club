<?php

namespace App\Policies;

use App\Models\User;

/** দোকানদারের প্রোফাইল দেখা/ভেরিফাই করা কে পারবে। */
class UserPolicy
{
    public function viewShopkeeper(User $user, User $shopkeeper): bool
    {
        if (! $shopkeeper->isShopkeeper()) {
            return false;
        }

        return $user->isAdmin()
            || ($user->isShopManager() && $shopkeeper->profile?->shop_id === $user->managedShopId());
    }
}
