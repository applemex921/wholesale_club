<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Models\Category;
use App\Models\Country;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * দোকানদারের নতুন পেজগুলো (UI v2):
 *   categories() → ক্যাটাগরি গ্রিড (আইকন + প্রোডাক্ট সংখ্যা)      ভিউ: shopkeeper/categories.blade.php
 *   statement()  → ওয়ালেট + কিস্তি পরিশোধ + ক্রেডিট কেনা একসাথে (CSV ডাউনলোড)  ভিউ: shopkeeper/statement.blade.php
 *   myShop()     → নিজের শপের ঠিকানা, ম্যানেজার, যোগাযোগ           ভিউ: shopkeeper/my-shop.blade.php
 *   settings()   → ভাষা, দেশ, থিম (লাইট/ডার্ক)                    ভিউ: shopkeeper/settings.blade.php
 */
class AccountController extends Controller
{
    public function categories(Request $request)
    {
        $shopId = $request->user()->profile?->shop_id;
        $categories = Category::where('status', 'active')
            ->withCount(['products' => fn ($q) => $q->where('status', 'active')
                ->whereHas('stocks', fn ($s) => $s->where('shop_id', $shopId)->whereColumn('quantity', '>', 'reserved_qty'))])
            ->orderBy('name')->get();

        return view('shopkeeper.categories', compact('categories'));
    }

    public function statement(Request $request)
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'type' => ['nullable', 'in:wallet,installment,credit']]);
        $user = $request->user();
        $from = $request->date('from');
        $to = $request->date('to');
        $range = fn ($q, $col = 'created_at') => $q
            ->when($from, fn ($w) => $w->whereDate($col, '>=', $from))
            ->when($to, fn ($w) => $w->whereDate($col, '<=', $to));

        $rows = collect();
        if (! $request->type || $request->type === 'wallet') {
            $range($user->walletTransactions())->get()->each(fn ($t) => $rows->push([
                'date' => $t->created_at, 'kind' => 'wallet', 'title' => __('ওয়ালেট') . ' · ' . __('status.' . $t->reason),
                'ref' => $t->note, 'in' => $t->type === 'credit' ? $t->amount : null, 'out' => $t->type === 'debit' ? $t->amount : null,
                'balance' => $t->balance_after,
            ]));
        }
        if (! $request->type || $request->type === 'installment') {
            $range(Payment::where('user_id', $user->id)->where('purpose', 'installment')->where('status', 'success'), 'paid_at')
                ->with('plan.order')->get()->each(fn ($p) => $rows->push([
                    'date' => $p->paid_at ?? $p->created_at, 'kind' => 'installment', 'title' => __('কিস্তি পরিশোধ') . ' · ' . __('status.' . $p->gateway),
                    'ref' => $p->plan?->order?->order_no ?? $p->tran_id, 'in' => null, 'out' => $p->amount, 'balance' => null,
                ]));
        }
        if (! $request->type || $request->type === 'credit') {
            $range($user->orders()->where('payment_type', 'credit')->where('status', '!=', 'cancelled'), 'placed_at')->get()
                ->each(fn ($o) => $rows->push([
                    'date' => $o->placed_at ?? $o->created_at, 'kind' => 'credit', 'title' => __('ক্রেডিটে কেনা'),
                    'ref' => $o->order_no, 'in' => null, 'out' => $o->total, 'balance' => null,
                ]));
        }
        $rows = $rows->sortByDesc('date')->values();

        if ($request->input('export') === 'csv') {
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // Excel-এ বাংলা ঠিকমতো দেখাতে
                fputcsv($out, [__('তারিখ'), __('বিবরণ'), __('রেফারেন্স'), __('জমা'), __('খরচ'), __('ব্যালেন্স')]);
                foreach ($rows as $r) {
                    fputcsv($out, [$r['date']?->format('Y-m-d H:i'), $r['title'], $r['ref'], $r['in'], $r['out'], $r['balance']]);
                }
                fclose($out);
            }, 'statement-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $summary = [
            'in' => $rows->sum(fn ($r) => (float) $r['in']),
            'out' => $rows->sum(fn ($r) => (float) $r['out']),
            'count' => $rows->count(),
        ];
        $page = max(1, $request->integer('page', 1));
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, 25)->values(), $rows->count(), 25, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('shopkeeper.statement', ['rows' => $paginator, 'summary' => $summary, 'user' => $user]);
    }

    public function myShop(Request $request)
    {
        $user = $request->user()->load('profile.shop.manager', 'profile.shop.upazila.district', 'profile.upazila.district', 'profile.division');

        return view('shopkeeper.my-shop', [
            'user' => $user,
            'shop' => $user->profile?->shop,
            'orderCount' => $user->orders()->count(),
        ]);
    }

    public function settings(Request $request)
    {
        return view('shopkeeper.settings', [
            'user' => $request->user(),
            'countries' => Country::where('is_active', true)->orderBy('id')->get(),
            'countryId' => (int) $request->session()->get('country_id', 1),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(SetLocale::SUPPORTED)],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
        ]);
        $request->user()->update(['locale' => $data['locale']]);
        $request->session()->put('locale', $data['locale']);
        if (! empty($data['country_id'])) {
            $request->session()->put('country_id', (int) $data['country_id']);
        }
        app()->setLocale($data['locale']);

        return back()->with('success', __('সেটিংস সেভ হয়েছে।'))->withCookie(cookie()->forever('locale', $data['locale']));
    }
}
