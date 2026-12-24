<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\District;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Area;
use Illuminate\Http\Request;

/**
 * প্রোডাক্ট ক্যাটালগ (PDF 6.2): দোকানদার শুধু নিজের শপে স্টক আছে এমন প্রোডাক্ট দেখে।
 * সার্চ (?q=), ক্যাটাগরি ফিল্টার (?category=), পেজিনেশন।
 * v5.0: শুধু দোকানদারের জেলার (রেজিস্ট্রেশনে বাছাই করা) প্রোডাক্ট + "সারা বাংলাদেশ" প্রোডাক্ট (সেটিং district_products_only)।
 */
class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $shopId = $request->user()->profile?->shop_id;
        $area = Area::of($request->user());
        $byDistrict = Setting::enabled('district_products_only');

        $products = Product::query()
            ->where('status', 'active')
            ->forBuyer() // v6.0: দোকানদার / সাধারণ কাস্টমারের আলাদা প্রোডাক্ট
            ->when($byDistrict, fn ($q) => $q->forArea($area))
            // v6.1: শপে স্টক না থাকলেও প্রোডাক্ট দেখাবে ("স্টক শেষ"), যাতে "সারা বাংলাদেশ" প্রোডাক্ট সব জায়গায় দেখা যায়; স্টক থাকা গুলো আগে
            ->with(['category', 'images', 'stocks' => fn ($q) => $q->where('shop_id', $shopId)])
            ->orderByDesc(\App\Models\ShopStock::selectRaw('CASE WHEN COUNT(*) > 0 THEN 1 ELSE 0 END')->whereColumn('shop_stocks.product_id', 'products.id')
                ->where('shop_stocks.shop_id', (int) $shopId)->whereColumn('shop_stocks.quantity', '>', 'shop_stocks.reserved_qty'))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%' . $request->q . '%')->orWhere('sku', 'like', '%' . $request->q . '%')))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->orderBy('name')
            ->paginate(12)->withQueryString();

        return view('shopkeeper.catalog', [
            'products' => $products,
            'categories' => Category::where('status', 'active')->orderBy('name')->get(),
            'hasShop' => (bool) $shopId,
            'district' => $area['district_id'] ? District::find($area['district_id']) : null,
            'byDistrict' => $byDistrict,
        ]);
    }
}
