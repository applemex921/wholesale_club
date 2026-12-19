<?php

namespace App\Http\Controllers\Admin;

use App\Models\CashbackAward;
use App\Models\CashbackOffer;
use App\Models\Product;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

/**
 * ক্যাশব্যাক অফার / ক্যাম্পেইন (অ্যাডমিন):
 *   শতাংশ বা ফিক্সড, সর্বনিম্ন কেনা, প্রোডাক্টভিত্তিক, কোন পেমেন্টে (মেইন ব্যালেন্স / ক্যাশ / ক্রেডিট / সব),
 *   শুরু ও শেষ তারিখ, একজন কতবার, মোট বাজেট। নিচে দোকানদারভিত্তিক ক্যাশব্যাক হিস্টরি।
 */
class CashbackController extends AdminController
{
    public function index(Request $request)
    {
        $offers = CashbackOffer::withCount(['awards as used_count' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->withSum(['awards as given' => fn ($q) => $q->where('status', 'credited')], 'amount')
            ->withSum(['awards as pending_sum' => fn ($q) => $q->where('status', 'pending')], 'amount')
            ->latest('id')->get();
        $awards = CashbackAward::with(['offer:id,name', 'user:id,name,phone', 'order:id,order_no,payment_type'])
            ->when($request->query('q'), fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('phone', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%")))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest('id')->paginate(20)->withQueryString();
        $stats = [
            'credited' => (string) CashbackAward::where('status', 'credited')->sum('amount'),
            'pending' => (string) CashbackAward::where('status', 'pending')->sum('amount'),
            'running' => CashbackOffer::running()->count(),
            'users' => CashbackAward::where('status', 'credited')->distinct('user_id')->count('user_id'),
        ];

        return view('admin.cashback.index', compact('offers', 'awards', 'stats'));
    }

    public function create()
    {
        return view('admin.cashback.form', ['offer' => new CashbackOffer(['type' => 'percent', 'payment_scope' => 'wallet', 'all_products' => true, 'is_active' => true, 'min_purchase' => 0]), 'products' => $this->products()]);
    }

    public function store(Request $request)
    {
        $offer = CashbackOffer::create($this->validated($request) + ['created_by' => auth()->id()]);
        $offer->products()->sync($offer->all_products ? [] : $request->input('product_ids', []));
        $offer->syncAreasFrom($request);
        ActivityLogService::log('cashback.created', $offer, [], $offer->only('name', 'type', 'value', 'payment_scope'));

        return redirect()->route('admin.cashback.index')->with('success', __('ক্যাশব্যাক অফার তৈরি হয়েছে।'));
    }

    public function edit(CashbackOffer $offer)
    {
        $offer->load('products:id');

        return view('admin.cashback.form', ['offer' => $offer, 'products' => $this->products()]);
    }

    public function update(Request $request, CashbackOffer $offer)
    {
        $old = $offer->only('name', 'type', 'value', 'payment_scope', 'is_active');
        $offer->update($this->validated($request));
        $offer->products()->sync($offer->all_products ? [] : $request->input('product_ids', []));
        $offer->syncAreasFrom($request);
        ActivityLogService::log('cashback.updated', $offer, $old, $offer->only('name', 'type', 'value', 'payment_scope', 'is_active'));

        return redirect()->route('admin.cashback.index')->with('success', __('অফার আপডেট হয়েছে।'));
    }

    public function toggle(CashbackOffer $offer)
    {
        $offer->update(['is_active' => ! $offer->is_active]);
        ActivityLogService::log('cashback.updated', $offer, [], ['is_active' => $offer->is_active]);

        return back()->with('success', $offer->is_active ? __('অফার চালু হয়েছে।') : __('অফার বন্ধ হয়েছে।'));
    }

    public function destroy(CashbackOffer $offer)
    {
        if ($offer->awards()->exists()) {
            // ব্যবহার হয়ে থাকলে হিস্টরি রাখার জন্য শুধু বন্ধ
            $offer->update(['is_active' => false]);

            return back()->with('success', __('অফারটি ব্যবহার হয়েছে, তাই মুছে না দিয়ে বন্ধ করা হয়েছে।'));
        }
        $offer->delete();
        ActivityLogService::log('cashback.deleted', $offer);

        return back()->with('success', __('অফার মুছে ফেলা হয়েছে।'));
    }

    private function products()
    {
        return Product::where('status', 'active')->orderBy('name')->get(['id', 'name', 'sku']);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'campaign' => ['nullable', 'string', 'max:100'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0.01', 'max:10000000', $request->input('type') === 'percent' ? 'max:100' : 'max:10000000'],
            'max_cashback' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'min_purchase' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'payment_scope' => ['required', 'in:' . implode(',', CashbackOffer::SCOPES)],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'product_ids' => ['nullable', 'array'], 'product_ids.*' => ['integer', 'exists:products,id'],
        ] + CashbackOffer::areaRules(), ['value.max' => __('শতাংশ ১০০ এর বেশি হতে পারে না।')]);
        $data['all_products'] = ! $request->boolean('specific_products') || empty($data['product_ids']);
        $data['is_active'] = $request->boolean('is_active');
        $data['min_purchase'] = $data['min_purchase'] ?? 0;
        unset($data['product_ids'], $data['area_scope'], $data['area_districts'], $data['area_upazilas'], $data['area_shops']);

        return $data;
    }
}
