<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * অর্ডারের চার্জ ও ডেলিভারি সময় এক জায়গায় (চেকআউট, অর্ডার, ভাউচার সব এখান থেকে নেয়)।
 *   serviceCharge()  → ক্যাশ/মেইন ব্যালেন্স/অনলাইন কেনায় প্রতিটি ভাউচারের সার্ভিস চার্জ
 *                      (ক্রেডিটের সার্ভিস চার্জ কিস্তি প্ল্যানে হিসাব হয় — InstallmentService::serviceCharge)
 *   deliveryCharge() → ক্যাশ ও ক্রেডিটের আলাদা ডেলিভারি চার্জ, এত টাকার বেশি হলে ফ্রি
 *   deliveryDays()   → ক্যাশ ও ক্রেডিটের আলাদা ডেলিভারি সময়; প্রোডাক্টে আলাদা দিন দেওয়া থাকলে সেটা (সবচেয়ে বেশি দিনেরটা)
 * paymentType: wallet / gateway / manual = ক্যাশ ধরন, credit = ক্রেডিট
 */
class Charges
{
    public static function isCredit(string $paymentType): bool
    {
        return $paymentType === 'credit';
    }

    public static function serviceCharge(string $paymentType, string $amount): string
    {
        if (self::isCredit($paymentType)) {
            return '0.00';
        }
        if (Setting::get('cash_service_charge_type') === 'fixed') {
            return Money::fromPaisa(Money::toPaisa(Setting::get('cash_service_charge_fixed', 0)));
        }
        $pct = (float) Setting::get('cash_service_charge_percent', 0);

        return Money::fromPaisa((int) round(Money::toPaisa($amount) * $pct / 100));
    }

    public static function deliveryCharge(string $paymentType, string $amount): string
    {
        $free = Money::toPaisa(Setting::get('delivery_free_above', 0));
        if ($free > 0 && Money::toPaisa($amount) >= $free) {
            return '0.00';
        }

        return Money::fromPaisa(Money::toPaisa(Setting::get(self::isCredit($paymentType) ? 'delivery_charge_credit' : 'delivery_charge_cash', 0)));
    }

    public static function defaultDays(string $paymentType): int
    {
        return max(0, (int) Setting::get(self::isCredit($paymentType) ? 'delivery_days_credit' : 'delivery_days_cash', 2));
    }

    /** @param iterable<Product> $products */
    public static function deliveryDays(string $paymentType, iterable $products): int
    {
        $days = null;
        foreach ($products as $p) {
            $d = self::productDays($p, $paymentType);
            $days = $days === null ? $d : max($days, $d);
        }

        return $days ?? self::defaultDays($paymentType);
    }

    public static function productDays(Product $p, string $paymentType): int
    {
        $own = self::isCredit($paymentType) ? $p->delivery_days_credit : $p->delivery_days_cash;

        return $own !== null ? (int) $own : self::defaultDays($paymentType);
    }

    public static function expectedDate(string $paymentType, iterable $products, ?Carbon $from = null): Carbon
    {
        return ($from ?? now())->copy()->addDays(self::deliveryDays($paymentType, $products))->endOfDay();
    }

    /** "২ দিনের মধ্যে" ধরনের লেখা */
    public static function daysLabel(int $days): string
    {
        return $days === 0 ? __('আজই') : __(':days দিনের মধ্যে', ['days' => $days]);
    }

    /**
     * চেকআউটের জন্য পুরো হিসাব।
     * @return array{net:string, service:string, delivery:string, total:string, days:int, date:string}
     */
    public static function quote(string $paymentType, string $subtotal, string $discount, iterable $products): array
    {
        $net = Money::sub($subtotal, $discount);
        $service = self::serviceCharge($paymentType, $net);
        $delivery = self::deliveryCharge($paymentType, $net);
        $days = self::deliveryDays($paymentType, $products);

        return [
            'net' => $net,
            'service' => $service,
            'delivery' => $delivery,
            'total' => Money::add(Money::add($net, $service), $delivery),
            'days' => $days,
            'date' => now()->addDays($days)->translatedFormat('d M Y'),
        ];
    }
}
