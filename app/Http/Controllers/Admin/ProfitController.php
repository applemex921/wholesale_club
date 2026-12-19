<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessException;
use App\Models\ProfitDistribution;
use App\Models\ProfitRun;
use App\Models\Setting;
use App\Services\ActivityLogService;
use App\Services\ProfitService;
use Illuminate\Http\Request;

/**
 * মেইন ব্যালেন্স প্রফিট:
 *   index()    → সেটিং (সুপার অ্যাডমিন বদলাতে পারেন), পরের বিতরণের প্রিভিউ, বিতরণের হিস্টরি, দোকানদারভিত্তিক রিপোর্ট
 *   settings() → % বা প্রতি ১,০০০ টাকায় কত, দৈনিক/সাপ্তাহিক/মাসিক, সর্বনিম্ন ব্যালেন্স, চালু/বন্ধ (শুধু সুপার অ্যাডমিন)
 *   run()      → শেষ হওয়া পিরিয়ডের প্রফিট এখনই বিতরণ (রাতের অটো কমান্ডও একই কাজ করে)
 */
class ProfitController extends AdminController
{
    public const KEYS = ['profit_enabled', 'profit_mode', 'profit_rate', 'profit_per_thousand', 'profit_frequency', 'profit_basis', 'profit_min_balance', 'profit_max_per_user', 'profit_only_approved'];

    public function index(Request $request, ProfitService $service)
    {
        [$key, $start, $end] = $service->period();
        $preview = $service->preview();
        $report = ProfitDistribution::selectRaw('user_id, COUNT(*) as times, SUM(amount) as total, MAX(created_at) as last_at')
            ->groupBy('user_id')->with('user:id,name,phone')
            ->when($request->query('q'), fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('phone', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%")))
            ->orderByDesc('total')->paginate(20)->withQueryString();

        return view('admin.profit.index', [
            's' => collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => Setting::get($k)]),
            'period' => ['key' => $key, 'start' => $start, 'end' => $end, 'done' => ProfitRun::where('period_key', $key)->exists()],
            'preview' => $preview->take(15),
            'previewTotal' => $preview->sum(fn ($r) => (float) $r['amount']),
            'previewCount' => $preview->count(),
            'runs' => ProfitRun::with('runner:id,name')->latest('id')->limit(12)->get(),
            'report' => $report,
            'rates' => $this->rateRows($request),
            'defaultRate' => ProfitService::defaultRate(),
            'customCount' => \App\Models\ShopkeeperProfile::whereNotNull('profit_rate')->count(),
            'totals' => ['all' => (string) ProfitRun::sum('total_amount'), 'month' => (string) ProfitRun::where('created_at', '>=', now()->startOfMonth())->sum('total_amount')],
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'profit_mode' => ['required', 'in:percent,per_thousand'],
            'profit_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'profit_per_thousand' => ['required', 'numeric', 'min:0', 'max:1000'],
            'profit_frequency' => ['required', 'in:daily,weekly,monthly'],
            'profit_basis' => ['required', 'in:min,current'],
            'profit_min_balance' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'profit_max_per_user' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ]);
        $data['profit_enabled'] = $request->boolean('profit_enabled') ? '1' : '0';
        $data['profit_only_approved'] = $request->boolean('profit_only_approved') ? '1' : '0';
        $old = [];
        foreach ($data as $k => $v) {
            if ((string) Setting::get($k) !== (string) $v) {
                $old[$k] = Setting::get($k);
                Setting::set($k, $v);
            }
        }
        if ($old) {
            ActivityLogService::log('settings.updated', null, $old, array_intersect_key($data, $old));
        }

        return back()->with('success', __('প্রফিট সেটিং সেভ হয়েছে।'));
    }

    public function run(Request $request, ProfitService $service)
    {
        try {
            $run = $service->distribute($request->user());
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __(':count জন দোকানদারকে মোট :amount টাকা প্রফিট দেওয়া হয়েছে।', ['count' => $run->users_count, 'amount' => \App\Support\Money::format($run->total_amount)]));
    }

