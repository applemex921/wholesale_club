<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShopStock;
use App\Models\User;
use App\Support\Charges;
use App\Support\Money;
use App\Support\SmsText;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * অর্ডারের পুরো লাইফসাইকেল (PDF 6.3 + v1.1):
 *   place()          → অর্ডার তৈরি (কুপন, স্টক রিজার্ভ, ওয়ালেট ডেবিট / ক্রেডিট রিজার্ভ + কিস্তি প্ল্যান + ভাউচার)
 *                       gateway / manual পেমেন্ট হলে status = awaiting_payment
 *   markPaid()       → অনলাইন/ম্যানুয়াল পেমেন্ট যাচাই হলে awaiting_payment → pending
 *   changeStatus()   → pending → confirmed → processing → shipped → delivered (ডেলিভারিতে স্টক কমে, OTP যাচাই)
 *   v4.0: প্রতিটি অর্ডারে সার্ভিস চার্জ + ডেলিভারি চার্জ (Charges), সম্ভাব্য ডেলিভারি তারিখ, ক্যাশব্যাক,
 *         সব ধরনের কেনাকাটায় ভাউচার, client_key দিয়ে একই অর্ডার দুবার হওয়া রোধ।
 *   cancel()         → স্টক release, ওয়ালেট রিফান্ড, ক্রেডিট রিলিজ, প্ল্যান cancelled, ভাউচার void, কুপন ফেরত
 *   expireUnpaid()   → ৩০ মিনিটে অনলাইন পেমেন্ট না হলে অটো-ক্যানসেল (scheduler প্রতি মিনিটে)
 * প্রতিটি স্ট্যাটাস বদল order_status_histories এ লেখা হয় (টাইমলাইন)।
 */
class OrderService
{
    public const PAYMENT_TYPES = ['wallet', 'gateway', 'credit', 'manual', 'reward'];

    public function __construct(
        private StockService $stock,
        private WalletService $wallet,
        private CreditService $credit,
        private InstallmentService $installments,
        private VoucherService $vouchers,
        private SmsService $sms,
        private SequenceService $sequence,
        private CashbackService $cashback,
        private SupplyService $supply,
        private RewardService $rewards,
    ) {
    }

