<?php

namespace App\Services;

use App\Models\CashbackAward;
use App\Models\CashbackOffer;
use App\Models\Order;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * ক্যাশব্যাক:
 *   best()    → এই কার্ট/অর্ডারে কোন অফারে সবচেয়ে বেশি ক্যাশব্যাক (চেকআউটে দেখানো ও অর্ডারে যোগ)
 *   attach()  → অর্ডার প্লেস হলে "pending" ক্যাশব্যাক রেকর্ড (order.cashback_amount)
 *   release() → মেইন ব্যালেন্স/অনলাইন কেনা: অর্ডার ডেলিভারি হলে; ক্রেডিট কেনা: সব কিস্তি শোধ হলে → রিওয়ার্ডে জমা (v5.0; cashback_to_reward = 0 হলে ওয়ালেটে)
 *   v5.0: অফার এলাকাভিত্তিক (সারা বাংলাদেশ অথবা বাছাই করা জেলা/থানা/শপ)
 *   cancel()  → অর্ডার বাতিল হলে ক্যাশব্যাক বাতিল
 * নিয়ম: অফারের payment_scope, শুরু/শেষ তারিখ, সর্বনিম্ন কেনা, প্রোডাক্টভিত্তিক, একজন কতবার, মোট বাজেট।
 * ক্রেডিট কেনায় ক্যাশব্যাক শুধু তখনই যখন সেটিং cashback_credit_enabled = 1 (অ্যাডমিন আলাদাভাবে নিয়ন্ত্রণ করে)।
 */
class CashbackService
{
    public function __construct(private WalletService $wallet, private RewardService $rewards)
    {
    }

    /**
     * @param array<int, array{product_id:int, line_total:string}> $lines
     * @return array{0: ?CashbackOffer, 1: string}
     */
    public function best(int $userId, string $paymentType, array $lines, string $subtotal, string $discount): array
    {
        if ($paymentType === 'credit' && ! Setting::enabled('cashback_credit_enabled')) {
            return [null, '0.00'];
        }
        $net = Money::sub($subtotal, $discount);
        $bestOffer = null;
        $bestAmount = 0;
        $buyer = \App\Models\User::find($userId);
        $area = \App\Support\Area::of($buyer);
        foreach (CashbackOffer::running()->forArea($area)->with('products:id')->get() as $offer) {
            if (! $offer->appliesTo($paymentType)) {
                continue;
            }
            $eligible = $net;
            if (! $offer->all_products) {
                $ids = $offer->products->pluck('id')->all();
                $part = 0;
                foreach ($lines as $l) {
                    if (in_array((int) $l['product_id'], $ids, true)) {
                        $part += Money::toPaisa($l['line_total']);
                    }
                }
                // কুপনের ছাড় আনুপাতিক হারে বাদ
                $sub = max(1, Money::toPaisa($subtotal));
                $eligible = Money::fromPaisa((int) floor($part * Money::toPaisa($net) / $sub));
            }
            if (Money::toPaisa($eligible) <= 0 || Money::cmp($eligible, $offer->min_purchase) < 0) {
                continue;
            }
            if ($offer->per_user_limit && CashbackAward::where('cashback_offer_id', $offer->id)->where('user_id', $userId)->where('status', '!=', 'cancelled')->count() >= $offer->per_user_limit) {
                continue;
            }
            $amount = Money::toPaisa($offer->cashbackFor($eligible));
            if ($offer->budget !== null && Money::toPaisa($offer->budget) > 0) {
                $amount = min($amount, max(0, Money::toPaisa($offer->budget) - Money::toPaisa($offer->usedBudget())));
            }
            if ($amount > $bestAmount) {
                [$bestOffer, $bestAmount] = [$offer, $amount];
            }
        }

        return [$bestOffer, Money::fromPaisa($bestAmount)];
    }

    public function attach(Order $order): ?CashbackAward
    {
        $order->loadMissing('items');
        $lines = $order->items->map(fn ($i) => ['product_id' => $i->product_id, 'line_total' => (string) $i->line_total])->all();
        [$offer, $amount] = $this->best($order->shopkeeper_id, $order->payment_type, $lines, (string) $order->subtotal, (string) $order->discount);
        if (! $offer || Money::toPaisa($amount) <= 0) {
            return null;
        }
        $order->update(['cashback_amount' => $amount]);

        return CashbackAward::create([
            'cashback_offer_id' => $offer->id,
            'user_id' => $order->shopkeeper_id,
            'order_id' => $order->id,
            'purchase_amount' => Money::sub($order->subtotal, $order->discount),
            'amount' => $amount,
            'status' => 'pending',
        ]);
    }

    /** ক্যাশব্যাক ওয়ালেটে জমা (একবারই — lock + status চেক) */
    public function release(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $award = CashbackAward::where('order_id', $order->id)->lockForUpdate()->first();
            if (! $award || $award->status !== 'pending') {
                return;
            }
            if (Setting::enabled('cashback_to_reward') && RewardService::enabled()) {
                // v5.0: ক্যাশব্যাক অফারের টাকা রিওয়ার্ড ব্যালেন্সে
                $this->rewards->credit($order->shopkeeper, $award->amount, 'cashback', $award, 'ক্যাশব্যাক · অর্ডার ' . $order->order_no);
            } else {
                $this->wallet->credit($order->shopkeeper, $award->amount, 'cashback', $award, 'ক্যাশব্যাক · অর্ডার ' . $order->order_no);
            }
            $award->update(['status' => 'credited', 'credited_at' => now()]);
            ActivityLogService::log('cashback.credited', $award, [], ['amount' => $award->amount, 'order' => $order->order_no]);
        });
    }

    public function cancel(Order $order): void
    {
        CashbackAward::where('order_id', $order->id)->where('status', 'pending')->update(['status' => 'cancelled']);
    }
}
