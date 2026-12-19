<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;

/** হেডারের সার্চ বক্স: দোকানদার (নাম/মোবাইল), অর্ডার নং, প্রোডাক্ট একসাথে খোঁজে। ম্যানেজার শুধু নিজের শপের। */
class SearchController extends AdminController
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $shopId = $request->user()->managedShopId();
        $results = ['shopkeepers' => collect(), 'orders' => collect(), 'products' => collect()];

        if (mb_strlen($q) >= 2) {
            $results['shopkeepers'] = User::where('role', User::ROLE_SHOPKEEPER)
                ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")
                    ->orWhereHas('profile', fn ($p) => $p->where('business_name', 'like', "%{$q}%")))
                ->when($shopId, fn ($w) => $w->whereHas('profile', fn ($p) => $p->where('shop_id', $shopId)))
                ->with('profile')->limit(10)->get();
            $results['orders'] = Order::where('order_no', 'like', "%{$q}%")
                ->when($shopId, fn ($w) => $w->where('shop_id', $shopId))
                ->with('shopkeeper')->latest('id')->limit(10)->get();
            $results['products'] = Product::where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%"))
                ->limit(10)->get();
        }

        return view('admin.search', compact('q', 'results'));
    }
}
