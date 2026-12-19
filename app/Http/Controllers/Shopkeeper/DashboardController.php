<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Installment;
use App\Services\CreditService;
use Illuminate\Http\Request;

/**
 * দোকানদারের ড্যাশবোর্ড (ভিউ: resources/views/shopkeeper/dashboard.blade.php)
 * ওয়ালেট, ক্রেডিট, আজকের কিস্তি, চালু প্ল্যান, ক্যাটাগরি, শেষ অর্ডারের ট্র্যাকিং, সাম্প্রতিক অর্ডার।
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, CreditService $credit)
    {
        $user = $request->user()->load('profile.shop.manager', 'profile.upazila');
        $account = $user->profile?->isApproved() ? $credit->account($user) : $user->creditAccount;

        $dueToday = Installment::whereHas('plan', fn ($q) => $q->where('user_id', $user->id)->where('status', 'active'))
            ->whereDate('due_date', '<=', today())->started()->whereIn('status', ['pending', 'partial', 'overdue'])
            ->get()->sum(fn ($i) => (float) $i->due());

        $plans = $user->installmentPlans()->where('status', 'active')->with('order')->latest('id')->take(3)->get();

        return view('shopkeeper.dashboard', [
            'user' => $user,
            'account' => $account,
            'dueToday' => $dueToday,
            'activePlans' => $user->installmentPlans()->where('status', 'active')->count(),
            'plans' => $plans,
            'orders' => $user->orders()->latest('id')->take(5)->get(),
            'lastOrder' => $user->orders()->where('status', '!=', 'cancelled')->latest('id')->first(),
            'categories' => Category::where('status', 'active')->whereNull('parent_id')->orderBy('name')->take(6)->get(),
        ]);
    }
}
