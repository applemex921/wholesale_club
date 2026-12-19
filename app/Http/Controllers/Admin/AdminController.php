<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;

/**
 * সব অ্যাডমিন কন্ট্রোলারের প্যারেন্ট। এখানে শপ-স্কোপ হেল্পার আছে:
 * super_admin সব শপের ডাটা দেখে, shop_manager শুধু নিজের শপের।
 */
abstract class AdminController extends Controller
{
    /** শপ ম্যানেজার হলে কুয়েরি নিজের শপে সীমাবদ্ধ করে (IDOR প্রতিরোধ) */
    protected function scopeShop(Builder $query, string $column = 'shop_id'): Builder
    {
        $user = auth()->user();
        if ($user->isShopManager()) {
            $query->where($column, $user->managedShopId());
        }

        return $query;
    }

    /** শপ ম্যানেজার হলে তার শপ id, নাহলে রিকোয়েস্টের shop_id ফিল্টার (অ্যাডমিন) */
    protected function currentShopFilter(): ?int
    {
        $user = auth()->user();

        return $user->isShopManager() ? $user->managedShopId() : (request()->integer('shop_id') ?: null);
    }

    protected function authorizeShop(?int $shopId): void
    {
        $user = auth()->user();
        if ($user->isShopManager() && $shopId !== $user->managedShopId()) {
            abort(403);
        }
    }
}
