<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopStock;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;

/**
 * শপ-ভিত্তিক স্টক। অ্যাডমিন সব শপ, শপ ম্যানেজার শুধু নিজের শপ।
 * স্টক ইন / অ্যাডজাস্ট সব StockService দিয়ে হয় এবং stock_movements এ লগ থাকে।
 */
class StockController extends AdminController
{
    public function __construct(private StockService $stock)
    {
    }

    public function index(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $stocks = ShopStock::with('product.category', 'shop')
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
            ->when($request->q, fn ($q, $s) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")))
            ->when($request->boolean('low'), fn ($q) => $q->whereRaw('(quantity - reserved_qty) <= COALESCE(low_stock_threshold, ?)', [\App\Services\StockService::threshold()]))
            ->orderBy('shop_id')->orderBy('product_id')->paginate(30)->withQueryString();

        $shops = auth()->user()->isShopManager() ? Shop::whereKey($shopId)->get() : Shop::orderBy('name')->get();
        $products = Product::where('status', 'active')->orderBy('name')->get(['id', 'name', 'sku', 'unit']);

        return view('admin.stocks.index', compact('stocks', 'shops', 'products', 'shopId'));
    }

    public function stockIn(Request $request)
    {
        $data = $request->validate([
            'shop_id' => ['required', 'exists:shops,id'],
            'product_id' => ['required', 'exists:products,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:200'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'invoice_no' => ['nullable', 'string', 'max:80'],
        ]);
        $this->authorizeShop((int) $data['shop_id']);
        $this->stock->stockIn($data['shop_id'], $data['product_id'], $data['qty'], $data['note'] ?? 'স্টক ইন', $data);

        return back()->with('success', __('স্টক যোগ হয়েছে।'));
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'shop_id' => ['required', 'exists:shops,id'],
            'product_id' => ['required', 'exists:products,id'],
            'delta' => ['required', 'integer', 'not_in:0'],
            'note' => ['required', 'string', 'max:200'],
        ]);
        $this->authorizeShop((int) $data['shop_id']);
        $this->stock->adjust($data['shop_id'], $data['product_id'], $data['delta'], $data['note']);

        return back()->with('success', __('স্টক অ্যাডজাস্ট হয়েছে।'));
    }

    public function movements(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $movements = StockMovement::with('shopStock.product', 'shopStock.shop', 'creator')
            ->when($shopId, fn ($q) => $q->whereHas('shopStock', fn ($s) => $s->where('shop_id', $shopId)))
            ->when($request->product_id, fn ($q, $p) => $q->whereHas('shopStock', fn ($s) => $s->where('product_id', $p)))
            ->latest('id')->paginate(40)->withQueryString();
        $shops = auth()->user()->isShopManager() ? Shop::whereKey($shopId)->get() : Shop::orderBy('name')->get();

        return view('admin.stocks.movements', compact('movements', 'shops', 'shopId'));
    }
}
