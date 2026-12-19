<?php

namespace App\Http\Controllers\Admin;

use App\Models\SupplierAccount;
use App\Models\SupplierPayout;
use App\Models\SupplyOrder;
use App\Services\SupplyService;
use Illuminate\Http\Request;

/**
 * v5.0 সাপ্লায়ারের নিজের প্যানেল (/admin/supplier):
 *   ড্যাশবোর্ড → হিসাবে আসছে / ট্রান্সফার পেন্ডিং / পেয়েছেন, নতুন সাপ্লাই অর্ডার
 *   সাপ্লাই অর্ডার → গ্রহণ → মাল প্রস্তুত (ডেলিভারি ম্যান এসে নিয়ে যাবে)
 *   অ্যাকাউন্ট → ব্যাংক / বিকাশ / নগদ / রকেট যোগ, ডিফল্ট বাছাই
 *   পেমেন্ট → দৈনিক পেন্ডিং ট্রান্সফার, নিজে উইথড্র চাওয়া, কোন অ্যাকাউন্টে নেবেন বদলানো
 */
class SupplierPanelController extends AdminController
{
    public function __construct(private SupplyService $supply)
    {
    }

    private function me()
    {
        $supplier = auth()->user()->supplier;
        abort_unless($supplier, 403, __('আপনার সাপ্লায়ার প্রোফাইল নেই। অ্যাডমিনের সাথে যোগাযোগ করুন।'));

        return $supplier;
    }

    public function dashboard()
    {
        $s = $this->me()->load('district', 'upazila', 'accounts');
        $orders = $s->supplyOrders();
        $months = collect(range(5, 0))->map(function ($i) use ($s) {
            $m = now()->startOfMonth()->subMonths($i);

            return ['label' => $m->translatedFormat('M'), 'amount' => (float) $s->supplyOrders()->where('status', 'delivered')
                ->whereBetween('delivered_at', [$m, $m->copy()->endOfMonth()])->sum('amount')];
        });

        return view('admin.supplier-panel.dashboard', [
            'supplier' => $s,
            'stats' => [
                'unsettled' => $s->unsettled(), 'pending' => $s->pendingPayout(), 'paid' => $s->paidTotal(),
                'new' => (clone $orders)->where('status', 'new')->count(),
                'open' => (clone $orders)->whereIn('status', ['new', 'accepted', 'ready'])->count(),
                'delivered_month' => (string) (clone $orders)->where('status', 'delivered')->where('delivered_at', '>=', now()->startOfMonth())->sum('amount'),
            ],
            'recent' => (clone $orders)->with('order:id,order_no,status,shop_id,delivery_man_id', 'order.shop:id,name', 'order.deliveryMan:id,name,phone')->latest('id')->limit(8)->get(),
            'months' => $months,
        ]);
    }

    public function orders(Request $request)
    {
        $rows = $this->me()->supplyOrders()->with('order:id,order_no,status,shop_id,delivery_man_id,address_snapshot', 'order.shop:id,name', 'order.deliveryMan:id,name,phone', 'items')
            ->when($request->status, fn ($q, $st) => $q->where('status', $st))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.supplier-panel.orders', compact('rows'));
    }

    public function show(SupplyOrder $supplyOrder)
    {
        abort_unless($supplyOrder->supplier_id === $this->me()->id, 403);
        $supplyOrder->load('items', 'order.shop', 'order.deliveryMan', 'payout');

        return view('admin.supplier-panel.show', ['row' => $supplyOrder]);
    }

    public function accept(SupplyOrder $supplyOrder)
    {
        abort_unless($supplyOrder->supplier_id === $this->me()->id, 403);
        $this->supply->accept($supplyOrder);

        return back()->with('success', __('অর্ডার গ্রহণ করা হয়েছে।'));
    }

    public function ready(SupplyOrder $supplyOrder)
    {
        abort_unless($supplyOrder->supplier_id === $this->me()->id, 403);
        $this->supply->ready($supplyOrder);

        return back()->with('success', __('মাল প্রস্তুত — ডেলিভারি ম্যান এসে নিয়ে যাবে।'));
    }

    public function accounts()
    {
        return view('admin.supplier-panel.accounts', ['supplier' => $this->me()->load('accounts')]);
    }

    public function storeAccount(Request $request)
    {
        $s = $this->me();
        $data = $request->validate([
            'type' => ['required', 'in:' . implode(',', array_keys(SupplierAccount::TYPES))],
            'account_name' => ['required', 'string', 'max:120'],
            'account_no' => ['required', 'string', 'max:80', $request->type === 'bank' ? 'regex:/^[0-9\-\s]{6,30}$/' : 'regex:/^01[3-9]\d{8}$/'],
            'bank_name' => [$request->type === 'bank' ? 'required' : 'nullable', 'string', 'max:120'],
            'branch' => ['nullable', 'string', 'max:120'],
            'routing_no' => ['nullable', 'string', 'max:30'],
        ], ['account_no.regex' => $request->type === 'bank' ? __('সঠিক ব্যাংক অ্যাকাউন্ট নম্বর দিন।') : __('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (01XXXXXXXXX)।')]);
        $first = ! $s->accounts()->exists();
        $s->accounts()->create($data + ['is_default' => $first]);

        return back()->with('success', __('অ্যাকাউন্ট যোগ হয়েছে।'));
    }

    public function defaultAccount(SupplierAccount $account)
    {
        $s = $this->me();
        abort_unless($account->supplier_id === $s->id, 403);
        $s->accounts()->update(['is_default' => false]);
        $account->update(['is_default' => true]);

        return back()->with('success', __('ডিফল্ট অ্যাকাউন্ট বদলানো হয়েছে।'));
    }

    public function destroyAccount(SupplierAccount $account)
    {
        $s = $this->me();
        abort_unless($account->supplier_id === $s->id, 403);
        $account->delete();
        if (! $s->accounts()->where('is_default', true)->exists()) {
            $s->accounts()->orderBy('id')->first()?->update(['is_default' => true]);
        }

        return back()->with('success', __('অ্যাকাউন্ট মুছে ফেলা হয়েছে।'));
    }

    public function payouts()
    {
        $s = $this->me()->load('accounts');

        return view('admin.supplier-panel.payouts', [
            'supplier' => $s,
            'payouts' => $s->payouts()->withCount('supplyOrders')->latest('id')->paginate(20),
            'unsettled' => $s->unsettled(),
            'min' => \App\Models\Setting::get('supplier_min_withdraw', 0),
        ]);
    }

    public function withdraw(Request $request)
    {
        $s = $this->me();
        $data = $request->validate(['supplier_account_id' => ['nullable', 'integer']]);
        $payout = $this->supply->requestWithdraw($s, $data['supplier_account_id'] ?? null);

        return back()->with('success', __('উইথড্র অনুরোধ :no পাঠানো হয়েছে (:amount)। অ্যাডমিন টাকা পাঠালে কমপ্লিট দেখাবে।', ['no' => $payout->payout_no, 'amount' => '৳' . number_format((float) $payout->amount, 2)]));
    }

    public function payoutAccount(Request $request, SupplierPayout $payout)
    {
        $s = $this->me();
        abort_unless($payout->supplier_id === $s->id, 403);
        $account = $s->accounts()->whereKey($request->integer('supplier_account_id'))->firstOrFail();
        $this->supply->changeAccount($payout, $account);

        return back()->with('success', __('এই পেমেন্টের অ্যাকাউন্ট বদলানো হয়েছে।'));
    }
}
