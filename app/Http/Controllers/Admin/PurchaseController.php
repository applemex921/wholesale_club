<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use App\Models\Shop;
use App\Models\StockMovement;
use App\Services\ShopReportService;
use App\Services\StockService;
use Illuminate\Http\Request;

/**
 * ক্রয় হিসাব (v4.1): শপ ম্যানেজার কোন প্রোডাক্ট কবে, কত পিস, কত দাম দিয়ে, কার কাছ থেকে কিনলো।
 * আসলে এগুলো stock_movements (type=in) — স্টক ইনের সাথেই কেনা দাম/সাপ্লায়ার/চালান সেভ হয়।
 * ম্যানেজার শুধু নিজের শপের, অ্যাডমিন সব শপের (শপ বাছাই করে) দেখে। মাসিক/যেকোনো সময়, প্রিন্ট করা যায়।
 */
class PurchaseController extends AdminController
{
    public function index(Request $request)
    {
        [$from, $to, $label, $shopId] = $this->filters($request);
        $base = $this->query($request, $from, $to, $shopId);

        $rows = (clone $base)->with('shopStock.product:id,name,sku,unit', 'shopStock.shop:id,name', 'creator:id,name')
            ->latest('stock_movements.id')->paginate(30)->withQueryString();
        $totals = $this->totals(clone $base);
        $byProduct = $this->byProduct(clone $base);

        $shops = auth()->user()->isShopManager() ? Shop::whereKey($shopId)->get() : Shop::orderBy('name')->get();
        $products = Product::where('status', 'active')->orderBy('name')->get(['id', 'name', 'sku', 'unit', 'cost_price']);

        return view('admin.purchases.index', compact('rows', 'totals', 'byProduct', 'shops', 'products', 'shopId', 'from', 'to', 'label'));
    }

    /** নতুন ক্রয় = স্টক ইন + কেনা দাম */
    public function store(Request $request, StockService $stock)
    {
        $data = $request->validate([
            'shop_id' => ['required', 'exists:shops,id'],
            'product_id' => ['required', 'exists:products,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'invoice_no' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        $this->authorizeShop((int) $data['shop_id']);
        $stock->stockIn((int) $data['shop_id'], (int) $data['product_id'], (int) $data['qty'], ($data['note'] ?? null) ?: 'ক্রয়', $data);

        return back()->with('success', __('ক্রয় সেভ হয়েছে এবং স্টকে যোগ হয়েছে।'));
    }

    public function print(Request $request)
    {
        [$from, $to, $label, $shopId] = $this->filters($request);
        $base = $this->query($request, $from, $to, $shopId);

        return view('admin.purchases.print', [
            'rows' => (clone $base)->with('shopStock.product:id,name,sku,unit', 'shopStock.shop:id,name', 'creator:id,name')->orderBy('stock_movements.created_at')->get(),
            'totals' => $this->totals(clone $base),
            'byProduct' => $this->byProduct(clone $base),
            'shop' => $shopId ? Shop::with('manager', 'upazila.district')->find($shopId) : null,
            'label' => $label,
        ]);
    }

    private function filters(Request $request): array
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        [$from, $to, $label] = ShopReportService::range($request->query('month'), $request->query('from'), $request->query('to'));
        $shopId = $this->currentShopFilter();
        if (auth()->user()->isShopManager() && ! $shopId) {
            abort(403, __('আপনার কোনো শপ নেই। অ্যাডমিনকে শপ দিতে বলুন।'));
        }

        return [$from, $to, $label, $shopId];
    }

    private function query(Request $request, $from, $to, ?int $shopId)
    {
        return StockMovement::query()->select('stock_movements.*')
            ->join('shop_stocks', 'shop_stocks.id', '=', 'stock_movements.shop_stock_id')
            ->where('stock_movements.type', 'in')->whereNull('stock_movements.reference_type') // অর্ডার ক্যানসেলে ফেরত আসা স্টক বাদ
            ->whereBetween('stock_movements.created_at', [$from, $to])
            ->when($shopId, fn ($q) => $q->where('shop_stocks.shop_id', $shopId))
            ->when($request->query('product_id'), fn ($q, $p) => $q->where('shop_stocks.product_id', $p))
            ->when($request->query('supplier'), fn ($q, $s) => $q->where('stock_movements.supplier', 'like', "%{$s}%"));
    }

    private function totals($q): array
    {
        $r = $q->select(\Illuminate\Support\Facades\DB::raw('COUNT(*) as entries, COALESCE(SUM(stock_movements.qty),0) as qty, COALESCE(SUM(stock_movements.qty * stock_movements.unit_cost),0) as cost, SUM(CASE WHEN stock_movements.unit_cost IS NULL THEN 1 ELSE 0 END) as no_cost'))->reorder()->first(); // select() পুরনো কলাম বাদ দেয় (MySQL এ জরুরি)

        return ['entries' => (int) $r->entries, 'qty' => (int) $r->qty, 'cost' => round((float) $r->cost, 2), 'no_cost' => (int) $r->no_cost];
    }

    private function byProduct($q)
    {
        return $q->join('products', 'products.id', '=', 'shop_stocks.product_id')
            ->select(\Illuminate\Support\Facades\DB::raw('products.id, products.name, products.sku, products.unit, SUM(stock_movements.qty) as qty, COALESCE(SUM(stock_movements.qty * stock_movements.unit_cost),0) as cost, MIN(stock_movements.unit_cost) as min_cost, MAX(stock_movements.unit_cost) as max_cost'))
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.unit')->reorder()->orderByDesc('cost')->get();
    }
}
