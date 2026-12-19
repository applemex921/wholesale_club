<?php

namespace App\Http\Controllers\Admin;

use App\Models\Coupon;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

/**
 * কুপন কোড (শুধু সুপার অ্যাডমিন)। আনলিমিটেড কোড বানানো যায়; প্রতিটা কোড ডিফল্টে মাত্র ১ বার ব্যবহারযোগ্য।
 * "একসাথে অনেক কোড" দিয়ে একবারে ১–৫০০টা র‍্যান্ডম কোড তৈরি হয় (যেমন ৫০ জন দোকানদারকে আলাদা কোড দিতে)।
 */
class CouponController extends AdminController
{
    public function index(Request $request)
    {
        $coupons = Coupon::withCount('orders')
            ->when($request->q, fn ($q, $s) => $q->where('code', 'like', '%' . strtoupper($s) . '%'))
            ->when($request->state === 'used', fn ($q) => $q->whereColumn('used_count', '>=', 'usage_limit'))
            ->when($request->state === 'unused', fn ($q) => $q->whereColumn('used_count', '<', 'usage_limit'))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.coupons.index', [
            'coupons' => $coupons,
            'stats' => [
                'total' => Coupon::count(),
                'used' => Coupon::whereColumn('used_count', '>=', 'usage_limit')->count(),
                'discount' => \App\Models\Order::whereNotNull('coupon_id')->where('status', '!=', 'cancelled')->sum('discount'),
            ],
        ]);
    }

    public function create()
    {
        return view('admin.coupons.form', ['coupon' => new Coupon(['type' => 'fixed', 'usage_limit' => 1, 'is_active' => true, 'min_order' => 0])]);
    }

    public function store(Request $request)
    {
        $data = $this->rules($request);
        $count = (int) $request->input('bulk_count', 1);
        $prefix = strtoupper((string) $request->input('prefix', ''));

        if ($count > 1 || ! $request->filled('code')) {
            $request->validate(['bulk_count' => ['required', 'integer', 'min:1', 'max:500'], 'prefix' => ['nullable', 'alpha_num', 'max:10']]);
            $made = 0;
            while ($made < $count) {
                $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // O/0, I/1 বাদ — পড়তে ভুল হয় না
                $code = $prefix;
                for ($i = 0; $i < 8; $i++) {
                    $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                }
                if (Coupon::where('code', $code)->exists()) {
                    continue;
                }
                Coupon::create($data + ['code' => $code, 'created_by' => auth()->id()])->syncAreasFrom($request);
                $made++;
            }
            ActivityLogService::log('coupon.bulk_created', null, [], ['count' => $count, 'prefix' => $prefix]);

            return redirect()->route('admin.coupons.index')->with('success', __(':countটি কুপন কোড তৈরি হয়েছে।', ['count' => $count]));
        }

        $request->validate(['code' => ['required', 'alpha_dash', 'max:30', 'unique:coupons,code']]);
        $coupon = Coupon::create($data + ['code' => $request->code, 'created_by' => auth()->id()]);
        $coupon->syncAreasFrom($request);
        ActivityLogService::log('coupon.created', $coupon);

        return redirect()->route('admin.coupons.index')->with('success', __('কুপন তৈরি হয়েছে: :code', ['code' => $coupon->code]));
    }

    public function edit(Coupon $coupon)
    {
        return view('admin.coupons.form', compact('coupon'));
    }

    public function update(Request $request, Coupon $coupon)
    {
        $data = $this->rules($request);
        $request->validate(['code' => ['required', 'alpha_dash', 'max:30', 'unique:coupons,code,' . $coupon->id]]);
        $data['code'] = $request->code;
        if ($data['usage_limit'] < $coupon->used_count) {
            $data['usage_limit'] = $coupon->used_count;
        }
        $coupon->update($data);
        $coupon->syncAreasFrom($request);
        ActivityLogService::log('coupon.updated', $coupon);

        return redirect()->route('admin.coupons.index')->with('success', __('কুপন আপডেট হয়েছে।'));
    }

    public function destroy(Coupon $coupon)
    {
        if ($coupon->used_count > 0) {
            $coupon->update(['is_active' => false]);

            return back()->with('success', __('কুপনটি ব্যবহার হয়েছে, তাই ডিলিট না করে বন্ধ করা হলো।'));
        }
        $coupon->delete();
        ActivityLogService::log('coupon.deleted', $coupon);

        return back()->with('success', __('কুপন ডিলিট হয়েছে।'));
    }

    private function rules(Request $request): array
    {
        $data = $request->validate([
            'description' => ['nullable', 'string', 'max:200'],
            'type' => ['required', 'in:fixed,percent'],
            'value' => ['required', 'numeric', 'min:1', $request->type === 'percent' ? 'max:100' : 'max:10000000'],
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['required', 'integer', 'min:1', 'max:100000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ] + Coupon::areaRules());
        unset($data['area_scope'], $data['area_districts'], $data['area_upazilas'], $data['area_shops']);
        $data['min_order'] = $data['min_order'] ?? 0;
        $data['max_discount'] = ($data['max_discount'] ?? null) ?: null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
