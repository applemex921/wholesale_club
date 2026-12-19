<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\InstallmentService;
use App\Services\RewardService;
use Illuminate\Http\Request;

/**
 * v5.0 দোকানদারের রিওয়ার্ড: কোথা থেকে কত পেয়েছেন, কীভাবে আরও পাবেন, রিওয়ার্ড → মেইন ব্যালেন্স।
 */
class RewardController extends Controller
{
    public function index(Request $request, RewardService $rewards)
    {
        $user = $request->user();

        return view('shopkeeper.rewards', [
            'user' => $user,
            'summary' => $rewards->summary($user),
            'rows' => $user->rewardTransactions()->latest('id')->paginate(20),
            'min' => Setting::get('reward_min_convert', 0),
            'purchasePct' => (float) Setting::get('reward_purchase_percent', 0),
            'tenors' => InstallmentService::tenorMode() ? InstallmentService::tenors() : [],
            'holdHours' => (int) Setting::get('reward_hold_hours', 24),
            'profitOn' => Setting::enabled('profit_enabled') && Setting::enabled('profit_to_reward'),
            'cashbackOn' => Setting::enabled('cashback_to_reward'),
        ]);
    }

    public function convert(Request $request, RewardService $rewards)
    {
        $user = $request->user();
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:1', 'max:' . (float) $user->reward_balance]],
            ['amount.max' => __('রিওয়ার্ড ব্যালেন্সের চেয়ে বেশি দেওয়া যাবে না।')]);
        $tx = $rewards->convert($user, $data['amount']);

        return back()->with('success', __(':amount মেইন ব্যালেন্সে যোগ হয়েছে।', ['amount' => '৳' . number_format((float) $tx->amount, 2)]));
    }
}