    /**
     * দোকানদারভিত্তিক আলাদা রেটের তালিকা: শেষ ৯০ দিনের বিক্রি অনুযায়ী (টপ সেলার আগে), খোঁজা যায়।
     */
    private function rateRows(Request $request)
    {
        $since = now()->subDays(90);
        return \App\Models\User::where('role', \App\Models\User::ROLE_SHOPKEEPER)
            ->with('profile:id,user_id,business_name,profit_rate')
            ->select('users.*')
            ->selectSub(\App\Models\Order::whereColumn('shopkeeper_id', 'users.id')->whereNotIn('status', ['cancelled', 'expired'])->where('placed_at', '>=', $since)->selectRaw('COALESCE(SUM(total),0)'), 'sales_90')
            ->when($request->query('rq'), fn ($q, $s) => $q->where(fn ($w) => $w->where('phone', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%")->orWhereHas('profile', fn ($p) => $p->where('business_name', 'like', "%{$s}%"))))
            ->when($request->query('rate') === 'custom', fn ($q) => $q->whereHas('profile', fn ($p) => $p->whereNotNull('profit_rate')))
            ->orderByDesc('sales_90')->orderBy('id')
            ->paginate(25, ['*'], 'rpage')->withQueryString();
    }

    /** তালিকা থেকে একসাথে অনেক দোকানদারের রেট সেভ (ফাঁকা = সাধারণ রেট) */
    public function saveRates(Request $request)
    {
        $data = $request->validate([
            'rates' => ['required', 'array', 'max:200'],
            'rates.*' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ]);
        $changed = 0;
        foreach ($data['rates'] as $userId => $rate) {
            $changed += $this->setRate((int) $userId, $rate === null || $rate === '' ? null : (float) $rate) ? 1 : 0;
        }

        return back()->with('success', __(':n জন দোকানদারের প্রফিট রেট সেভ হয়েছে।', ['n' => $changed]));
    }

    /** শীর্ষ N জন বিক্রেতাকে (শেষ X দিনের বিক্রি অনুযায়ী) একসাথে একটা রেট */
    public function topSellers(Request $request)
    {
        $data = $request->validate([
            'top' => ['required', 'integer', 'min:1', 'max:1000'],
            'days' => ['required', 'integer', 'min:1', 'max:365'],
            'rate' => ['required', 'numeric', 'min:0', 'max:1000'],
        ]);
        $ids = \App\Models\Order::whereNotIn('status', ['cancelled', 'expired'])->where('placed_at', '>=', now()->subDays($data['days']))
            ->selectRaw('shopkeeper_id, SUM(total) as s')->groupBy('shopkeeper_id')->orderByDesc('s')->limit($data['top'])->pluck('shopkeeper_id');
        $n = 0;
        foreach ($ids as $id) {
            $n += $this->setRate((int) $id, (float) $data['rate']) ? 1 : 0;
        }

        return back()->with('success', __('শীর্ষ :n জন বিক্রেতার রেট :rate করা হয়েছে।', ['n' => $ids->count(), 'rate' => $data['rate']]));
    }

    /** একজন দোকানদারের রেট (দোকানদারের পেজ থেকে) */
    public function saveRate(Request $request, \App\Models\User $user)
    {
        abort_unless($user->isShopkeeper(), 404);
        $data = $request->validate(['profit_rate' => ['nullable', 'numeric', 'min:0', 'max:1000']]);
        $this->setRate($user->id, $data['profit_rate'] === null ? null : (float) $data['profit_rate']);

        return back()->with('success', __('প্রফিট রেট সেভ হয়েছে।'));
    }

    private function setRate(int $userId, ?float $rate): bool
    {
        $profile = \App\Models\ShopkeeperProfile::where('user_id', $userId)->first();
        if (! $profile) {
            return false;
        }
        $old = $profile->profit_rate;
        if (($old === null && $rate === null) || ($old !== null && $rate !== null && (float) $old === $rate)) {
            return false;
        }
        $profile->forceFill(['profit_rate' => $rate])->save();
        ActivityLogService::log('profit.rate_set', $profile, ['profit_rate' => $old], ['profit_rate' => $rate, 'user_id' => $userId]);

        return true;
    }
}
