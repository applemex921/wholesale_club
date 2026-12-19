<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Order;
use App\Models\Setting;
use App\Models\ShopStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * শপ-ভিত্তিক স্টকের সব পরিবর্তন এখানে হয় (PDF v1.1 6.2 A — তিন ধাপের রিজার্ভেশন)।
 *   stockIn()          → নতুন মাল ঢুকলো (type=in)
 *   adjust()           → গণনা করে ঠিক করা (+/−) (type=adjust)
 *   reserveForOrder()  → অর্ডার প্লেস: reserved_qty += qty (quantity একই থাকে) (type=reserve)
 *   deliverForOrder()  → ডেলিভারড: quantity −= qty, reserved_qty −= qty (type=out)
 *   releaseForOrder()  → ক্যানসেল: reserved_qty −= qty (type=release)
 * উপলব্ধ স্টক = quantity − reserved_qty। সব কাজ lockForUpdate + transaction এ; স্টক কখনো নেগেটিভ হয় না।
 */
class StockService
{
    public static function threshold(?ShopStock $stock = null): int
    {
        return (int) ($stock?->low_stock_threshold ?? Setting::get('low_stock_threshold', 10));
    }

    /**
     * @param array{unit_cost?: mixed, supplier?: ?string, invoice_no?: ?string} $purchase
     *        ক্রয় হিসাব (v4.1): কত দিয়ে কেনা (প্রতি ইউনিট), কার কাছ থেকে, চালান নং। দাম দিলে প্রোডাক্টের "শেষ কেনা দাম" আপডেট হয়।
     */
    public function stockIn(int $shopId, int $productId, int $qty, ?string $note = null, array $purchase = []): StockMovement
    {
        if ($qty <= 0) {
            throw new BusinessException(__('পরিমাণ ০ এর বেশি হতে হবে।'));
        }
        $extra = array_filter([
            'unit_cost' => isset($purchase['unit_cost']) && $purchase['unit_cost'] !== '' ? \App\Support\Money::fromPaisa(\App\Support\Money::toPaisa($purchase['unit_cost'])) : null,
            'supplier' => $purchase['supplier'] ?? null,
            'invoice_no' => $purchase['invoice_no'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $movement = $this->change($shopId, $productId, 'in', $qty, 0, $note, null, $extra);
        if (isset($extra['unit_cost'])) {
            \App\Models\Product::whereKey($productId)->update(['cost_price' => $extra['unit_cost']]);
        }

        return $movement;
    }

    public function adjust(int $shopId, int $productId, int $delta, string $note): StockMovement
    {
        if ($delta === 0) {
            throw new BusinessException(__('অ্যাডজাস্টমেন্ট ০ হতে পারে না।'));
        }

        return $this->change($shopId, $productId, 'adjust', $delta, 0, $note);
    }

    public function reserveForOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            $this->change($order->shop_id, $item->product_id, 'reserve', 0, $item->qty, 'অর্ডার ' . $order->order_no, $order);
        }
    }

    public function deliverForOrder(Order $order): void
    {
        if (! $this->wasReserved($order)) {
            return; // পুরনো (v1.0) অর্ডার: প্লেসের সময়েই স্টক কমেছিল
        }
        foreach ($order->items as $item) {
            $this->change($order->shop_id, $item->product_id, 'out', -$item->qty, -$item->qty, 'ডেলিভারি ' . $order->order_no, $order);
        }
    }

    public function releaseForOrder(Order $order): void
    {
        $legacy = ! $this->wasReserved($order);
        foreach ($order->items as $item) {
            if ($legacy) {
                $this->change($order->shop_id, $item->product_id, 'in', $item->qty, 0, 'ক্যানসেল: ' . $order->order_no, $order);
            } else {
                $this->change($order->shop_id, $item->product_id, 'release', 0, -$item->qty, 'ক্যানসেল: ' . $order->order_no, $order);
            }
        }
    }

    /** পুরনো নামগুলো (অন্য কোড ভাঙবে না) */
    public function returnForOrder(Order $order): void
    {
        $this->releaseForOrder($order);
    }

    private function wasReserved(Order $order): bool
    {
        return StockMovement::where('reference_type', $order->getMorphClass())->where('reference_id', $order->id)->where('type', 'reserve')->exists();
    }

    /** আসল কাজ: লক করে quantity/reserved বদলানো + মুভমেন্ট লগ */
    private function change(int $shopId, int $productId, string $type, int $qtyDelta, int $reservedDelta, ?string $note, $reference = null, array $extra = []): StockMovement
    {
        return DB::transaction(function () use ($shopId, $productId, $type, $qtyDelta, $reservedDelta, $note, $reference, $extra) {
            ShopStock::firstOrCreate(['shop_id' => $shopId, 'product_id' => $productId], ['quantity' => 0]);
            $stock = ShopStock::with('product')->where('shop_id', $shopId)->where('product_id', $productId)->lockForUpdate()->firstOrFail();

            $newQty = $stock->quantity + $qtyDelta;
            $newReserved = max(0, $stock->reserved_qty + $reservedDelta);
            $name = $stock->product?->name ?? '';
            if ($newQty < 0 || $newReserved > $newQty) {
                $available = max(0, $stock->quantity - $stock->reserved_qty);
                if ($type === 'out') {
                    throw new BusinessException(__('ডেলিভারির জন্য রিজার্ভ করা স্টক নেই (:name)। স্টক ঠিক করুন।', ['name' => $name]));
                }
                throw new BusinessException(__('স্টক যথেষ্ট নেই (:name: আছে :qty)।', ['name' => $name, 'qty' => $available]));
            }

            $stock->update(['quantity' => $newQty, 'reserved_qty' => $newReserved]);

            return StockMovement::create([
                'shop_stock_id' => $stock->id,
                'type' => $type,
                'qty' => $type === 'reserve' || $type === 'release' ? $reservedDelta : $qtyDelta,
                'balance_after' => $newQty,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
                'created_by' => auth()->id(),
            ] + $extra);
        });
    }
}
