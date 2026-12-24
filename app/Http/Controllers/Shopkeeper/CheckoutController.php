<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shopkeeper\CheckoutRequest;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShopStock;
use App\Services\CartService;
use App\Services\CashbackService;
use App\Services\CreditService;
use App\Services\InstallmentService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\Charges;
use App\Support\Features;
use App\Support\ManualProof;
use App\Support\Money;
use App\Support\PrivateImage;
use Illuminate\Http\Request;

/**
 * চেকআউট (PDF 6.3, 6.5 + v1.1):
 *   - কার্ট থেকে, অথবা প্রোডাক্টের "এখনই কিনুন" (Buy Now) থেকে — তখন শুধু সেই প্রোডাক্ট (session: buy_now)
 *   - চেকআউট পেজেই পরিমাণ +/- (MOQ/প্যাক সাইজ মেনে), কুপন কোড Apply
 *   - পেমেন্ট: ওয়ালেট / অনলাইন (সরাসরি বিকাশ বা SSLCommerz) / ম্যানুয়াল (বিকাশ-নগদ-রকেট-ব্যাংকে পাঠিয়ে TrxID + প্রুফ) / ক্রেডিট
 * টাকার সব হিসাব OrderService এ; এখানে শুধু ফর্ম, ফাইল আর রিডাইরেক্ট।
 */