    /**
     * কুপন যাচাই করে ছাড়ের পরিমাণ ফেরত দেয় (চেকআউট পেজের "Apply" বাটন ও place() দুই জায়গায়)।
     */
    public function couponDiscount(?string $code, $subtotal, bool $lock = false, ?User $user = null): array
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return [null, '0.00'];
        }
        $q = Coupon::where('code', $code);
        $coupon = $lock ? $q->lockForUpdate()->first() : $q->first();
        if (! $coupon || $coupon->state() !== 'active') {
            $msg = match ($coupon?->state()) {
                'used' => __('এই কুপন কোড আগেই ব্যবহার করা হয়েছে।'),
                'expired' => __('এই কুপনের মেয়াদ শেষ।'),
                'scheduled' => __('এই কুপন এখনো চালু হয়নি।'),
                default => __('কুপন কোড সঠিক নয়।'),
            };
            throw new BusinessException($msg);
        }
        // v5.0: এলাকাভিত্তিক কুপন — শুধু বাছাই করা জেলা/থানা/শপের দোকানদার ব্যবহার করতে পারবে
        if ($user && ! $coupon->availableIn(\App\Support\Area::of($user))) {
            throw new BusinessException(__('এই কুপন আপনার এলাকায় প্রযোজ্য নয়।'));
        }
        if (Money::cmp($subtotal, $coupon->min_order) < 0) {
            throw new BusinessException(__('এই কুপনের জন্য কমপক্ষে :amount টাকার অর্ডার লাগবে।', ['amount' => Money::format($coupon->min_order)]));
        }

        return [$coupon, $coupon->discountFor($subtotal)];
    }

    /**
     * @param array<int,int> $items  [product_id => qty]
     * @param array $extra daily_amount, photo_path, signature_path, terms_accepted, address, coupon_code, note, placed_by
     */
    public function place(User $shopkeeper, array $items, string $paymentType, array $extra = []): Order
    {
        // v6.0: দাম/মেয়াদ/সর্বনিম্ন অর্ডার — ক্রেতার ধরন (দোকানদার / সাধারণ কাস্টমার) অনুযায়ী
        return \App\Support\Buyer::as($shopkeeper->account_type, fn () => $this->placeFor($shopkeeper, $items, $paymentType, $extra));
    }

    private function placeFor(User $shopkeeper, array $items, string $paymentType, array $extra = []): Order
    {
        $profile = $shopkeeper->profile;
        if (! $profile?->shop_id) {
            throw new BusinessException(__('আপনার এলাকার কোনো শপ নির্ধারিত নেই।'));
        }
        if (! in_array($paymentType, self::PAYMENT_TYPES, true)) {
            throw new BusinessException(__('পেমেন্ট মেথড সঠিক নয়।'));
        }
        // একই ফর্ম দুবার সাবমিট (ডাবল ক্লিক / নেট স্লো) হলে আগের অর্ডারটাই ফেরত — ডুপ্লিকেট অর্ডার/টাকা কাটা হয় না
        $clientKey = isset($extra['client_key']) ? substr(preg_replace('/[^A-Za-z0-9\-]/', '', (string) $extra['client_key']), 0, 64) : null;
        if ($clientKey && ($existing = Order::where('shopkeeper_id', $shopkeeper->id)->where('client_key', $clientKey)->first())) {
            return $existing;
        }
        if ($paymentType === 'credit' && (empty($extra['photo_path']) || empty($extra['signature_path']) || empty($extra['terms_accepted']))) {
            // Business rule 3: ছবি + সিগনেচার + সম্মতি ছাড়া ক্রেডিট অর্ডার হবে না
            throw new BusinessException(__('ক্রেডিট অর্ডারে ছবি, সিগনেচার ও শর্তাবলীতে সম্মতি বাধ্যতামূলক।'));
        }

        // v5.0: ক্রেডিট অর্ডারে লোনের মেয়াদ (১০/২০/৩০ দিন)
        $tenor = null;
        if ($paymentType === 'credit' && InstallmentService::tenorMode()) {
            if (! empty($extra['tenor_days'])) {
                $tenor = InstallmentService::tenor((int) $extra['tenor_days']);
                if (! $tenor) {
                    throw new BusinessException(__('লোনের মেয়াদ সঠিক নয়।'));
                }
            } elseif (empty($extra['daily_amount'])) {
                throw new BusinessException(__('লোনের মেয়াদ বেছে নিন।'));
            }
        }
        $area = \App\Support\Area::of($shopkeeper);

        try {
        $order = DB::transaction(function () use ($shopkeeper, $profile, $items, $paymentType, $extra, $clientKey, $tenor, $area) {
            $lines = [];
            $products = [];
            $subtotal = 0;
            foreach ($items as $productId => $qty) {
                $qty = (int) $qty;
                $product = Product::where('status', 'active')->findOrFail($productId);
                // Business rule 10: শুধু নিজের শপে স্টক থাকা প্রোডাক্ট
                $inShop = ShopStock::where('shop_id', $profile->shop_id)->where('product_id', $productId)->exists();
                if (! $inShop || $qty <= 0 || ! $product->visibleTo()) {
                    throw new BusinessException(__(':name আপনার শপে পাওয়া যায় না।', ['name' => $product->name]));
                }
                // v5.0: জেলাভিত্তিক প্রোডাক্ট — অন্য জেলার প্রোডাক্ট কেনা যাবে না
                if (Setting::enabled('district_products_only') && ! $product->availableIn($area)) {
                    throw new BusinessException(__(':name আপনার জেলায় পাওয়া যায় না।', ['name' => $product->name]));
                }
                $this->assertMoq($product, $qty);
                $products[] = $product;
                $line = Money::toPaisa($product->salePrice()) * $qty; // ছাড়ের পরের দাম
                $subtotal += $line;
                $lines[] = [
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'unit_price' => $product->salePrice(),
                    'qty' => $qty,
                    'line_total' => Money::fromPaisa($line),
                ];
            }
            $subtotalStr = Money::fromPaisa($subtotal);

            // কুপন (lock করে, যাতে একই কোড একসাথে দুজন ব্যবহার করতে না পারে)
            [$coupon, $discount] = $this->couponDiscount($extra['coupon_code'] ?? null, $subtotalStr, true, $shopkeeper);
            // v5.0: সর্বনিম্ন অর্ডার (ছাড়ের পরে পণ্যের দাম) — ক্রেডিট ও মেইন ব্যালেন্স/অনলাইনের আলাদা সীমা
            $minOrder = self::minOrder($paymentType);
            if (Money::toPaisa($minOrder) > 0 && Money::cmp(Money::sub($subtotalStr, $discount), $minOrder) < 0) {
                throw new BusinessException(__('সর্বনিম্ন অর্ডার :amount। আরও কিছু পণ্য যোগ করুন।', ['amount' => Money::format($minOrder)]));
            }
            // ছাড়ের পরে + সার্ভিস চার্জ (ক্যাশ) + ডেলিভারি চার্জ (ক্যাশ/ক্রেডিট আলাদা)
            $quote = Charges::quote($paymentType, $subtotalStr, $discount, $products);
            $total = $quote['total'];

            $down = '0.00';
            if ($paymentType === 'credit') {
                $pct = (float) Setting::get('down_payment_percent', 0);
                if ($pct > 0) {
                    $down = Money::fromPaisa((int) ceil(Money::toPaisa($total) * $pct / 100 / 100) * 100);
                    if (Money::cmp($shopkeeper->fresh()->wallet_balance, $down) < 0) {
                        throw new BusinessException(__('ক্রেডিট অর্ডারে :amount টাকা অগ্রিম (ডাউন-পেমেন্ট) ওয়ালেট থেকে দিতে হবে। আগে ওয়ালেট টপআপ করুন।', ['amount' => Money::format($down)]));
                    }
                }
                $this->credit->assertCanUse($shopkeeper, Money::sub($total, $down));
            }

            $awaiting = in_array($paymentType, ['gateway', 'manual'], true) && Money::toPaisa($total) > 0;
            $order = Order::create([
                'order_no' => $this->sequence->next('order'),
                'country_id' => $shopkeeper->country_id,
                'shopkeeper_id' => $shopkeeper->id,
                'shop_id' => $profile->shop_id,
                'payment_type' => $paymentType,
                'payment_status' => 'unpaid',
                'subtotal' => $subtotalStr,
                'discount' => $discount,
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'service_charge' => $quote['service'],
                'delivery_charge' => $quote['delivery'],
                'expected_delivery_at' => Charges::expectedDate($paymentType, $products),
                'client_key' => $clientKey,
                'total' => $total,
                'down_payment' => $down,
                'status' => $awaiting ? 'awaiting_payment' : 'pending',
                'payment_expires_at' => $paymentType === 'gateway' ? now()->addMinutes((int) Setting::get('online_order_expiry_minutes', 30)) : null,
                'note' => $extra['note'] ?? null,
                'placed_by' => $extra['placed_by'] ?? null,
                'address_snapshot' => $extra['address'] ?? [
                    'business_name' => $profile->business_name,
                    'address' => $profile->address,
                    'upazila' => $profile->upazila?->name_bn,
                    'district' => $profile->upazila?->district?->name_bn,
                    'phone' => $shopkeeper->phone,
                ],
                'photo_path' => $extra['photo_path'] ?? null,
                'signature_path' => $extra['signature_path'] ?? null,
                'photo_hash' => $extra['photo_hash'] ?? null,
                'signature_hash' => $extra['signature_hash'] ?? null,
                'terms_accepted_at' => ! empty($extra['terms_accepted']) ? now() : null,
                // সম্মতির আইনি প্রমাণ (PDF v1.1 A11)
                'consent_at' => ! empty($extra['terms_accepted']) ? now() : null,
                'consent_ip' => ! empty($extra['terms_accepted']) ? request()->ip() : null,
                'consent_user_agent' => ! empty($extra['terms_accepted']) ? substr((string) request()->userAgent(), 0, 250) : null,
                'terms_version' => ! empty($extra['terms_accepted']) ? Setting::get('terms_version') : null,
                'placed_at' => now(),
            ]);
            $order->items()->createMany($lines);
            $order->load('items');

            if ($coupon) {
                $coupon->increment('used_count');
            }

            // স্টক রিজার্ভ (কম থাকলে BusinessException → পুরো ট্রানজ্যাকশন বাতিল)
            $this->stock->reserveForOrder($order);

            // ক্যাশব্যাক অফার থাকলে "pending" রেকর্ড (ডেলিভারি / পুরো কিস্তি শোধের পর ওয়ালেটে জমা)
            $this->cashback->attach($order);

            if ($paymentType === 'wallet' || $paymentType === 'reward' || Money::toPaisa($total) === 0) {
                if (Money::toPaisa($total) > 0) {
                    // v6.0: মেইন ব্যালেন্স থেকে নিলে মেইন ব্যালেন্স কমে, রিওয়ার্ড থেকে নিলে রিওয়ার্ড ব্যালেন্স কমে
                    $paymentType === 'reward'
                        ? $this->rewards->debit($shopkeeper, $total, 'order', $order, 'অর্ডার ' . $order->order_no)
                        : $this->wallet->debit($shopkeeper, $total, 'order', $order, 'অর্ডার ' . $order->order_no);
                }
                $order->update(['payment_status' => 'paid']);
            }

            if ($paymentType === 'credit') {
                if (Money::toPaisa($down) > 0) {
                    $this->wallet->debit($shopkeeper, $down, 'order', $order, 'ডাউন-পেমেন্ট ' . $order->order_no);
                }
                $creditAmount = Money::sub($total, $down);
                $this->credit->reserve($shopkeeper, $creditAmount, $order);
                $plan = $this->installments->createPlan($order, $extra['daily_amount'] ?? 0, $creditAmount, $tenor);
                $order->update(['payment_status' => 'credit', 'service_charge' => $plan->service_charge]);
            }

            $this->history($order, null, $order->status, $order->status === 'awaiting_payment' ? 'পেমেন্টের অপেক্ষায়' : 'অর্ডার দেওয়া হয়েছে');

            return $order;
        });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // একই client_key দিয়ে একই মুহূর্তে দুটো রিকোয়েস্ট — প্রথমটাই থাকবে
            if ($clientKey && ($existing = Order::where('shopkeeper_id', $shopkeeper->id)->where('client_key', $clientKey)->first())) {
                return $existing;
            }
            throw $e;
        }

        // DB কমিট হওয়ার পরে ভাউচার PDF ও SMS — প্রতিটি কেনাকাটায় ইনভয়েস, ক্রেডিটে সাথে এগ্রিমেন্ট
        $this->vouchers->generateAll($order->fresh());
        if ($paymentType === 'credit') {
            $agreement = $order->currentAgreement()->first();
            $this->sms->send($shopkeeper->phone, SmsText::get('voucher_created', ['voucher' => $agreement?->voucher_no, 'daily' => $order->plan->daily_amount]), 'voucher_created', $shopkeeper->id);
        }
        if ($order->status === 'pending') {
            $this->notifyPlaced($order);
            $this->supply->createFor($order->fresh()); // সাপ্লায়ারের কাছে সাপ্লাই অর্ডার
        }

        return $order;
    }

    /** সর্বনিম্ন অর্ডার (সেটিং min_order_amount / min_order_credit) */
    public static function minOrder(string $paymentType): string
    {
        return Money::fromPaisa(Money::toPaisa(\App\Support\Buyer::setting($paymentType === 'credit' ? 'min_order_credit' : 'min_order_amount', 0) ?: 0));
    }

    /** MOQ ও প্যাক সাইজ (PDF v1.1 B4) */
    public function assertMoq(Product $product, int $qty): void
    {
        $min = max(1, (int) $product->min_order_qty);
        $step = max(1, (int) $product->qty_step);
        if ($qty < $min) {
            throw new BusinessException(__(':name: কমপক্ষে :min :unit অর্ডার করতে হবে।', ['name' => $product->name, 'min' => $min, 'unit' => $product->unit]));
        }
        if ($step > 1 && $qty % $step !== 0) {
            throw new BusinessException(__(':name: :step এর গুণিতকে অর্ডার করুন (প্যাক সাইজ)।', ['name' => $product->name, 'step' => $step]));
        }
    }

    private function notifyPlaced(Order $order): void
    {
        $this->sms->send($order->shopkeeper->phone, SmsText::get('order_placed', ['order' => $order->order_no, 'amount' => $order->total]), 'order_placed', $order->shopkeeper_id);
        if ($order->shop?->phone) {
            $this->sms->send($order->shop->phone, SmsText::get('order_placed_shop', ['order' => $order->order_no, 'amount' => $order->total]), 'order_placed_shop');
        }
    }

    /** অনলাইন/ম্যানুয়াল পেমেন্ট যাচাই হলে (PaymentService কল করে) */
    public function markPaid(Order $order, string $note = 'পেমেন্ট যাচাই হয়েছে'): void
    {
        $order->update(['payment_status' => 'paid', 'payment_expires_at' => null]);
        if ($order->status === 'awaiting_payment') {
            $order->update(['status' => 'pending']);
            $this->history($order, 'awaiting_payment', 'pending', $note);
            $this->notifyPlaced($order->fresh());
            $this->supply->createFor($order->fresh());
        }
        // ভাউচারে পেমেন্ট স্ট্যাটাস হালনাগাদ (নতুন ভার্সন)
        \Illuminate\Support\Facades\DB::afterCommit(fn () => $this->vouchers->refresh($order->fresh()));
    }

    /** @param array $shipping ['courier_name' => .., 'tracking_no' => ..] (shipped এর সময়) */
    public function changeStatus(Order $order, string $status, ?string $deliveryOtp = null, ?string $overrideReason = null, array $shipping = []): Order
    {
        if ($status === 'cancelled') {
            throw new BusinessException(__('ক্যানসেলের জন্য ক্যানসেল বাটন ব্যবহার করুন।'));
        }
        if (! $order->canTransitionTo($status)) {
            throw new BusinessException(__(':from থেকে :to এ নেওয়া যাবে না।', ['from' => __('status.' . $order->status), 'to' => __('status.' . $status)]));
        }
        if (in_array($order->payment_type, ['gateway', 'manual'], true) && $order->payment_status !== 'paid') {
            throw new BusinessException(__('অনলাইন পেমেন্ট এখনো সম্পন্ন হয়নি, অর্ডার কনফার্ম করা যাবে না।'));
        }
        if ($status === 'delivered') {
            $this->assertDeliveryOtp($order, $deliveryOtp, $overrideReason);
        }

        $old = $order->status;
        DB::transaction(function () use ($order, $status, $shipping) {
            if ($status === 'delivered') {
                $order->loadMissing('items');
                $this->stock->deliverForOrder($order); // রিজার্ভ থেকে আসল স্টক কমে
            }
            $extra = [];
            if ($status === 'shipped') {
                $extra = array_filter(['courier_name' => $shipping['courier_name'] ?? null, 'tracking_no' => $shipping['tracking_no'] ?? null]);
            }
            $order->update(['status' => $status, $status . '_at' => now()] + $extra);
        });
        $this->history($order, $old, $status, $status === 'shipped' && $order->tracking_no ? trim(($order->courier_name ? $order->courier_name . ' · ' : '') . $order->tracking_no) : null);
        $this->installments->onOrderStatusChanged($order->fresh());
        ActivityLogService::log('order.status_changed', $order, ['status' => $old], ['status' => $status]);

        if ($status === 'delivered') {
            // মেইন ব্যালেন্স/অনলাইন কেনার ক্যাশব্যাক ডেলিভারির পর জমা (ক্রেডিটেরটা পুরো কিস্তি শোধ হলে)
            if ($order->payment_type !== 'credit') {
                $this->cashback->release($order);
                if ($order->cashbackAward?->status === 'credited') {
                    $this->sms->send($order->shopkeeper->phone, SmsText::get('cashback', ['amount' => $order->cashbackAward->amount]), 'cashback', $order->shopkeeper_id);
                }
            }
            // v5.0: সাপ্লায়ারের টাকা পেন্ডিং হিসাবে, কেনাকাটার রিওয়ার্ড, ক্রেডিট লিমিট বৃদ্ধি (মেইন ব্যালেন্স/অনলাইন)
            $fresh = $order->fresh();
            $this->supply->onDelivered($fresh);
            $this->rewards->onPurchase($fresh);
            if ($fresh->payment_type !== 'credit') {
                $this->credit->growFrom($fresh->shopkeeper, Money::sub($fresh->subtotal, $fresh->discount), $fresh, 'কেনাকাটা · অর্ডার ' . $fresh->order_no);
            }
            $this->vouchers->refresh($order->fresh());
        }
        if ($status === 'shipped') {
            $this->supply->onShipped($order);
        }

        if ($status === 'shipped') {
            $this->sms->send($order->shopkeeper->phone, SmsText::get('order_shipped', ['order' => $order->order_no, 'tracking' => trim(($order->courier_name ?? '') . ' ' . ($order->tracking_no ?? ''))]), 'order_status', $order->shopkeeper_id);
        } else {
            $this->sms->send($order->shopkeeper->phone, SmsText::get('order_status', ['order' => $order->order_no, 'status' => __('status.' . $status, [], 'bn')]), 'order_status', $order->shopkeeper_id);
        }

        return $order;
    }

    /** ডেলিভারি OTP লাগবে কিনা (সেটিং delivery_otp_mode: credit / all / none) */
    public function needsDeliveryOtp(Order $order): bool
    {
        return match (Setting::get('delivery_otp_mode', 'credit')) {
            'all' => true,
            'credit' => $order->payment_type === 'credit',
            default => false,
        };
    }

    /** "ডেলিভারির জন্য প্রস্তুত" → দোকানদারের ফোনে ৬ ডিজিট কোড (PDF v1.1 B3) */
    public function sendDeliveryOtp(Order $order): string
    {
        if (! in_array($order->status, ['confirmed', 'processing', 'shipped'], true)) {
            throw new BusinessException(__('কনফার্ম/প্রসেসিং/শিপড অর্ডারেই ডেলিভারি কোড পাঠানো যায়।'));
        }
        if ($order->delivery_otp_sent_at && $order->delivery_otp_sent_at->gt(now()->subSeconds(60))) {
            throw new BusinessException(__('একটু অপেক্ষা করুন, ১ মিনিট পর আবার কোড পাঠাতে পারবেন।'));
        }
        $code = (string) random_int(100000, 999999);
        $order->update(['delivery_otp_hash' => Hash::make($code), 'delivery_otp_sent_at' => now(), 'delivery_otp_verified_at' => null]);
        $this->sms->send($order->shopkeeper->phone, SmsText::get('delivery_otp', ['order' => $order->order_no, 'code' => $code]), 'delivery_otp', $order->shopkeeper_id, true);

        return $code;
    }

    private function assertDeliveryOtp(Order $order, ?string $otp, ?string $overrideReason): void
    {
        if (! $this->needsDeliveryOtp($order)) {
            return;
        }
        $user = auth()->user();
        if ($overrideReason && $user?->isAdmin()) {
            // OTP ছাড়া delivered: শুধু সুপার অ্যাডমিন, কারণসহ লগ
            $order->update(['delivery_override_reason' => $overrideReason]);
            ActivityLogService::log('order.delivery_override', $order, [], ['reason' => $overrideReason]);

            return;
        }
        if (! $order->delivery_otp_hash) {
            throw new BusinessException(__('আগে "ডেলিভারি কোড পাঠান" চাপুন। দোকানদার কোডটি বললে তবেই ডেলিভারড করা যাবে।'));
        }
        if (! $otp || ! Hash::check(trim($otp), $order->delivery_otp_hash)) {
            throw new BusinessException(__('ডেলিভারি কোড সঠিক নয়।'));
        }
        $order->update(['delivery_otp_verified_at' => now()]);
    }

    /** Business rule 7 & 8 + PDF v1.1 6.3 A: ডেলিভারির আগে ক্যানসেল; স্টক/ওয়ালেট/ক্রেডিট সব ফেরত */
    public function cancel(Order $order, string $reason): Order
    {
        DB::transaction(function () use ($order, $reason) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $order->isCancellable()) {
                throw new BusinessException(__('ডেলিভারি/প্রসেসিং শুরু হওয়ার পর অর্ডার ক্যানসেল করা যাবে না।'));
            }
            $order->load('items', 'plan', 'shopkeeper');
            $old = $order->status;

            $this->stock->releaseForOrder($order);

            if ($order->payment_status === 'paid' && Money::toPaisa($order->total) > 0) {
                // যে ব্যালেন্স থেকে কাটা হয়েছিল, সেখানেই ফেরত
                $order->payment_type === 'reward'
                    ? $this->rewards->credit($order->shopkeeper, $order->total, 'refund', $order, 'ক্যানসেল রিফান্ড ' . $order->order_no)
                    : $this->wallet->credit($order->shopkeeper, $order->total, 'refund', $order, 'ক্যানসেল রিফান্ড ' . $order->order_no);
            }

            if ($order->payment_type === 'credit' && $order->plan) {
                $plan = $order->plan;
                $this->credit->release($order->shopkeeper, $this->installments->outstandingPrincipal($plan), $order, 'release', 'অর্ডার ক্যানসেল');
                if (Money::toPaisa($plan->paid_amount) > 0) {
                    // ইতিমধ্যে দেওয়া কিস্তির টাকা ওয়ালেটে ফেরত
                    $this->wallet->credit($order->shopkeeper, $plan->paid_amount, 'refund', $order, 'ক্যানসেল: কিস্তির টাকা ফেরত');
                }
                if (Money::toPaisa($order->down_payment) > 0) {
                    $this->wallet->credit($order->shopkeeper, $order->down_payment, 'refund', $order, 'ক্যানসেল: ডাউন-পেমেন্ট ফেরত');
                }
                $this->installments->cancelPlan($plan);
            }
            $this->vouchers->voidFor($order, 'অর্ডার বাতিল: ' . $reason);
            $this->cashback->cancel($order);
            $this->supply->cancelFor($order);

            // ম্যানুয়াল পেমেন্টের অপেক্ষায় থাকা প্রুফগুলো বাতিল
            $order->paymentRequests()->where('status', 'pending')->update(['status' => 'rejected', 'reject_reason' => 'অর্ডার বাতিল', 'reviewed_at' => now()]);

            // কুপন আবার ব্যবহারযোগ্য
            if ($order->coupon_id) {
                $order->coupon()->where('used_count', '>', 0)->decrement('used_count');
            }

            $order->update([
                'status' => 'cancelled',
                'payment_status' => $order->payment_status === 'paid' ? 'refunded' : $order->payment_status,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
                'cancelled_by' => auth()->id(),
                'payment_expires_at' => null,
            ]);
            $this->history($order, $old, 'cancelled', $reason);
            ActivityLogService::log('order.cancelled', $order, [], ['reason' => $reason]);
        });

        $order->refresh();
        $this->sms->send($order->shopkeeper->phone, SmsText::get('order_cancelled', ['order' => $order->order_no]), 'order_status', $order->shopkeeper_id);

        return $order;
    }

    /** awaiting_payment অর্ডারের মেয়াদ শেষ → অটো-ক্যানসেল + স্টক release + SMS (PDF v1.1 A1) */
    public function expireUnpaid(): int
    {
        $n = 0;
        Order::where('status', 'awaiting_payment')->where('payment_type', 'gateway')
            ->whereNotNull('payment_expires_at')->where('payment_expires_at', '<', now())
            ->each(function (Order $order) use (&$n) {
                try {
                    $this->cancel($order, 'পেমেন্ট না হওয়ায় অটো-ক্যানসেল');
                    $n++;
                } catch (\Throwable $e) {
                    report($e);
                }
            });

        return $n;
    }

    public function history(Order $order, ?string $from, string $to, ?string $note = null): void
    {
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => auth()->id(),
            'note' => $note,
        ]);
    }
}
