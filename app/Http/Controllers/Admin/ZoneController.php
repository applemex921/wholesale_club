<?php

namespace App\Http\Controllers\Admin;

use App\Models\District;
use App\Models\Installment;
use App\Models\Order;
use App\Models\Shop;
use App\Models\Supplier;
use App\Models\Upazila;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\OrderService;
use App\Support\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * v5.0 জোনাল ম্যানেজারের জেলা প্যানেল (/admin/zone)। প্রতিটি জেলার আলাদা প্যানেল:
 *   dashboard → জেলার বিক্রি, অর্ডার, দোকানদার, বকেয়া, শপভিত্তিক হিসাব, থানাভিত্তিক ফিল্ড অফিসার
 *   orders    → জেলার অর্ডার: কনফার্ম, ডেলিভারি ম্যান দেওয়া, ডেলিভারি স্ট্যাটাস
 *   shopkeepers, suppliers → জেলার দোকানদার ও সাপ্লায়ার
 *   team      → থানার ফিল্ড অফিসার ও ডেলিভারি ম্যান তৈরি/এডিট (শুধু নিজের জেলায়)
 * অ্যাডমিন ?district_id=.. দিয়ে যেকোনো জেলার প্যানেল দেখতে পারে।
 */
class ZoneController extends AdminController
{
    private function district(): ?District
    {
        $id = Zone::districtId();
        if (auth()->user()->isZonalManager() && $id === -1) {
            abort(403, __('আপনাকে কোনো জেলা দেওয়া হয়নি। অ্যাডমিনের সাথে যোগাযোগ করুন।'));
        }

        return $id ? District::find($id) : null;
    }

    public function dashboard()
    {
        $district = $this->district();
        if (! $district) {
            return view('admin.zone.pick', ['districts' => District::orderBy('name')->get()]);
        }
        $shopIds = Zone::shopIds($district->id) ?: [0];
        $orders = Order::whereIn('shop_id', $shopIds);
        $delivered = (clone $orders)->where('status', 'delivered');
        $months = collect(range(5, 0))->map(function ($i) use ($shopIds) {
            $m = now()->startOfMonth()->subMonths($i);
            $q = Order::whereIn('shop_id', $shopIds)->where('status', 'delivered')->whereBetween('delivered_at', [$m, $m->copy()->endOfMonth()]);

            return ['label' => $m->translatedFormat('M'), 'sales' => (float) $q->sum('subtotal') - (float) $q->sum('discount')];
        });
        $upazilas = Upazila::where('district_id', $district->id)->orderBy('name')->get();
        $officers = User::where('role', User::ROLE_FIELD_OFFICER)->whereIn('upazila_id', $upazilas->pluck('id'))->get()->groupBy('upazila_id');
        $shops = Shop::whereIn('id', $shopIds)->with('manager:id,name')->get()->map(function ($s) {
            $q = Order::where('shop_id', $s->id)->where('status', 'delivered')->where('delivered_at', '>=', now()->startOfMonth());

            return ['shop' => $s, 'sales' => (float) $q->sum('subtotal') - (float) $q->sum('discount'), 'orders' => $q->count(),
                'pending' => Order::where('shop_id', $s->id)->where('status', 'pending')->count()];
        })->sortByDesc('sales')->values();

        return view('admin.zone.dashboard', [
            'district' => $district,
            'stats' => [
                'sales_month' => (float) (clone $delivered)->where('delivered_at', '>=', now()->startOfMonth())->sum('subtotal') - (float) (clone $delivered)->where('delivered_at', '>=', now()->startOfMonth())->sum('discount'),
                'orders_today' => (clone $orders)->whereDate('created_at', today())->count(),
                'pending' => (clone $orders)->where('status', 'pending')->count(),
                'unassigned' => (clone $orders)->whereIn('status', ['confirmed', 'processing'])->whereNull('delivery_man_id')->count(),
                'on_way' => (clone $orders)->where('status', 'shipped')->count(),
                'shopkeepers' => Zone::shopkeepers($district->id)->count(),
                'overdue' => Installment::where('status', 'overdue')->whereHas('plan', fn ($q) => $q->where('status', 'active')->whereHas('order', fn ($o) => $o->whereIn('shop_id', $shopIds)))->count(),
                'suppliers' => Supplier::where('district_id', $district->id)->count(),
                'delivery_men' => User::where('role', User::ROLE_DELIVERY_MAN)->where('district_id', $district->id)->count(),
            ],
            'months' => $months,
            'shops' => $shops,
            'upazilas' => $upazilas,
            'officers' => $officers,
            'recent' => (clone $orders)->with('shopkeeper:id,name', 'shop:id,name', 'deliveryMan:id,name')->latest('id')->limit(8)->get(),
        ]);
    }

