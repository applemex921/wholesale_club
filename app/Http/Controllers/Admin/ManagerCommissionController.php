<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessException;
use App\Models\ManagerCommission;
use App\Models\ManagerWithdrawal;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\ManagerCommissionService;
use App\Support\Money;
use Illuminate\Http\Request;

/**
 * শপ ম্যানেজারের প্রফিট (অ্যাডমিন দিক, v4.1):
 *   index()    → ধাপ সেটিং, সব ম্যানেজারের এ মাসের বিক্রি/আনুমানিক প্রফিট/ব্যালেন্স, জমার হিস্টরি, উইথড্র অনুরোধ
 *   settings() → চালু/বন্ধ, ধাপ (কত টাকা বিক্রিতে কত %, বোনাস), সর্বনিম্ন উইথড্র — শুধু সুপার অ্যাডমিন
 *   rate()     → কোনো ম্যানেজারের আলাদা % (ফাঁকা = ধাপ অনুযায়ী)
 *   run()      → শেষ হওয়া একটা মাসের প্রফিট জমা (রাতের অটো কমান্ডও একই কাজ করে; একই মাস দুবার হয় না)
 *   pay() / reject() → উইথড্র পরিশোধ (TrxID) বা বাতিল (টাকা ব্যালেন্সে ফেরত)
 */
class ManagerCommissionController extends AdminController
{
    public function __construct(private ManagerCommissionService $service)
    {
    }

    public function index(Request $request)
    {
        $managers = User::where('role', User::ROLE_SHOP_MANAGER)->with('managedShop.upazila.district')->orderBy('name')->get()
            ->map(function (User $m) {
                $now = $this->service->calculate($m, now()->startOfMonth(), now());

                return ['user' => $m, 'now' => $now, 'summary' => $this->service->summary($m)];
            })->sortByDesc(fn ($r) => (float) $r['now']['sales'])->values();

        [$lastKey] = ManagerCommissionService::monthRange();

        return view('admin.manager-commissions.index', [
            'managers' => $managers,
            'tiers' => ManagerCommissionService::tiers(),
            'enabled' => ManagerCommissionService::enabled(),
            'minWithdraw' => ManagerCommissionService::minWithdraw(),
            'lastKey' => $lastKey,
            'lastDone' => ManagerCommission::where('period_key', $lastKey)->count(),
            'commissions' => ManagerCommission::with('user:id,name,phone', 'shop:id,name')->latest('id')->paginate(20, ['*'], 'cpage')->withQueryString(),
            'withdrawals' => ManagerWithdrawal::with('user:id,name,phone', 'processor:id,name')
                ->when($request->query('wstatus'), fn ($q, $s) => $q->where('status', $s))
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate(20, ['*'], 'wpage')->withQueryString(),
            'totals' => [
                'earned' => (string) ManagerCommission::sum('amount'),
                'paid' => (string) ManagerWithdrawal::where('status', 'paid')->sum('amount'),
                'pending' => (string) ManagerWithdrawal::where('status', 'pending')->sum('amount'),
                'pending_count' => ManagerWithdrawal::where('status', 'pending')->count(),
            ],
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'tiers' => ['required', 'array', 'min:1', 'max:20'],
            'tiers.*.min' => ['required', 'numeric', 'min:0', 'max:10000000000'],
            'tiers.*.rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'tiers.*.bonus' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'mgr_comm_min_withdraw' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ]);
        $tiers = collect($data['tiers'])->map(fn ($t) => ['min' => (float) $t['min'], 'rate' => (float) $t['rate'], 'bonus' => (float) ($t['bonus'] ?? 0)])
            ->sortBy('min')->unique('min')->values()->all();
        $new = [
            'mgr_comm_enabled' => $request->boolean('mgr_comm_enabled') ? '1' : '0',
            'mgr_comm_tiers' => json_encode($tiers),
            'mgr_comm_min_withdraw' => (string) $data['mgr_comm_min_withdraw'],
        ];
        $old = [];
        foreach ($new as $k => $v) {
            if ((string) Setting::get($k) !== $v) {
                $old[$k] = Setting::get($k);
                Setting::set($k, $v);
            }
        }
        if ($old) {
            ActivityLogService::log('settings.updated', null, $old, array_intersect_key($new, $old));
        }

        return back()->with('success', __('ম্যানেজারের প্রফিট সেটিং সেভ হয়েছে।'));
    }

    public function rate(Request $request, User $user)
    {
        abort_unless($user->isShopManager(), 404);
        $data = $request->validate(['commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100']]);
        $old = $user->commission_rate;
        $user->forceFill(['commission_rate' => $data['commission_rate']])->save();
        ActivityLogService::log('manager.rate_set', $user, ['commission_rate' => $old], ['commission_rate' => $data['commission_rate']]);

        return back()->with('success', __('ম্যানেজারের প্রফিট রেট সেভ হয়েছে।'));
    }

    public function run(Request $request)
    {
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        try {
            $rows = $this->service->creditMonth($data['month'], $request->user());
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }
        if ($rows->isEmpty()) {
            return back()->with('error', __('নতুন করে জমা করার কিছু নেই (আগেই জমা হয়েছে বা কোনো বিক্রি নেই)।'));
        }

        return back()->with('success', __(':n জন ম্যানেজারকে মোট :amount টাকা প্রফিট জমা হয়েছে।', ['n' => $rows->count(), 'amount' => Money::format(Money::fromPaisa($rows->sum(fn ($r) => Money::toPaisa($r->amount))))]));
    }

    public function pay(Request $request, ManagerWithdrawal $withdrawal)
    {
        $data = $request->validate(['trx_id' => ['nullable', 'string', 'max:80'], 'admin_note' => ['nullable', 'string', 'max:300']]);
        try {
            $this->service->markPaid($withdrawal, $request->user(), $data['trx_id'] ?? null, $data['admin_note'] ?? null);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('উইথড্র :no পরিশোধিত হয়েছে।', ['no' => $withdrawal->withdrawal_no]));
    }

    public function reject(Request $request, ManagerWithdrawal $withdrawal)
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'max:300']]);
        try {
            $this->service->reject($withdrawal, $request->user(), $data['admin_note']);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('উইথড্র বাতিল হয়েছে, টাকা ম্যানেজারের প্রফিট ব্যালেন্সে ফেরত গেছে।'));
    }
}
