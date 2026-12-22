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
            ->whereHas('stocks', fn ($q) => $q->where('shop_id', $shopId)->whereColumn('quantity', '>', 'reserved_qty'))
            ->with(['category', 'images', 'stocks' => fn ($q) => $q->where('shop_id', $shopId)])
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
