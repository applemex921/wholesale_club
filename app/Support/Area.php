<?php

namespace App\Support;

use App\Models\Upazila;
use App\Models\User;

/**
 * একজন ইউজারের এলাকা (জেলা, থানা/উপজেলা, আমাদের শপ) — এলাকাভিত্তিক প্রোডাক্ট/ব্যানার/অফার দেখাতে।
 *   দোকানদার → প্রোফাইলের district/upazila/shop
 *   স্টাফ (জোনাল ম্যানেজার, ডেলিভারি ম্যান, ফিল্ড অফিসার) → users.district_id / upazila_id
 *   শপ ম্যানেজার → তার শপের উপজেলা/জেলা
 */
class Area
{
    /** @return array{district_id:?int,upazila_id:?int,shop_id:?int} */
    public static function of(?User $user): array
    {
        if (! $user) {
            return ['district_id' => null, 'upazila_id' => null, 'shop_id' => null];
        }
        if ($user->isShopkeeper()) {
            $p = $user->profile;
            $district = $p?->district_id ?: ($p?->upazila_id ? Upazila::whereKey($p->upazila_id)->value('district_id') : null);

            return ['district_id' => $district ? (int) $district : null, 'upazila_id' => $p?->upazila_id ? (int) $p->upazila_id : null, 'shop_id' => $p?->shop_id ? (int) $p->shop_id : null];
        }
        if ($user->isShopManager() && ($shop = $user->managedShop)) {
            $district = $shop->upazila_id ? Upazila::whereKey($shop->upazila_id)->value('district_id') : null;

            return ['district_id' => $district ? (int) $district : null, 'upazila_id' => $shop->upazila_id ? (int) $shop->upazila_id : null, 'shop_id' => (int) $shop->id];
        }
        $district = $user->district_id ?: ($user->upazila_id ? Upazila::whereKey($user->upazila_id)->value('district_id') : null);

        return ['district_id' => $district ? (int) $district : null, 'upazila_id' => $user->upazila_id ? (int) $user->upazila_id : null, 'shop_id' => null];
    }
}