class CheckoutController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    /** প্রোডাক্ট কার্ডের "এখনই কিনুন" → সরাসরি চেকআউট (কার্টের অন্য প্রোডাক্ট ছাড়া) */
    public function buyNow(Request $request)
    {
        $data = $request->validate(['product_id' => ['required', 'integer'], 'qty' => ['nullable', 'integer', 'min:1', 'max:100000']]);
        $product = Product::where('status', 'active')->forBuyer()->findOrFail($data['product_id']);
        $stock = ShopStock::where('shop_id', $request->user()->profile?->shop_id)->where('product_id', $product->id)->first();
        if (! $stock || $stock->available() <= 0) {
            throw new BusinessException(__('এই প্রোডাক্ট এখন স্টকে নেই।'));
        }
        $qty = max((int) ($data['qty'] ?? 1), (int) ($product->min_order_qty ?: 1));
        $request->session()->put('buy_now', [$product->id => min($qty, $stock->available())]);

        return redirect()->route('checkout.show', ['mode' => 'buy']);
    }

    public function show(Request $request, CreditService $credit, InstallmentService $installments)
    {
        $user = $request->user()->load('profile.upazila', 'profile.shop');
        $mode = $request->query('mode') === 'buy' && $request->session()->has('buy_now') ? 'buy' : 'cart';
        $items = $this->sourceItems($request, $mode);
        if (! $items) {
            return redirect()->route($mode === 'buy' ? 'catalog' : 'cart.index')->with('error', __('কার্ট খালি।'));
        }
        $approved = (bool) $user->profile?->isApproved();
        $stocks = ShopStock::where('shop_id', $user->profile?->shop_id)->whereIn('product_id', array_keys($items))->get()->keyBy('product_id');
        $lines = Product::with('images')->whereIn('id', array_keys($items))->where('status', 'active')->get()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'unit' => $p->unit,
            'image' => $p->imageUrl(),
            'price' => (float) $p->salePrice(),
            'compare' => $p->originalPrice() ? (float) $p->originalPrice() : null,
            'qty' => (int) $items[$p->id],
            'stock' => (int) ($stocks[$p->id]?->available() ?? 0),
            'moq' => max(1, (int) $p->min_order_qty),
            'step' => max(1, (int) $p->qty_step),
        ])->values();

        $cashAllowed = $approved || Setting::get('allow_wallet_before_approval') === '1';

        // v4: চার্জ, ডেলিভারি সময় ও ক্যাশব্যাক (পেমেন্ট মেথড অনুযায়ী আলাদা)
        $products = Product::whereIn('id', array_keys($items))->get();
        $cbLines = $products->map(fn ($p) => ['product_id' => $p->id, 'line_total' => Money::fromPaisa(Money::toPaisa($p->salePrice()) * (int) $items[$p->id])])->all();
        $subtotal = Money::fromPaisa(array_sum(array_map(fn ($l) => Money::toPaisa($l['line_total']), $cbLines)));
        $cashback = app(CashbackService::class);
        $charges = [
            'cashChargeType' => Setting::get('cash_service_charge_type'),
            'cashChargePercent' => (float) Setting::get('cash_service_charge_percent', 0),
            'cashChargeFixed' => (float) Setting::get('cash_service_charge_fixed', 0),
            'deliveryCash' => (float) Setting::get('delivery_charge_cash', 0),
            'deliveryCredit' => (float) Setting::get('delivery_charge_credit', 0),
            'freeAbove' => (float) Setting::get('delivery_free_above', 0),
            'daysCash' => Charges::deliveryDays('wallet', $products),
            'daysCredit' => Charges::deliveryDays('credit', $products),
            'dateCash' => Charges::expectedDate('wallet', $products)->translatedFormat('d M Y'),
            'dateCredit' => Charges::expectedDate('credit', $products)->translatedFormat('d M Y'),
            'cashback' => collect(['wallet', 'gateway', 'manual', 'credit', 'reward'])
                ->mapWithKeys(fn ($t) => [$t => (float) $cashback->best($user->id, $t, $cbLines, $subtotal, '0.00')[1]])->all(),
        ];
        $eligibility = $approved ? $credit->eligibility($user) : ['ok' => false, 'reason' => __('অনুমোদনের পর চালু হবে'), 'code' => 'account'];

        $user->loadMissing('profile.upazila.district');
        return view('shopkeeper.checkout', [
            'user' => $user,
            // v6.1: ঠিকানার বিভাগ/জেলা/উপজেলা বাছাই (ইউজারের দেশ, না থাকলে সব)
            'divisions' => \App\Models\Division::when($user->country_id, fn ($q) => $q->where('country_id', $user->country_id))->orderBy('name')->get(),
            'mode' => $mode,
            'lines' => $lines,
            'approved' => $approved,
            'cashAllowed' => $cashAllowed,
            'account' => $approved ? $credit->account($user) : null,
            'chargeType' => Setting::get('service_charge_type'),
            'chargePercent' => (float) Setting::get('service_charge_percent'),
            'chargeFixed' => (float) Setting::get('service_charge_fixed'),
            'downPercent' => (float) Setting::get('down_payment_percent', 0),
            'presets' => array_filter(array_map('trim', explode(',', (string) Setting::get('daily_installment_presets')))),
            'minDaily' => Setting::get('min_daily_installment'),
            'maxDaily' => Setting::get('max_daily_installment'),
            'terms' => \App\Support\Agreement::get('agr_terms'), // v6.1: অ্যাডমিন → এগ্রিমেন্ট পেজের শর্তাবলী
            'gateways' => PaymentService::onlineGateways(),
            'manualMethods' => Setting::enabled('manual_payment_enabled') ? PaymentMethod::active()->get() : collect(),
            'couponsEnabled' => Features::on('sk.coupons'),
            'charges' => $charges,
            'eligibility' => $eligibility,
            'clientKey' => (string) \Illuminate\Support\Str::uuid(),
            // v5.0
            'tenorMode' => InstallmentService::tenorMode(),
            'tenors' => InstallmentService::tenors(),
            'minCash' => (float) OrderService::minOrder('wallet'),
            'minCredit' => (float) OrderService::minOrder('credit'),
        ]);
    }

    /** কুপন "Apply" (AJAX) — সাবটোটাল সার্ভারে হিসাব হয়, ব্রাউজারের দাম বিশ্বাস করা হয় না */
    public function coupon(Request $request, OrderService $orders)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:30'], 'items' => ['required', 'array'], 'items.*' => ['integer', 'min:0']]);
        $subtotal = 0;
        foreach (Product::whereIn('id', array_keys($data['items']))->get() as $p) {
            $subtotal += Money::toPaisa($p->salePrice()) * (int) $data['items'][$p->id];
        }
        try {
            [$coupon, $discount] = $orders->couponDiscount($data['code'], Money::fromPaisa($subtotal), false, $request->user());
        } catch (BusinessException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'code' => $coupon->code,
            'discount' => (float) $discount,
            'message' => __('কুপন প্রয়োগ হয়েছে: :amount টাকা ছাড়', ['amount' => Money::format($discount)]),
        ]);
    }

    public function place(CheckoutRequest $request, OrderService $orders, PaymentService $payments)
    {
        $user = $request->user()->load('profile.upazila');
        $data = $request->validated();
        $type = $data['payment_type'];
        $mode = $request->input('mode') === 'buy' && $request->session()->has('buy_now') ? 'buy' : 'cart';

        // শুধু কার্ট/Buy-Now এর প্রোডাক্ট; পরিমাণ চেকআউট পেজ থেকে
        $allowed = $this->sourceItems($request, $mode);
        $items = array_filter(array_intersect_key(array_map('intval', $data['items']), $allowed));
        if (! $items) {
            return redirect()->route('cart.index')->with('error', __('কার্ট খালি।'));
        }

        // সুপার অ্যাডমিন এই পেমেন্ট মেথড বন্ধ রাখলে (ফিচার পারমিশন: sk.pay_*)
        $feature = ['manual' => 'sk.pay_manual'][$type] ?? 'sk.pay_' . $type;
        if (! Features::on($feature)) {
            throw new BusinessException(__('এই পেমেন্ট মেথড বর্তমানে বন্ধ আছে।'));
        }
        if ($type !== 'credit' && ! $user->profile?->isApproved() && Setting::get('allow_wallet_before_approval') !== '1') {
            throw new BusinessException(__('অ্যাকাউন্ট অনুমোদনের আগে অর্ডার করা যাবে না।'));
        }
        if ($type === 'gateway' && ! PaymentService::onlineGateways()) {
            throw new BusinessException(__('অনলাইন পেমেন্ট এখন চালু নেই। অন্য মেথড বাছাই করুন।'));
        }

        // v6.1: ডেলিভারি ঠিকানা — জেলা, উপজেলা, এলাকা/পাড়া, বাসা নং, ঠিকানার নোট
        $upazila = ! empty($data['upazila_id']) ? \App\Models\Upazila::with('district')->find($data['upazila_id']) : $user->profile?->upazila?->loadMissing('district');
        $extra = [
            'address' => [
                'name' => $data['customer_name'],
                'business_name' => $data['business_name'] ?? null ?: ($user->profile?->business_name ?: $user->name),
                'house_no' => $data['house_no'] ?? null,
                'address' => $data['address'],
                'address_note' => $data['address_note'] ?? null,
                'upazila_id' => $upazila?->id,
                'upazila' => $upazila?->name_bn,
                'district' => $upazila?->district?->name_bn,
                'phone' => $data['contact_phone'],
                'alt_phone' => $data['alt_phone'] ?? null,
            ],
            'coupon_code' => Features::on('sk.coupons') ? ($data['coupon_code'] ?? null) : null,
            'note' => $data['note'] ?? null,
            'client_key' => $data['client_key'] ?? null, // একই ফর্ম দুবার সাবমিট হলে দ্বিতীয় অর্ডার হবে না
        ];

        $files = [];
        if ($type === 'credit') {
            PrivateImage::assertSignature($data['signature_data']);
            $files[] = $extra['photo_path'] = $request->hasFile('photo_file')
                ? PrivateImage::fromUpload($request->file('photo_file'), 'orders/photos')
                : PrivateImage::fromDataUri($data['photo_data'], 'orders/photos');
            $files[] = $extra['signature_path'] = PrivateImage::fromDataUri($data['signature_data'], 'orders/signatures');
            $extra['photo_hash'] = PrivateImage::hash($extra['photo_path']);
            $extra['signature_hash'] = PrivateImage::hash($extra['signature_path']);
            $extra['daily_amount'] = $data['daily_amount'] ?? null;
            $extra['tenor_days'] = InstallmentService::tenorMode() ? ($data['tenor_days'] ?? null) : null; // v5.0
            $extra['terms_accepted'] = true;
        }

        $proof = null;
        if ($type === 'manual') {
            $proof = ManualProof::fromRequest($request);
            $files[] = $proof[3];
        }

        try {
            $order = $orders->place($user, $items, $type, $extra);
            if ($proof && $order->status === 'awaiting_payment') {
                [$method, $trx, $sender, $path] = $proof;
                $payments->submitManual($user, 'order', $method, $order->total, $trx, $sender, $path, $order);
            }
        } catch (\Throwable $e) {
            if (isset($order)) {
                // প্রুফে সমস্যা (যেমন একই TrxID) → অর্ডার থাকবে, অর্ডার পেজ থেকে আবার প্রুফ দেবে
                $this->clearSource($request, $mode);

                return redirect()->route('orders.show', $order)->with('error', $e->getMessage());
            }
            PrivateImage::delete(...array_filter($files)); // অর্ডার না হলে ফাইলগুলো রাখার দরকার নেই
            throw $e;
        }
        $this->clearSource($request, $mode);
        // v6.1: Facebook Pixel / Google Analytics — অর্ডার হয়েছে (Purchase)
        \App\Support\Seo::event('Purchase', ['value' => (float) $order->total, 'currency' => 'BDT', 'content_type' => 'product', 'num_items' => (int) $order->items()->sum('qty'), 'order_id' => $order->order_no]);

        if ($type === 'gateway' && $order->status === 'awaiting_payment') {
            try {
                return redirect()->away($payments->initiate($user, 'order', $order->total, null, $order, $data['online_gateway'] ?? null));
            } catch (BusinessException $e) {
                return redirect()->route('orders.show', $order)->with('error', $e->getMessage() . __(' অর্ডার পেজ থেকে আবার পেমেন্ট করুন।'));
            }
        }

        $msg = match ($type) {
            'credit' => __('ক্রেডিট অর্ডার হয়েছে। ভাউচার তৈরি হয়েছে, নিচ থেকে ডাউনলোড করতে পারবেন।'),
            'manual' => __('অর্ডার হয়েছে। আপনার পেমেন্ট যাচাই হলে অর্ডার কনফার্ম হবে।'),
            'reward' => __('অর্ডার হয়েছে। রিওয়ার্ড ব্যালেন্স থেকে টাকা কাটা হয়েছে।'),
            default => __('অর্ডার হয়েছে। মেইন ব্যালেন্স থেকে টাকা কাটা হয়েছে।'),
        };

        return redirect()->route('orders.show', $order)->with('success', $msg);
    }

    /** [product_id => qty] — কার্ট বা Buy Now সেশন থেকে */
    private function sourceItems(Request $request, string $mode): array
    {
        if ($mode === 'buy') {
            return (array) $request->session()->get('buy_now', []);
        }

        return $this->cart->toOrderItems($this->cart->lines($request->user()));
    }

    private function clearSource(Request $request, string $mode): void
    {
        $mode === 'buy' ? $request->session()->forget('buy_now') : $this->cart->clear($request->user());
    }
}