    public function orders(Request $request)
    {
        $district = $this->district();
        abort_unless($district, 404);
        $orders = Zone::orders($district->id)->with('shop:id,name', 'shopkeeper:id,name,phone', 'deliveryMan:id,name', 'supplyOrders.supplier:id,business_name')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where('order_no', 'like', "%{$s}%"))
            ->latest('id')->paginate(25)->withQueryString();
        $men = User::where('role', User::ROLE_DELIVERY_MAN)->where('status', 'active')
            ->where(fn ($w) => $w->where('district_id', $district->id)->orWhereNull('district_id'))->orderBy('name')->get(['id', 'name']);

        return view('admin.zone.orders', compact('district', 'orders', 'men'));
    }

    /** কনফার্ম / প্রসেসিং (ডেলিভারি ম্যানের কাজ বাদে) */
    public function status(Request $request, Order $order, OrderService $service)
    {
        abort_unless(Zone::ownsOrder($request->user(), $order), 403);
        $data = $request->validate(['status' => ['required', 'in:confirmed,processing']]);
        $service->changeStatus($order, $data['status']);

        return back()->with('success', __('অর্ডার স্ট্যাটাস আপডেট হয়েছে।'));
    }

    public function shopkeepers(Request $request)
    {
        $district = $this->district();
        abort_unless($district, 404);
        $rows = Zone::shopkeepers($district->id)->with('profile.upazila', 'profile.shop:id,name', 'creditAccount')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.zone.shopkeepers', compact('district', 'rows'));
    }

    public function suppliers()
    {
        $district = $this->district();
        abort_unless($district, 404);
        $rows = Supplier::where('district_id', $district->id)->with('user:id,name,phone', 'upazila')
            ->withCount(['supplyOrders as open_orders' => fn ($q) => $q->whereIn('status', ['new', 'accepted', 'ready'])])->orderBy('business_name')->get();

        return view('admin.zone.suppliers', compact('district', 'rows'));
    }

    public function team()
    {
        $district = $this->district();
        abort_unless($district, 404);
        $upazilas = Upazila::where('district_id', $district->id)->orderBy('name')->get();

        return view('admin.zone.team', [
            'district' => $district,
            'upazilas' => $upazilas,
            'officers' => User::where('role', User::ROLE_FIELD_OFFICER)->where(fn ($q) => $q->where('district_id', $district->id)->orWhereIn('upazila_id', $upazilas->pluck('id')))->with('upazila')->orderBy('name')->get(),
            'men' => User::where('role', User::ROLE_DELIVERY_MAN)->where('district_id', $district->id)->with('upazila')->withCount(['deliveries as active_count' => fn ($q) => $q->whereIn('status', ['confirmed', 'processing', 'shipped'])])->orderBy('name')->get(),
        ]);
    }

    public function storeMember(Request $request)
    {
        $district = $this->district();
        abort_unless($district, 404);
        $data = $this->memberRules($request, $district);
        $member = User::create($data + ['district_id' => $district->id, 'phone_verified_at' => now(), 'status' => 'active']);
        ActivityLogService::log('zone.member_created', $member, [], ['role' => $member->role, 'district' => $district->name]);

        return back()->with('success', __(':role তৈরি হয়েছে।', ['role' => $member->roleLabel()]));
    }

    public function updateMember(Request $request, User $member)
    {
        $district = $this->district();
        abort_unless($district && in_array($member->role, [User::ROLE_FIELD_OFFICER, User::ROLE_DELIVERY_MAN], true), 404);
        abort_unless((int) $member->district_id === $district->id || Upazila::whereKey($member->upazila_id)->value('district_id') == $district->id, 403);
        $data = $this->memberRules($request, $district, $member);
        unset($data['role']); // রোল বদলানো যায় না
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['status'] = $request->input('status') === 'blocked' ? 'blocked' : 'active';
        $member->update($data + ['district_id' => $district->id]);

        return back()->with('success', __('আপডেট হয়েছে।'));
    }

    private function memberRules(Request $request, District $district, ?User $member = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users', 'phone')->ignore($member?->id)],
            'password' => [$member ? 'nullable' : 'required', Password::min(8)],
            'role' => [$member ? 'nullable' : 'required', 'in:field_officer,delivery_man'],
            'upazila_id' => [$request->input('role', $member?->role) === 'field_officer' ? 'required' : 'nullable', Rule::exists('upazilas', 'id')->where('district_id', $district->id)],
        ], ['phone.regex' => __('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (01XXXXXXXXX)।')]);
    }
}
