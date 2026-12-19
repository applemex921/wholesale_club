<?php

namespace App\Services;

use App\Models\Shop;
use App\Models\Upazila;
use Illuminate\Support\Collection;

/**
 * দোকানদারের এলাকা অনুযায়ী শপ খোঁজা (PDF 6.1 "এলাকা নির্ধারণ")।
 *   ১. দোকানদারের উপজেলায় শপ থাকলে সেগুলো (ডিফল্ট শপ আগে)
 *   ২. না থাকলে একই জেলার শপগুলো (নিকটবর্তী)
 * রেজিস্ট্রেশন ফর্মে AJAX দিয়ে এই লিস্ট দেখানো হয়, দোকানদার একটা বেছে নেয়।
 */
class ShopLocator
{
    /** @return Collection<int, Shop> */
    public function forUpazila(int $upazilaId): Collection
    {
        $shops = Shop::where('status', 'active')->where('upazila_id', $upazilaId)
            ->orderByDesc('is_default')->orderBy('name')->get();

        if ($shops->isEmpty()) {
            $districtId = Upazila::whereKey($upazilaId)->value('district_id');
            $shops = Shop::where('status', 'active')
                ->whereHas('upazila', fn ($q) => $q->where('district_id', $districtId))
                ->orderByDesc('is_default')->orderBy('name')->get();
        }

        return $shops;
    }

    /** ফর্ম থেকে আসা shop_id আসলেই এই উপজেলার জন্য বৈধ কিনা */
    public function isAllowed(int $upazilaId, ?int $shopId): bool
    {
        return $shopId !== null && $this->forUpazila($upazilaId)->contains('id', $shopId);
    }

    /** শপ বেছে না দিলে ডিফল্ট (প্রথমটা) */
    public function default(int $upazilaId): ?Shop
    {
        return $this->forUpazila($upazilaId)->first();
    }
}
