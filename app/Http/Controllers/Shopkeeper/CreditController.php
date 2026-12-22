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
            'kyc' => \App\Models\KycRequest::where('user_id', $user->id)->latest('id')->first(),
            'kycRequired' => app(\App\Services\KycService::class)->required() && ! $user->profile?->nid_verified_at,
            'needsField' => app(\App\Services\KycService::class)->needsField($user),
            'transactions' => $user->creditTransactions()->latest('id')->paginate(15, ['*'], 'tx')->withQueryString(),
            'repayments' => Payment::where('user_id', $user->id)->where('purpose', 'installment')->where('status', 'success')
                ->with('plan.order:id,order_no')->latest('id')->limit(15)->get(),
        ]);
    }

    /** v6.0: NID জমা (ক্রেডিট ব্যালেন্সের আবেদন) → ফিল্ড অফিসার পরিদর্শনে যাচাই → অ্যাডমিন লিমিট দিলে চালু */
    public function submitNid(Request $request, \App\Services\KycService $kyc, FieldVerificationService $field)
    {
        $data = $request->validate([
            'nid_no' => ['required', 'string', 'max:20'],
            'nid_front' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . config('wholesale.max_image_kb')],
            'nid_back' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . config('wholesale.max_image_kb')],
            'selfie' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . config('wholesale.max_image_kb')],
            'requested_limit' => ['nullable', 'numeric', Rule::in($field->limitOptions())],
        ]);
        $kyc->submit($request->user(), $data['nid_no'], $request->file('nid_front'), $request->file('nid_back'), $request->file('selfie'), $data['requested_limit'] ?? null);

        return back()->with('success', $kyc->needsField($request->user())
            ? __('NID জমা হয়েছে। আমাদের ফিল্ড অফিসার শীঘ্রই এসে আসল NID দেখে যাচাই করবেন, তারপর ক্রেডিট ব্যালেন্স চালু হবে।')
            : __('NID জমা হয়েছে। অ্যাডমিন যাচাই করে অনুমোদন দিলে SMS পাবেন এবং ক্রেডিট/কিস্তি চালু হবে।'));
    }

    /** নতুন/বাড়তি ক্রেডিট লিমিটের আবেদন → ফিল্ড ম্যানেজার অফিসার পাঠাবেন */
    public function apply(Request $request, FieldVerificationService $field)
    {
        $data = $request->validate([
            'requested_limit' => ['required', 'numeric', Rule::in($field->limitOptions())],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        if (app(\App\Services\KycService::class)->required() && ! $request->user()->profile?->nid_verified_at) {
            throw new \App\Exceptions\BusinessException(__('আগে NID যাচাই সম্পন্ন করুন, তারপর ক্রেডিটের আবেদন করতে পারবেন।'));
        }
        $field->request($request->user(), 'shopkeeper', $data['requested_limit'], $data['note'] ?? null);

        return back()->with('success', __('আবেদন জমা হয়েছে। একজন ফিল্ড অফিসার শীঘ্রই আপনার দোকান পরিদর্শনে আসবেন।'));
    }
}
