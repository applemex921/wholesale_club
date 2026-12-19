<?php

namespace App\Http\Controllers\Admin;

use App\Models\RewardTransaction;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\RewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** v5.0 অ্যাডমিন: সব দোকানদারের রিওয়ার্ড লেনদেন, উৎসভিত্তিক মোট, (সুপার অ্যাডমিন) ম্যানুয়াল সমন্বয়। */
class RewardController extends AdminController
{
    public function index(Request $request)
    {
        $rows = RewardTransaction::with('user:id,name,phone')
            ->when($request->source, fn ($q, $s) => $q->where('source', $s))
            ->when($request->q, fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('phone', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%")))
            ->latest('id')->paginate(40)->withQueryString();
        $bySource = RewardTransaction::where('type', 'credit')->select('source', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as n'))->groupBy('source')->get()->keyBy('source');

        return view('admin.rewards.index', [
            'rows' => $rows,
            'bySource' => $bySource,
            'outstanding' => (string) User::where('role', User::ROLE_SHOPKEEPER)->sum('reward_balance'),
            'converted' => (string) RewardTransaction::where('source', 'convert')->sum('amount'),
            'top' => User::where('role', User::ROLE_SHOPKEEPER)->where('reward_balance', '>', 0)->orderByDesc('reward_balance')->limit(8)->get(['id', 'name', 'phone', 'reward_balance']),
        ]);
    }

    public function adjust(Request $request, User $user, RewardService $rewards)
    {
        abort_unless($user->isShopkeeper(), 404);
        $data = $request->validate(['type' => ['required', 'in:credit,debit'], 'amount' => ['required', 'numeric', 'min:0.01'], 'note' => ['required', 'string', 'max:200']]);
        $tx = $data['type'] === 'credit'
            ? $rewards->credit($user, $data['amount'], 'admin', null, $data['note'])
            : $rewards->debit($user, $data['amount'], 'admin', null, $data['note']);
        ActivityLogService::log('reward.adjusted', $user, [], ['type' => $data['type'], 'amount' => $data['amount'], 'note' => $data['note']]);

        return back()->with('success', __('রিওয়ার্ড সমন্বয় হয়েছে।'));
    }
}
