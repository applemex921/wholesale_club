<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Services\ActivityLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * v6.1 ভিজিটর ও অর্ডার রিপোর্ট (সুপার অ্যাডমিন, অ্যাডমিন, শপ ম্যানেজার)
 *   • কতজন ভিজিটর, কত পেজ দেখা, কোন সময়ে (ঘণ্টা ধরে), কোন দিন, কোথা থেকে (ফেসবুক/গুগল...), ফোন না কম্পিউটার
 *   • রিয়েল অর্ডার / ফেক অর্ডার / বাতিল / পেন্ডিং, ভিজিটর থেকে অর্ডারের হার
 *   • প্রতি মাসের রিপোর্ট (১২ মাস) — প্রিন্ট করা যায়
 * শপ ম্যানেজার শুধু নিজের শপের কাস্টমারদের ভিজিট ও নিজের শপের অর্ডার দেখে।
 * ভিজিট গোনে App\Http\Middleware\TrackVisit।
 */
class AnalyticsController extends AdminController
{
    private const REAL = ['confirmed', 'processing', 'shipped', 'delivered'];

    public function index(Request $request)
    {
        [$from, $to, $preset] = $this->range($request);
        $me = $request->user();
        $shopId = $me->isShopManager() ? $me->managedShopId() : null;

        $visits = fn () => DB::table('visits')->whereBetween('created_at', [$from, $to])
            ->when($shopId, fn ($q) => $q->whereIn('user_id', DB::table('shopkeeper_profiles')->where('shop_id', $shopId)->select('user_id')));
        $orders = fn () => Order::query()->whereBetween('created_at', [$from, $to])->when($shopId, fn ($q) => $q->where('shop_id', $shopId));

        $pageviews = $visits()->count();
        $unique = $visits()->distinct()->count('visitor');
        $returning = $visits()->whereIn('visitor', DB::table('visits')->where('created_at', '<', $from)->select('visitor'))->distinct()->count('visitor');
        $members = $visits()->whereNotNull('user_id')->distinct()->count('user_id');
        $appVisits = $visits()->where('in_app', true)->count();

        $o = [
            'total' => $orders()->count(),
            'real' => $orders()->where('is_fake', false)->whereIn('status', self::REAL)->count(),
            'delivered' => $orders()->where('is_fake', false)->where('status', 'delivered')->count(),
            'pending' => $orders()->where('is_fake', false)->whereIn('status', ['pending', 'awaiting_payment'])->count(),
            'cancelled' => $orders()->where('is_fake', false)->where('status', 'cancelled')->count(),
            'fake' => $orders()->where('is_fake', true)->count(),
            'revenue' => (float) $orders()->where('is_fake', false)->whereIn('status', self::REAL)->sum('total'),
        ];
        $registrations = DB::table('users')->where('role', 'shopkeeper')->whereBetween('created_at', [$from, $to])
            ->when($shopId, fn ($q) => $q->whereIn('id', DB::table('shopkeeper_profiles')->where('shop_id', $shopId)->select('user_id')))->count();

        $hourExpr = DB::connection()->getDriverName() === 'sqlite' ? "CAST(strftime('%H', created_at) AS INTEGER)" : 'HOUR(created_at)';
        $dayExpr = DB::connection()->getDriverName() === 'sqlite' ? "date(created_at)" : 'DATE(created_at)';
        $byHour = array_fill(0, 24, 0);
        foreach ($visits()->selectRaw("$hourExpr as h, COUNT(DISTINCT visitor) as c")->groupBy('h')->get() as $r) {
            $byHour[(int) $r->h] = (int) $r->c;
        }
        $byDay = [];
        $dayRows = $visits()->selectRaw("$dayExpr as d, COUNT(*) as pv, COUNT(DISTINCT visitor) as uv")->groupBy('d')->pluck('uv', 'd');
        $dayPv = $visits()->selectRaw("$dayExpr as d, COUNT(*) as pv")->groupBy('d')->pluck('pv', 'd');
        $orderDays = $orders()->selectRaw("$dayExpr as d, COUNT(*) as c")->groupBy('d')->pluck('c', 'd');
        for ($d = $from->copy()->startOfDay(); $d->lte($to) && count($byDay) < 120; $d->addDay()) {
            $k = $d->toDateString();
            $byDay[$k] = ['uv' => (int) ($dayRows[$k] ?? 0), 'pv' => (int) ($dayPv[$k] ?? 0), 'orders' => (int) ($orderDays[$k] ?? 0)];
        }
        $group = fn (string $col, int $limit = 8) => $visits()->selectRaw("COALESCE($col, '—') as k, COUNT(DISTINCT visitor) as c")->groupBy('k')->orderByDesc('c')->limit($limit)->pluck('c', 'k')->all();

        return view('admin.analytics.index', [
            'from' => $from, 'to' => $to, 'preset' => $preset, 'shopScoped' => (bool) $shopId,
            'pageviews' => $pageviews, 'unique' => $unique, 'returning' => $returning, 'members' => $members, 'appVisits' => $appVisits,
            'o' => $o, 'registrations' => $registrations, 'conversion' => $unique ? min(100, round($orders()->distinct()->count('shopkeeper_id') / $unique * 100, 1)) : 0,
            'byHour' => $byHour, 'byDay' => $byDay,
            'sources' => $group('source'), 'devices' => $group('device', 4), 'browsers' => $group('browser'), 'oses' => $group('os', 6),
            'pages' => $visits()->selectRaw('path as k, COUNT(*) as c')->groupBy('path')->orderByDesc('c')->limit(10)->pluck('c', 'k')->all(),
            'referrers' => $visits()->whereNotNull('referrer')->selectRaw('referrer as k, COUNT(DISTINCT visitor) as c')->groupBy('referrer')->orderByDesc('c')->limit(8)->pluck('c', 'k')->all(),
            'monthly' => $this->monthly($shopId),
            'fakeOrders' => Order::with('shopkeeper:id,name,phone')->where('is_fake', true)->when($shopId, fn ($q) => $q->where('shop_id', $shopId))->latest('fake_marked_at')->limit(10)->get(),
            'suspects' => Order::query()->select('shopkeeper_id', DB::raw('COUNT(*) as c'))->where('status', 'cancelled')->where('created_at', '>=', now()->subDays(90))
                ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))->groupBy('shopkeeper_id')->havingRaw('COUNT(*) >= 3')->orderByDesc('c')->limit(10)->with('shopkeeper:id,name,phone')->get(),
        ]);
    }

    /** প্রতি মাসের রিপোর্ট — শেষ ১২ মাস */
    private function monthly(?int $shopId): array
    {
        $rows = [];
        for ($i = 0; $i < 12; $i++) {
            $m = now()->startOfMonth()->subMonths($i);
            $a = $m->copy();
            $b = $m->copy()->endOfMonth();
            $v = DB::table('visits')->whereBetween('created_at', [$a, $b])
                ->when($shopId, fn ($q) => $q->whereIn('user_id', DB::table('shopkeeper_profiles')->where('shop_id', $shopId)->select('user_id')));
            $o = Order::query()->whereBetween('created_at', [$a, $b])->when($shopId, fn ($q) => $q->where('shop_id', $shopId));
            $rows[] = [
                'month' => $m, 'pv' => (clone $v)->count(), 'uv' => (clone $v)->distinct()->count('visitor'),
                'reg' => DB::table('users')->where('role', 'shopkeeper')->whereBetween('created_at', [$a, $b])->when($shopId, fn ($q) => $q->whereIn('id', DB::table('shopkeeper_profiles')->where('shop_id', $shopId)->select('user_id')))->count(),
                'orders' => (clone $o)->count(),
                'real' => (clone $o)->where('is_fake', false)->whereIn('status', self::REAL)->count(),
                'fake' => (clone $o)->where('is_fake', true)->count(),
                'cancelled' => (clone $o)->where('is_fake', false)->where('status', 'cancelled')->count(),
                'revenue' => (float) (clone $o)->where('is_fake', false)->whereIn('status', self::REAL)->sum('total'),
            ];
        }

        return $rows;
    }

    /** @return array{0:Carbon,1:Carbon,2:string} */
    private function range(Request $request): array
    {
        $preset = (string) $request->query('range', '30');
        $now = now();
        [$from, $to] = match ($preset) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            '7' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            '90' => [$now->copy()->subDays(89)->startOfDay(), $now->copy()->endOfDay()],
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'custom' => [rescue(fn () => Carbon::parse($request->query('from'))->startOfDay(), $now->copy()->subDays(29)->startOfDay(), false),
                rescue(fn () => Carbon::parse($request->query('to'))->endOfDay(), $now->copy()->endOfDay(), false)],
            default => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
        };
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to, in_array($preset, ['today', 'yesterday', '7', '30', '90', 'month', 'last_month', 'custom'], true) ? $preset : '30'];
    }

    /** অর্ডার "ফেক" চিহ্ন দেওয়া / তুলে নেওয়া (অর্ডার পেজ থেকে) */
    public function markFake(Request $request, Order $order)
    {
        $me = $request->user();
        abort_if($me->isShopManager() && (int) $order->shop_id !== (int) $me->managedShopId(), 403);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:200']]);
        $fake = ! $order->is_fake;
        $order->forceFill(['is_fake' => $fake, 'fake_reason' => $fake ? ($data['reason'] ?? null) : null, 'fake_marked_by' => $fake ? $me->id : null, 'fake_marked_at' => $fake ? now() : null])->save();
        ActivityLogService::log($fake ? 'order.marked_fake' : 'order.unmarked_fake', $order, [], ['reason' => $data['reason'] ?? null]);

        return back()->with('success', $fake ? __('অর্ডারটি "ফেক" হিসেবে চিহ্নিত হয়েছে। রিপোর্টে আলাদা গোনা হবে।') : __('"ফেক" চিহ্ন তুলে নেওয়া হয়েছে।'));
    }
}
