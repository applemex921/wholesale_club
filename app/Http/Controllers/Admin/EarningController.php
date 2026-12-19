<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessException;
use App\Models\ManagerCommission;
use App\Models\ManagerWithdrawal;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ManagerCommissionService;
use App\Services\ShopReportService;
use App\Services\VoucherService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * শপ ম্যানেজারের "আমার প্রফিট" পেজ (v4.1):
 *   index()    → প্রফিট ব্যালেন্স, এ মাসে এখন পর্যন্ত বিক্রি ও আনুমানিক প্রফিট, ধাপ, মাসভিত্তিক হিস্টরি, উইথড্র
 *   withdraw() → উইথড্র অনুরোধ (অ্যাডমিন টাকা পাঠিয়ে "পরিশোধিত" করবে)
 *   pdf()      → বিক্রি + প্রফিট + ক্রয় + উইথড্রের PDF স্টেটমেন্ট (মাসিক বা যেকোনো সময়)। অ্যাডমিন ?user_id দিয়ে যেকোনো ম্যানেজারের।
 */
class EarningController extends AdminController
{
    public function __construct(private ManagerCommissionService $service)
    {
    }

    public function index(Request $request)
    {
        $me = $request->user();
        $now = $this->service->calculate($me, now()->startOfMonth(), now());

        // শেষ ৬ মাসের বিক্রি (চার্ট)
        $months = collect(range(5, 0))->map(function ($i) use ($me) {
            $start = now()->startOfMonth()->subMonthsNoOverflow($i);
            [$orders, $sales] = $this->service->sales($me->managedShopId(), $start, $start->copy()->endOfMonth());

            return ['label' => $start->translatedFormat('M y'), 'sales' => (float) $sales, 'orders' => $orders];
        });

        return view('admin.earnings.index', [
            'summary' => $this->service->summary($me),
            'now' => $now,
            'tiers' => ManagerCommissionService::tiers(),
            'enabled' => ManagerCommissionService::enabled(),
            'minWithdraw' => ManagerCommissionService::minWithdraw(),
            'months' => $months,
            'commissions' => ManagerCommission::where('user_id', $me->id)->latest('period_start')->limit(24)->get(),
            'withdrawals' => ManagerWithdrawal::where('user_id', $me->id)->latest('id')->paginate(15),
            'shop' => $me->managedShop,
        ]);
    }

    public function withdraw(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'method' => ['required', Rule::in(array_keys(ManagerWithdrawal::METHODS))],
            'account_name' => ['nullable', 'string', 'max:120'],
            'account_no' => ['required_unless:method,cash', 'nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);
        try {
            $w = $this->service->requestWithdraw($request->user(), $data);
        } catch (BusinessException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', __('উইথড্র অনুরোধ (:no) পাঠানো হয়েছে। অ্যাডমিন টাকা পাঠালে এখানে "পরিশোধিত" দেখাবে।', ['no' => $w->withdrawal_no]));
    }

    public function pdf(Request $request, VoucherService $pdf)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'user_id' => ['nullable', 'integer']]);
        $me = $request->user();
        if ($me->isShopManager()) {
            $manager = $me;
        } else {
            $manager = User::where('role', User::ROLE_SHOP_MANAGER)->findOrFail($request->integer('user_id'));
        }
        [$from, $to, $label] = ShopReportService::range($request->query('month'), $request->query('from'), $request->query('to'));
        $shop = $manager->managedShop()->with('upazila.district')->first();

        $html = view('admin.earnings.pdf', $this->statement($manager, $shop, $from, $to) + ['label' => $label, 'manager' => $manager, 'shop' => $shop, 'from' => $from, 'to' => $to])->render();
        $name = 'statement-' . preg_replace('/\D/', '', $manager->phone) . '-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.pdf';

        return response($pdf->pdfFromHtml($html, $name), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    /** স্টেটমেন্টের সব ডাটা */
    private function statement(User $manager, $shop, Carbon $from, Carbon $to): array
    {
        $shopId = $shop?->id;
        [$orderCount, $sales] = $this->service->sales($shopId, $from, $to);
        [$rate, $bonus, $estimate] = $this->service->forSales($sales, $manager);

        // মাসভিত্তিক ভাগ: প্রতিটা মাসের বিক্রি ও প্রফিট (জমা হয়ে থাকলে আসল, না হলে আনুমানিক)
        $months = [];
        $cursor = $from->copy()->startOfMonth();
        while ($cursor->lte($to) && count($months) < 36) {
            $mStart = $cursor->copy()->max($from);
            $mEnd = $cursor->copy()->endOfMonth()->min($to);
            [$c, $s] = $this->service->sales($shopId, $mStart, $mEnd);
            $credited = ManagerCommission::where('user_id', $manager->id)->where('period_key', $cursor->format('Y-m'))->first();
            [$r, $b, $a] = $this->service->forSales($s, $manager);
            $months[] = ['label' => $cursor->translatedFormat('F Y'), 'partial' => $mStart->gt($cursor) || $mEnd->lt($cursor->copy()->endOfMonth()),
                'orders' => $c, 'sales' => $s, 'rate' => $credited ? (float) $credited->rate : $r, 'amount' => $credited ? (string) $credited->amount : $a, 'credited' => (bool) $credited];
            $cursor->addMonthNoOverflow();
        }

        $orders = $shopId ? Order::where('shop_id', $shopId)->where('status', 'delivered')->whereBetween('delivered_at', [$from, $to])
            ->with('shopkeeper:id,name,phone', 'shopkeeper.profile:id,user_id,business_name')->orderBy('delivered_at')->get() : collect();

        $purchases = $shopId ? StockMovement::where('type', 'in')->whereNull('reference_type')->whereBetween('created_at', [$from, $to])
            ->whereHas('shopStock', fn ($q) => $q->where('shop_id', $shopId))->with('shopStock.product:id,name,unit')->orderBy('created_at')->get() : collect();

        $credited = ManagerCommission::where('user_id', $manager->id)->whereBetween('period_start', [$from->copy()->startOfMonth()->toDateString(), $to->toDateString()])->orderBy('period_start')->get();
        $withdrawals = ManagerWithdrawal::where('user_id', $manager->id)->whereBetween('created_at', [$from, $to])->orderBy('id')->get();

        return [
            'orderCount' => $orderCount, 'sales' => $sales, 'rate' => $rate, 'bonus' => $bonus, 'estimate' => $estimate,
            'months' => $months, 'orders' => $orders, 'purchases' => $purchases,
            'purchaseCost' => round($purchases->sum(fn ($m) => (float) $m->unit_cost * $m->qty), 2),
            'credited' => $credited, 'creditedTotal' => (string) $credited->sum('amount'),
            'withdrawals' => $withdrawals, 'summary' => $this->service->summary($manager),
        ];
    }
}
