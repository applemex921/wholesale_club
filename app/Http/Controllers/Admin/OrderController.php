<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\Shop;
use App\Services\OrderService;
use Illuminate\Http\Request;

/**
 * অর্ডার ম্যানেজমেন্ট: তালিকা (ফিল্টারসহ), বিস্তারিত, স্ট্যাটাস বদল, ক্যানসেল, প্রিন্টযোগ্য ইনভয়েস।
 * শপ ম্যানেজার অন্য শপের অর্ডার খুললে OrderPolicy → 403।
 */
class OrderController extends AdminController
{
    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $orders = Order::with('shopkeeper.profile', 'shop')
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->payment_type, fn ($q, $p) => $q->where('payment_type', $p))
            ->when($request->from, fn ($q, $d) => $q->whereDate('placed_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('placed_at', '<=', $d))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('order_no', 'like', "%{$s}%")
                ->orWhereHas('shopkeeper', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))))
            ->latest('id')->paginate(25)->withQueryString();
        $shops = Shop::orderBy('name')->get(['id', 'name']);

        return view('admin.orders.index', compact('orders', 'shops'));
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);
        $order->load('items', 'shop', 'shopkeeper.profile', 'plan.installments', 'vouchers', 'histories.user', 'paymentRequests.method', 'coupon', 'cashbackAward', 'deliveryMan', 'supplyOrders.supplier', 'supplyOrders.items');

        return view('admin.orders.show', [
            'order' => $order,
            'needsOtp' => $this->orders->needsDeliveryOtp($order),
            // v5.0: ডেলিভারি ম্যান বাছাই (নিজের জেলার)
            'deliveryMen' => in_array($order->status, ['delivered', 'cancelled'], true) ? collect() : DeliveryController::deliveryMen(request()->user()),
        ]);
    }

    public function invoice(Order $order)
    {
        $this->authorize('view', $order);
        $order->load('items', 'shop.upazila', 'shopkeeper.profile');

        return view('admin.orders.invoice', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $this->authorize('manage', $order);
        $data = $request->validate([
            'status' => ['required', 'in:confirmed,processing,shipped,delivered'],
            'delivery_otp' => ['nullable', 'digits:6'],
            'override_reason' => ['nullable', 'string', 'max:255'],
            'courier_name' => ['nullable', 'string', 'max:80'],
            'tracking_no' => ['nullable', 'string', 'max:80'],
        ]);
        $this->orders->changeStatus($order, $data['status'], $data['delivery_otp'] ?? null, $request->user()->isAdmin() ? ($data['override_reason'] ?? null) : null,
            ['courier_name' => $data['courier_name'] ?? null, 'tracking_no' => $data['tracking_no'] ?? null]);

        return back()->with('success', __('অর্ডার স্ট্যাটাস আপডেট হয়েছে।'));
    }

    /** PDF v1.1 B3: ডেলিভারির আগে দোকানদারের ফোনে ৬ ডিজিট কোড; দোকানদার কোড বললে তবেই delivered */
    public function sendDeliveryOtp(Order $order)
    {
        $this->authorize('manage', $order);
        $code = $this->orders->sendDeliveryOtp($order);
        $msg = __('দোকানদারের ফোনে ডেলিভারি কোড পাঠানো হয়েছে।');
        if (app(\App\Services\SmsService::class)->isFake()) {
            $msg = \App\Models\Setting::enabled('otp_show_on_screen')
                ? $msg . ' ' . __('(ডেভেলপমেন্ট মোড — কোড: :code)', ['code' => $code])
                : __('SMS সার্ভিস চালু নেই, তাই কোড দোকানদারের ফোনে যায়নি। সেটআপ → SMS এ API দিন।');
        }

        return back()->with('success', $msg);
    }

    public function cancel(Request $request, Order $order)
    {
        $this->authorize('manage', $order);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->orders->cancel($order, $data['reason']);

        return back()->with('success', __('অর্ডার ক্যানসেল হয়েছে। স্টক/টাকা/ক্রেডিট ফেরত গেছে।'));
    }
}
