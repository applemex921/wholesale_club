<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Models\FieldVerification;
use App\Models\Payment;
use App\Services\CreditService;
use App\Services\FieldVerificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * দোকানদারের ক্রেডিট অ্যাকাউন্ট (v4):
 *  - লিমিট / ব্যবহৃত / বাকি, এখন ক্রেডিটে কেনা যাবে কিনা (কারণসহ)
 *  - ফিল্ড অফিসারের যাচাইয়ের অবস্থা, নতুন লিমিটের আবেদন
 *  - ক্রেডিট লেনদেন ও পরিশোধের (repayment) ইতিহাস
 */
class CreditController extends Controller
{
    public function index(Request $request, CreditService $credit, FieldVerificationService $field)
    {
        $user = $request->user()->load('profile');
        $account = $credit->account($user);

        return view('shopkeeper.credit.index', [
            'user' => $user,
            'account' => $account,
            'eligibility' => $credit->eligibility($user),
            'openPlan' => $credit->openPlan($user),
            'verification' => FieldVerification::where('shopkeeper_id', $user->id)->with('officer:id,name,phone', 'latestVisit')->latest('id')->first(),
            'openRequest' => $field->openFor($user),
            'limitOptions' => $field->limitOptions(),
            'transactions' => $user->creditTransactions()->latest('id')->paginate(15, ['*'], 'tx')->withQueryString(),
            'repayments' => Payment::where('user_id', $user->id)->where('purpose', 'installment')->where('status', 'success')
                ->with('plan.order:id,order_no')->latest('id')->limit(15)->get(),
        ]);
    }

    /** নতুন/বাড়তি ক্রেডিট লিমিটের আবেদন → ফিল্ড ম্যানেজার অফিসার পাঠাবেন */
    public function apply(Request $request, FieldVerificationService $field)
    {
        $data = $request->validate([
            'requested_limit' => ['required', 'numeric', Rule::in($field->limitOptions())],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $field->request($request->user(), 'shopkeeper', $data['requested_limit'], $data['note'] ?? null);

        return back()->with('success', __('আবেদন জমা হয়েছে। একজন ফিল্ড অফিসার শীঘ্রই আপনার দোকান পরিদর্শনে আসবেন।'));
    }
}
