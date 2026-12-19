<?php

namespace App\Http\Controllers\Admin;

use App\Models\Shop;
use App\Models\Supplier;
use App\Models\SupplierPayout;
use App\Models\SupplyOrder;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\SupplyService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * v5.0 অ্যাডমিন: সাপ্লায়ার (আমাদের থানা/জেলা পর্যায়ের দোকান) তৈরি/এডিট, সাপ্লাই অর্ডার, সাপ্লায়ার পেমেন্ট।
 * সাপ্লায়ার নিজে /admin/supplier প্যানেলে লগইন করে (মোবাইল + পাসওয়ার্ড)।
 * পেমেন্ট: প্রতিদিনের হিসাবে "ট্রান্সফার পেন্ডিং" → অ্যাডমিন ব্যাংক/বিকাশ/নগদে পাঠিয়ে TrxID দিয়ে "কমপ্লিট"।
 */
class SupplierController extends AdminController
{
    public function __construct(private SupplyService $supply)
    {
    }

    public function index(Request $request)
    {
        $suppliers = Supplier::with('user:id,name,phone,status', 'district', 'upazila', 'shop:id,name')
            ->withCount(['supplyOrders as open_orders' => fn ($q) => $q->whereIn('status', ['new', 'accepted', 'ready'])])
            ->withSum(['payouts as pending_sum' => fn ($q) => $q->where('status', 'pending')], 'amount')
            ->withSum(['payouts as paid_sum' => fn ($q) => $q->where('status', 'paid')], 'amount')
            ->withCount('products')
            ->when($request->district_id, fn ($q, $d) => $q->where('district_id', $d))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('business_name', 'like', "%{$s}%")->orWhereHas('user', fn ($u) => $u->where('phone', 'like', "%{$s}%"))))
            ->orderBy('business_name')->paginate(30)->withQueryString();

        return view('admin.suppliers.index', [
            'suppliers' => $suppliers,
            'totals' => [
                'unsettled' => (string) SupplyOrder::where('status', 'delivered')->whereNull('payout_id')->sum('amount'),
                'pending' => (string) SupplierPayout::where('status', 'pending')->sum('amount'),
                'paid' => (string) SupplierPayout::where('status', 'paid')->sum('amount'),
                'open' => SupplyOrder::whereIn('status', ['new', 'accepted', 'ready'])->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('admin.suppliers.form', ['supplier' => new Supplier(['status' => 'active']), 'shops' => Shop::orderBy('name')->get(['id', 'name'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $supplier = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'], 'phone' => $data['phone'], 'password' => $data['password'],
                'role' => User::ROLE_SUPPLIER, 'status' => $data['status'], 'phone_verified_at' => now(),
                'district_id' => $data['district_id'] ?? null, 'upazila_id' => $data['upazila_id'] ?? null,
            ]);

            return Supplier::create(['user_id' => $user->id] + collect($data)->only(['business_name', 'district_id', 'upazila_id', 'shop_id', 'address', 'status'])->all());
        });
        ActivityLogService::log('supplier.created', $supplier, [], ['name' => $supplier->business_name]);

        return redirect()->route('admin.suppliers.show', $supplier)->with('success', __('সাপ্লায়ার তৈরি হয়েছে। এখন প্রোডাক্টে এই সাপ্লায়ার বাছাই করুন।'));
    }

    public function show(Supplier $supplier)
    {
        $supplier->load('user', 'district', 'upazila', 'shop', 'accounts');

        return view('admin.suppliers.show', [
            'supplier' => $supplier,
            'orders' => $supplier->supplyOrders()->with('order:id,order_no,status,shop_id', 'order.shop:id,name', 'items')->latest('id')->limit(30)->get(),
            'payouts' => $supplier->payouts()->latest('id')->limit(30)->get(),
            'products' => $supplier->products()->orderBy('name')->get(['id', 'name', 'sku', 'price', 'supplier_price', 'cost_price', 'status', 'area_scope']),
        ]);
    }

    public function edit(Supplier $supplier)
    {
        return view('admin.suppliers.form', ['supplier' => $supplier->load('user'), 'shops' => Shop::orderBy('name')->get(['id', 'name'])]);
    }

    public function update(Request $request, Supplier $supplier)
    {
        $data = $this->validated($request, $supplier);
        DB::transaction(function () use ($supplier, $data) {
            $u = ['name' => $data['name'], 'phone' => $data['phone'], 'status' => $data['status'], 'district_id' => $data['district_id'] ?? null, 'upazila_id' => $data['upazila_id'] ?? null];
            if (! empty($data['password'])) {
                $u['password'] = $data['password'];
            }
            $supplier->user->update($u);
            $supplier->update(collect($data)->only(['business_name', 'district_id', 'upazila_id', 'shop_id', 'address', 'status'])->all());
        });
        ActivityLogService::log('supplier.updated', $supplier);

        return redirect()->route('admin.suppliers.show', $supplier)->with('success', __('আপডেট হয়েছে।'));
    }

    /** সব সাপ্লাই অর্ডার (কোন অর্ডারের মাল কোন সাপ্লায়ার দিচ্ছে) */
    public function orders(Request $request)
    {
        $rows = SupplyOrder::with('supplier:id,business_name', 'order:id,order_no,status,shop_id,delivery_man_id', 'order.shop:id,name', 'order.deliveryMan:id,name', 'items')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->supplier_id, fn ($q, $s) => $q->where('supplier_id', $s))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.suppliers.orders', ['rows' => $rows, 'suppliers' => Supplier::orderBy('business_name')->get(['id', 'business_name'])]);
    }

    /** সাপ্লায়ার পেমেন্ট: ট্রান্সফার পেন্ডিং / কমপ্লিট / বাতিল */
    public function payouts(Request $request)
    {
        $status = $request->query('status', 'pending');
        $payouts = SupplierPayout::with('supplier.user:id,name,phone', 'processor:id,name')
            ->when(in_array($status, ['pending', 'paid', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->when($request->supplier_id, fn ($q, $s) => $q->where('supplier_id', $s))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.suppliers.payouts', [
            'payouts' => $payouts, 'status' => $status,
            'pendingTotal' => (string) SupplierPayout::where('status', 'pending')->sum('amount'),
            'unsettled' => (string) SupplyOrder::where('status', 'delivered')->whereNull('payout_id')->sum('amount'),
            'suppliers' => Supplier::orderBy('business_name')->get(['id', 'business_name']),
        ]);
    }

    public function printPayouts()
    {
        $payouts = SupplierPayout::with('supplier.user:id,name,phone')->where('status', 'pending')->orderBy('supplier_id')->get();

        return view('admin.suppliers.payouts-print', ['payouts' => $payouts, 'total' => Money::fromPaisa($payouts->sum(fn ($p) => Money::toPaisa($p->amount)))]);
    }

    /** "এখনই হিসাব করুন" — রাতের supplier:settle এর মতো */
    public function settle()
    {
        $n = $this->supply->settle();

        return back()->with('success', __(':n টি নতুন পেন্ডিং ট্রান্সফার তৈরি হয়েছে।', ['n' => $n]));
    }

    public function pay(Request $request, SupplierPayout $payout)
    {
        $data = $request->validate(['trx_id' => ['required', 'string', 'max:80'], 'admin_note' => ['nullable', 'string', 'max:300']]);
        $this->supply->markPaid($payout, $data['trx_id'], $data['admin_note'] ?? null, $request->user());

        return back()->with('success', __('পেমেন্ট কমপ্লিট হিসেবে সেভ হয়েছে।'));
    }

    public function reject(Request $request, SupplierPayout $payout)
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'max:300']]);
        $this->supply->reject($payout, $data['admin_note'], $request->user());

        return back()->with('success', __('বাতিল হয়েছে। টাকা আবার সাপ্লায়ারের হিসাবে ফিরে গেছে।'));
    }

    private function validated(Request $request, ?Supplier $supplier = null): array
    {
        return $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users', 'phone')->ignore($supplier?->user_id)],
            'password' => [$supplier ? 'nullable' : 'required', Password::min(8)],
            'district_id' => ['nullable', 'exists:districts,id'],
            'upazila_id' => ['nullable', 'exists:upazilas,id'],
            'shop_id' => ['nullable', 'exists:shops,id'],
            'address' => ['nullable', 'string', 'max:300'],
            'status' => ['required', 'in:active,blocked'],
        ], ['phone.regex' => __('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (01XXXXXXXXX)।')]);
    }
}
