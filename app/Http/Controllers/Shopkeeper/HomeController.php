<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Setting;
use App\Support\Area;
use App\Support\Brand;

/**
 * পাবলিক হোমপেজ (/) — v5.0: কোনো প্রোডাক্ট নেই।
 *   উপরে: অ্যাডমিনের "হোম পেজ" ব্যানার (স্লাইড) — লগইন করা দোকানদার নিজের এলাকার + সারা বাংলাদেশের ব্যানার দেখবে
 *   মাঝখানে: বড় Get App অংশ (হেডারের "অ্যাপ নিন" পপআপের সাথে যুক্ত)
 *   নিচে: দুই ব্যালেন্স, রিওয়ার্ড, লোনের মেয়াদ, জেলাভিত্তিক ডেলিভারি
 */
class HomeController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();
        $area = $user && $user->isShopkeeper() ? Area::of($user) : ['district_id' => null, 'upazila_id' => null, 'shop_id' => null];

        return view('welcome', [
            'banners' => Banner::query()->liveHome()->forArea($area)->limit(12)->get(),
            'interval' => (int) Setting::get('banner_interval', 5),
            'app' => Brand::app(),
            'tenors' => \App\Services\InstallmentService::tenorMode() ? \App\Services\InstallmentService::tenors() : [],
        ]);
    }
}
