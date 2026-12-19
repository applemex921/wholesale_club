<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ShopRequest;
use App\Models\Division;
use App\Models\Shop;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

/** শপ তৈরি/এডিট (শুধু অ্যাডমিন)। প্রতিটি শপ একটি উপজেলার; একজন ম্যানেজার অ্যাসাইন করা যায়। */
class ShopController extends AdminController
{
    public function index(Request $request)
    {
        $shops = Shop::with('upazila.district', 'manager')->withCount('shopkeepers')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.shops.index', compact('shops'));
    }

    public function create()
    {
        return view('admin.shops.form', $this->formData(new Shop(['status' => 'active'])));
    }

    public function store(ShopRequest $request)
    {
        $data = $request->safe()->except(['division_id', 'district_id']);
        $data['is_default'] = $request->boolean('is_default');
        $shop = Shop::create($data);
        ActivityLogService::log('shop.created', $shop, [], $data);

        return redirect()->route('admin.shops.index')->with('success', __('শপ তৈরি হয়েছে।'));
    }

    public function edit(Shop $shop)
    {
        $shop->load('upazila.district');

        return view('admin.shops.form', $this->formData($shop));
    }

    public function update(ShopRequest $request, Shop $shop)
    {
        $data = $request->safe()->except(['division_id', 'district_id']);
        $data['is_default'] = $request->boolean('is_default');
        $old = $shop->only(array_keys($data));
        $shop->update($data);
        ActivityLogService::log('shop.updated', $shop, $old, $data);

        return redirect()->route('admin.shops.index')->with('success', __('শপ আপডেট হয়েছে।'));
    }

    public function destroy(Shop $shop)
    {
        if ($shop->orders()->exists()) {
            return back()->with('error', __('এই শপে অর্ডার আছে; ডিলিট না করে inactive করুন।'));
        }
        $shop->delete();
        ActivityLogService::log('shop.deleted', $shop);

        return back()->with('success', __('শপ ডিলিট হয়েছে।'));
    }

    /**
     * বাংলাদেশের ৬৪ জেলার যেগুলোতে এখনো কোনো শপ নেই, সেগুলোর জন্য জেলা সদরে একটা করে শপ তৈরি।
     * জেলার যে উপজেলায় নিজের শপ নেই, সেখানকার দোকানদার এই জেলা শপে যুক্ত হবে (ShopLocator)।
     * ম্যানেজার পরে শপ এডিট থেকে বা "শপ ম্যানেজার" পেজ থেকে দেওয়া যায়।
     */
    public function createDistrictShops()
    {
        $covered = Shop::join('upazilas', 'upazilas.id', '=', 'shops.upazila_id')->pluck('upazilas.district_id')->unique();
        $created = 0;
        foreach (\App\Models\District::with('upazilas')->whereNotIn('id', $covered)->orderBy('name')->get() as $district) {
            $hq = $district->upazilas->first(fn ($u) => str_contains($u->name, 'Sadar'))
                ?? $district->upazilas->first(fn ($u) => str_starts_with($u->name, $district->name))
                ?? $district->upazilas->first();
            if (! $hq) {
                continue;
            }
            $shop = Shop::create(['name' => $district->name . ' District Shop', 'upazila_id' => $hq->id, 'address' => $district->name . ' Sadar', 'is_default' => true, 'status' => 'active']);
            ActivityLogService::log('shop.created', $shop, [], ['district' => $district->name, 'bulk' => true]);
            $created++;
        }

        return back()->with('success', $created ? __(':count টি জেলায় নতুন শপ তৈরি হয়েছে। এখন প্রতিটি শপে ম্যানেজার দিন।', ['count' => $created]) : __('সব জেলায় আগে থেকেই শপ আছে।'));
    }

    private function formData(Shop $shop): array
    {
        return [
            'shop' => $shop,
            'divisions' => Division::orderBy('name')->get(),
            'managers' => User::where('role', User::ROLE_SHOP_MANAGER)->orderBy('name')->get(),
        ];
    }
}
