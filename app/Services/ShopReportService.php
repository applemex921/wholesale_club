<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\ShopkeeperProfile;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * শপ (জেলা/উপজেলা) ভিত্তিক রিপোর্ট — শপ ম্যানেজারের নিজের প্যানেল ও অ্যাডমিনের "সব শপ" পেজের জন্য।
 * একটা সময়সীমায় (মাস বা যেকোনো তারিখ থেকে তারিখ):
 *   - কত প্রোডাক্ট স্টকে যোগ হয়েছে (stock in)
 *   - কত অর্ডার/বিক্রি (ক্যাশ/ক্রেডিট আলাদা), কোন প্রোডাক্ট কত বিক্রি
 *   - কত কিস্তি আদায়, নতুন দোকানদার
 *   - প্রতিদিনের চার্ট এবং প্রতিটি অর্ডার/আদায়ের রসিদ তালিকা (প্রিন্ট করা যায়)
 */
class ShopReportService
{
    /** ?month=2026-12 অথবা ?from=..&to=.. থেকে [from, to, label] */
    public static function range(?string $month, ?string $from, ?string $to): array
    {
        if ($from && $to) {
            $f = Carbon::parse($from)->startOfDay();
            $t = Carbon::parse($to)->endOfDay();
            if ($t->lt($f)) {
                [$f, $t] = [$t->copy()->startOfDay(), $f->copy()->endOfDay()];
            }

            return [$f, $t, $f->format('d/m/Y') . ' – ' . $t->format('d/m/Y')];
        }
        $m = preg_match('/^\d{4}-\d{2}$/', (string) $month) ? Carbon::createFromFormat('Y-m-d', $month . '-01') : now();

        return [$m->copy()->startOfMonth(), $m->copy()->endOfMonth(), $m->translatedFormat('F Y')];
    }

    /** সব শপের সারসংক্ষেপ (অ্যাডমিন) */
    public function overview(Carbon $from, Carbon $to)
    {
        $live = fn () => Order::whereNotIn('status', ['cancelled', 'expired'])->whereBetween('placed_at', [$from, $to]);
        $sales = $live()->selectRaw('shop_id, COUNT(*) as orders, COALESCE(SUM(total),0) as amount')->groupBy('shop_id')->get()->keyBy('shop_id');
        $collect = Payment::where('payments.status', 'success')->whereIn('payments.purpose', ['installment'])->whereBetween('payments.paid_at', [$from, $to])
            ->selectRaw('shop_id, COALESCE(SUM(amount),0) as amount')->groupBy('shop_id')->pluck('amount', 'shop_id');
        $stockIn = StockMovement::where('stock_movements.type', 'in')->whereBetween('stock_movements.created_at', [$from, $to])
            ->join('shop_stocks', 'shop_stocks.id', '=', 'stock_movements.shop_stock_id')
            ->selectRaw('shop_stocks.shop_id, COALESCE(SUM(stock_movements.qty),0) as qty')->groupBy('shop_stocks.shop_id')->pluck('qty', 'shop_id');

        return Shop::with('upazila.district', 'manager')->withCount('shopkeepers')->orderBy('name')->get()->map(fn (Shop $s) => [
            'shop' => $s,
            'orders' => (int) ($sales[$s->id]->orders ?? 0),
            'sales' => (float) ($sales[$s->id]->amount ?? 0),
            'collection' => (float) ($collect[$s->id] ?? 0),
            'stock_in' => (int) ($stockIn[$s->id] ?? 0),
        ])->sortByDesc('sales')->values();
    }

    /** একটা শপের পুরো রিপোর্ট */
    public function forShop(Shop $shop, Carbon $from, Carbon $to): array
    {
        $orders = Order::where('shop_id', $shop->id)->whereBetween('placed_at', [$from, $to])->with('shopkeeper.profile')->orderBy('placed_at')->get();
        $live = $orders->reject(fn ($o) => in_array($o->status, ['cancelled', 'expired'], true));

        $items = OrderItem::whereIn('order_id', $live->pluck('id'))
            ->select('product_id', 'product_name_snapshot', DB::raw('SUM(qty) as qty'), DB::raw('SUM(line_total) as amount'), DB::raw('COUNT(DISTINCT order_id) as orders'))
            ->groupBy('product_id', 'product_name_snapshot')->orderByDesc('amount')->get();

        $stockIn = StockMovement::whereIn('type', ['in', 'adjust'])->whereBetween('created_at', [$from, $to])
            ->whereHas('shopStock', fn ($q) => $q->where('shop_id', $shop->id))
            ->with('shopStock.product:id,name,sku', 'creator:id,name')->orderBy('created_at')->get();

        $payments = Payment::where('status', 'success')->where('shop_id', $shop->id)->whereBetween('paid_at', [$from, $to])
            ->with('user:id,name,phone', 'plan.order:id,order_no', 'collector:id,name')->orderBy('paid_at')->get();
        $collections = $payments->where('purpose', 'installment');

        // প্রতিদিনের চার্ট (বিক্রি ও আদায়)
        $days = [];
        for ($d = $from->copy()->startOfDay(); $d->lte($to) && count($days) < 62; $d->addDay()) {
            $days[$d->toDateString()] = ['label' => $d->format('d'), 'sales' => 0.0, 'collection' => 0.0];
        }
        foreach ($live as $o) {
            $k = $o->placed_at->toDateString();
            if (isset($days[$k])) {
                $days[$k]['sales'] += (float) $o->total;
            }
        }
        foreach ($collections as $p) {
            $k = $p->paid_at->toDateString();
            if (isset($days[$k])) {
                $days[$k]['collection'] += (float) $p->amount;
            }
        }

        $byType = $live->groupBy('payment_type')->map(fn ($g) => ['count' => $g->count(), 'amount' => (float) $g->sum('total')]);

        return [
            'summary' => [
                'orders' => $live->count(),
                'sales' => (float) $live->sum('total'),
                'cash_sales' => (float) $live->where('payment_type', '!=', 'credit')->sum('total'),
                'credit_sales' => (float) $live->where('payment_type', 'credit')->sum('total'),
                'delivered' => $live->where('status', 'delivered')->count(),
                'cancelled' => $orders->count() - $live->count(),
                'service_charge' => (float) $live->sum('service_charge'),
                'delivery_charge' => (float) $live->sum('delivery_charge'),
                'items_sold' => (int) $items->sum('qty'),
                'products_sold' => $items->count(),
                'stock_in_qty' => (int) $stockIn->where('type', 'in')->sum('qty'),
                'stock_in_products' => $stockIn->where('type', 'in')->pluck('shopStock.product_id')->unique()->count(),
                'collection' => (float) $collections->sum('amount'),
                'topups' => (float) $payments->where('purpose', 'wallet_topup')->sum('amount'),
                'new_shopkeepers' => ShopkeeperProfile::where('shop_id', $shop->id)->whereBetween('created_at', [$from, $to])->count(),
            ],
            'byType' => $byType,
            'days' => array_values($days),
            'items' => $items,
            'stockIn' => $stockIn,
            'orders' => $orders,
            'payments' => $payments,
        ];
    }
}
