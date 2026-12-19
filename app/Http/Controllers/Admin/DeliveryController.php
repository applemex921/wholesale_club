<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessException;
use App\Models\Order;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\OrderService;
use App\Services\SmsService;
use App\Support\SmsText;
use App\Support\Zone;
use Illuminate\Http\Request;

/**
 * v5.0 ডেলিভারি:
 *   index()/assign() → অ্যাডমিন, জোনাল ম্যানেজার (নিজের জেলা), শপ ম্যানেজার (নিজের শপ) অর্ডারে ডেলিভারি ম্যান দেয়
 *   dashboard()      → ডেলিভারি ম্যানের প্যানেল: আমার ডেলিভারি, কোন সাপ্লায়ার থেকে মাল নিতে হবে
 *   pickup()         → "মাল নিয়েছি" → অর্ডার shipped (সাপ্লাই অর্ডার handed_over)
 *   otp() / deliver() → দোকানদারের কোড মিলিয়ে delivered → কিস্তি শুরু, সাপ্লায়ারের টাকা পেন্ডিং, রিওয়ার্ড
 */
class DeliveryController extends AdminController
{
    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('tab', 'unassigned');
        $q = Order::with('shop:id,name', 'shopkeeper:id,name,phone', 'deliveryMan:id,name,phone', 'supplyOrders.supplier:id,business_name')
            ->whereIn('status', $tab === 'delivered' ? ['delivered'] : ['pending', 'confirmed', 'processing', 'shipped'])
            ->when($user->isShopManager(), fn ($w) => $w->where('shop_id', $user->managedShopId()))
            ->when($user->isZonalManager() || $request->district_id, fn ($w) => $w->whereIn('shop_id', Zone::shopIds(Zone::districtId($user)) ?: [0]))
            ->when($tab === 'unassigned', fn ($w) => $w->whereNull('delivery_man_id'))
            ->when($tab === 'assigned', fn ($w) => $w->whereNotNull('delivery_man_id')->whereNull('picked_up_at'))
            ->when($tab === 'on_way', fn ($w) => $w->whereNotNull('picked_up_at')->where('status', 'shipped'))
            ->latest('id');

        return view('admin.deliveries.index', [
            'orders' => $q->paginate(30)->withQueryString(),
            'tab' => $tab,
            'men' => self::deliveryMen($user),
        ]);
    }

    public function assign(Request $request, Order $order, SmsService $sms)
    {
        $user = $request->user();
        abort_unless(Zone::ownsOrder($user, $order), 403);
        $data = $request->validate(['delivery_man_id' => ['nullable', 'integer']]);
        $man = $data['delivery_man_id'] ? self::deliveryMen($user)->firstWhere('id', (int) $data['delivery_man_id']) : null;
        if ($data['delivery_man_id'] && ! $man) {
            throw new BusinessException(__('এই ডেলিভারি ম্যানকে দেওয়া যাবে না।'));
        }
        if (in_array($order->status, ['delivered', 'cancelled'], true)) {
            throw new BusinessException(__('এই অর্ডারে আর ডেলিভারি ম্যান বদলানো যাবে না।'));
        }
        $old = $order->delivery_man_id;
        $order->update(['delivery_man_id' => $man?->id, 'assigned_at' => $man ? now() : null]);
        ActivityLogService::log('order.delivery_assigned', $order, ['delivery_man_id' => $old], ['delivery_man_id' => $man?->id]);
        if ($man) {
            $sms->send($man->phone, SmsText::get('delivery_assigned', ['order' => $order->order_no]), 'delivery_assigned', $man->id);
        }

        return back()->with('success', $man ? __(':name কে ডেলিভারির দায়িত্ব দেওয়া হয়েছে।', ['name' => $man->name]) : __('ডেলিভারি ম্যান সরানো হয়েছে।'));
    }

    /** এই ইউজার কোন ডেলিভারি ম্যানদের দায়িত্ব দিতে পারে (জোনাল/শপ ম্যানেজার: নিজের জেলার) */
    public static function deliveryMen(User $user)
    {
        $district = $user->isZonalManager() ? $user->district_id : ($user->isShopManager() ? \App\Support\Area::of($user)['district_id'] : null);

        return User::where('role', User::ROLE_DELIVERY_MAN)->where('status', 'active')
            ->when($district, fn ($q) => $q->where(fn ($w) => $w->where('district_id', $district)->orWhereNull('district_id')))
            ->with('upazila:id,name,name_bn')->orderBy('name')->get();
    }

    // ================= ডেলিভারি ম্যানের প্যানেল =================
    public function dashboard(Request $request)
    {
        $me = $request->user();
        $base = Order::where('delivery_man_id', $me->id);

        return view('admin.deliveries.dashboard', [
            'active' => (clone $base)->whereIn('status', ['pending', 'confirmed', 'processing', 'shipped'])
                ->with('items', 'shop', 'shopkeeper.profile.upazila', 'supplyOrders.supplier.upazila', 'supplyOrders.items')->orderBy('assigned_at')->get(),
            'done' => (clone $base)->where('status', 'delivered')->with('shop:id,name', 'shopkeeper:id,name')->latest('delivered_at')->limit(20)->get(),
            'stats' => [
                'active' => (clone $base)->whereIn('status', ['pending', 'confirmed', 'processing', 'shipped'])->count(),
                'on_way' => (clone $base)->where('status', 'shipped')->count(),
                'today' => (clone $base)->where('status', 'delivered')->whereDate('delivered_at', today())->count(),
                'month' => (clone $base)->where('status', 'delivered')->where('delivered_at', '>=', now()->startOfMonth())->count(),
            ],
        ]);
    }

    public function pickup(Request $request, Order $order)
    {
        $this->mine($order);
        if ($order->status === 'pending') {
            throw new BusinessException(__('অর্ডার এখনো কনফার্ম হয়নি।'));
        }
        if ($order->status === 'confirmed') {
            $this->orders->changeStatus($order, 'processing');
            $order->refresh();
        }
        if ($order->status === 'processing') {
            $this->orders->changeStatus($order, 'shipped', null, null, ['courier_name' => $request->user()->name, 'tracking_no' => $order->order_no]);
        }
        $order->update(['picked_up_at' => $order->picked_up_at ?? now()]);

        return back()->with('success', __('মাল নিয়েছেন — অর্ডার পথে আছে।'));
    }

    public function otp(Order $order)
    {
        $this->mine($order);
        $code = $this->orders->sendDeliveryOtp($order);
        $msg = __('দোকানদারের ফোনে ডেলিভারি কোড পাঠানো হয়েছে।');
        if (app(SmsService::class)->isFake() && \App\Models\Setting::enabled('otp_show_on_screen')) {
            $msg .= ' ' . __('(ডেভেলপমেন্ট মোড — কোড: :code)', ['code' => $code]);
        }

        return back()->with('success', $msg);
    }

    public function deliver(Request $request, Order $order)
    {
        $this->mine($order);
        $data = $request->validate(['delivery_otp' => ['nullable', 'digits:6'], 'delivery_note' => ['nullable', 'string', 'max:300']]);
        if ($order->status !== 'shipped') {
            throw new BusinessException(__('আগে "মাল নিয়েছি" চাপুন।'));
        }
        $this->orders->changeStatus($order, 'delivered', $data['delivery_otp'] ?? null);
        $order->update(['delivery_note' => $data['delivery_note'] ?? null]);

        return back()->with('success', __('ডেলিভারি সম্পন্ন হয়েছে। ধন্যবাদ!'));
    }

    private function mine(Order $order): void
    {
        abort_unless((int) $order->delivery_man_id === (int) auth()->id(), 403);
    }
}
