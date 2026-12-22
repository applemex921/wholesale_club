<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ShopStock;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * দোকানদারের কার্ট (DB ভিত্তিক, cart_items টেবিল)।
 * শুধু দোকানদারের নিজের শপে স্টক থাকা প্রোডাক্ট কার্টে যোগ হয় (Business rule 10)।
 * স্টকের বেশি পরিমাণ দেওয়া যায় না। আসল স্টক কাটা হয় অর্ডার প্লেসের সময় (OrderService)।
 */
class CartService
{
    /** কার্টের লাইনগুলো: product, qty, stock, line_total, ok (স্টক ঠিক আছে কিনা) */
    public function lines(User $user): Collection
    {
        $shopId = $user->profile?->shop_id;
        $items = $user->cartItems()->with('product')->get();
        $stocks = ShopStock::where('shop_id', $shopId)->whereIn('product_id', $items->pluck('product_id'))->get()
            ->mapWithKeys(fn ($s) => [$s->product_id => $s->available()]);

        $type = $user->account_type;

        return $items->filter(fn ($i) => $i->product && $i->product->status === 'active' && $i->product->visibleTo($type))->map(function (CartItem $item) use ($stocks, $type) {
            $stock = (int) ($stocks[$item->product_id] ?? 0);

            return (object) [
                'item' => $item,
                'product' => $item->product,
                'qty' => $item->qty,
                'stock' => $stock,
                'ok' => $item->qty <= $stock,
                'line_total' => Money::fromPaisa(Money::toPaisa($item->product->salePrice($type)) * $item->qty),
            ];
        })->values();
    }

    public function total(Collection $lines): string
    {
        return Money::fromPaisa($lines->sum(fn ($l) => Money::toPaisa($l->line_total)));
    }

    public function count(User $user): int
    {
        return (int) $user->cartItems()->sum('qty');
    }

    public function add(User $user, int $productId, int $qty): void
    {
        $item = $user->cartItems()->where('product_id', $productId)->first();
        $this->set($user, $productId, ($item?->qty ?? 0) + $qty);
    }

    public function set(User $user, int $productId, int $qty): void
    {
        if ($qty <= 0) {
            $user->cartItems()->where('product_id', $productId)->delete();

            return;
        }
        $product = Product::where('status', 'active')->forBuyer($user->account_type)->find($productId);
        $stock = (int) ShopStock::where('shop_id', $user->profile?->shop_id)->where('product_id', $productId)->first()?->available();
        if (! $product || $stock <= 0) {
            throw new BusinessException(__('এই প্রোডাক্ট আপনার শপে নেই।'));
        }
        if (\App\Models\Setting::enabled('district_products_only') && ! $product->availableIn(\App\Support\Area::of($user))) {
            throw new BusinessException(__(':name আপনার জেলায় পাওয়া যায় না।', ['name' => $product->name]));
        }
        if ($qty > $stock) {
            throw new BusinessException(__(':name: স্টকে আছে মাত্র :stock :unit।', ['name' => $product->name, 'stock' => $stock, 'unit' => $product->unit]));
        }
        CartItem::updateOrCreate(['user_id' => $user->id, 'product_id' => $productId], ['qty' => $qty]);
    }

    public function clear(User $user): void
    {
        $user->cartItems()->delete();
    }

    /** OrderService::place() এর জন্য [product_id => qty] */
    public function toOrderItems(Collection $lines): array
    {
        return $lines->mapWithKeys(fn ($l) => [$l->product->id => $l->qty])->all();
    }
}
