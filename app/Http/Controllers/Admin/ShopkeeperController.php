<?php

namespace App\Http\Controllers\Admin;

use App\Models\Shop;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\CreditService;
use App\Services\SmsService;
use Illuminate\Http\Request;

/**
 * দোকানদার তালিকা, ডকুমেন্ট দেখে approve/reject, ক্রেডিট লিমিট সেট, ব্লক/আনব্লক।
 * শপ ম্যানেজার শুধু নিজের এলাকার দোকানদার দেখে এবং "ভেরিফাই সুপারিশ" করতে পারে;
 * approve/reject অ্যাডমিন ও ম্যানেজার দুজনেই পারে (PDF 6.1), ক্রেডিট লিমিট শুধু অ্যাডমিন।
 */
class ShopkeeperController extends AdminController
{
    public function __construct(private CreditService $credit, private SmsService $sms)
    {
    }

    public function index(Request $request)
    {
        $shopkeepers = User::query()
            ->where('role', User::ROLE_SHOPKEEPER)
            ->with('profile.shop', 'profile.upazila', 'creditAccount')
            ->whereHas('profile', function ($q) use ($request) {
                $this->scopeShop($q);
                $q->when($request->status, fn ($q, $s) => $q->where('verification_status', $s))
                    ->when(! auth()->user()->isShopManager() && $request->shop_id, fn ($q) => $q->where('shop_id', $request->shop_id));
            })
            ->when(in_array($request->type, ['shop', 'customer'], true), fn ($q) => $q->where('account_type', $request->type)) // v6.0
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")
                ->orWhere('phone', 'like', "%{$s}%")
                ->orWhereHas('profile', fn ($p) => $p->where('business_name', 'like', "%{$s}%"))))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $shops = Shop::orderBy('name')->get(['id', 'name']);

        return view('admin.shopkeepers.index', compact('shopkeepers', 'shops'));
    }

    public function show(User $user)
    {
        $this->authorize('viewShopkeeper', $user);
        // v6.1: পুরনো/অসম্পূর্ণ অ্যাকাউন্টে প্রোফাইল না থাকলে পেজ যেন এরর না দেয় — খালি প্রোফাইল বানিয়ে নেয়
        if (! $user->profile()->exists()) {
            $user->profile()->create(['business_name' => $user->name, 'owner_name' => $user->name, 'address' => '', 'upazila_id' => $user->upazila_id,
                'district_id' => $user->district_id, 'verification_status' => $user->trashed() ? 'rejected' : 'approved', 'verified_at' => now()]);
        }
        $user->load('profile.shop', 'profile.division', 'profile.district', 'profile.upazila', 'profile.verifier');
        $account = $this->credit->account($user);
        $plans = $user->installmentPlans()->with('order')->latest('id')->get();
        $orders = $user->orders()->with('shop')->latest('id')->limit(10)->get();
        $walletTx = $user->walletTransactions()->latest('id')->limit(10)->get();
        $creditTx = $user->creditTransactions()->latest('id')->limit(10)->get();
        $overdueDays = $this->credit->overdueDays($user);
        $shops = Shop::where('status', 'active')->with('upazila')->orderBy('name')->get();
        // v4: ফিল্ড যাচাইয়ের ইতিহাস ও নতুন যাচাই খোলার জন্য অফিসার তালিকা
        $fieldChecks = \App\Models\FieldVerification::where('shopkeeper_id', $user->id)->with('officer:id,name')->latest('id')->limit(5)->get();
        $officers = User::where('role', User::ROLE_FIELD_OFFICER)->where('status', 'active')->orderBy('name')->get(['id', 'name', 'field_area']);
        $limitOptions = \App\Support\Buyer::as($user->account_type, fn () => \App\Services\FieldVerificationService::limitOptions()); // v6.0: কাস্টমারের আলাদা অপশন

        return view('admin.shopkeepers.show', compact('user', 'account', 'plans', 'orders', 'walletTx', 'creditTx', 'overdueDays', 'shops', 'fieldChecks', 'officers', 'limitOptions'));
    }

    public function approve(User $user)
    {
        $this->authorize('viewShopkeeper', $user);
        $profile = $user->profile;
        $old = $profile->only('verification_status');
        $profile->update(['verification_status' => 'approved', 'rejection_reason' => null, 'verified_by' => auth()->id(), 'verified_at' => now()]
            // v6.0: NID নম্বর + ছবি আগেই দেওয়া থাকলে (পুরনো/অফিসারের করা রেজিস্ট্রেশন) অনুমোদনের সাথে NID যাচাইও হয়ে যায়
            + ($profile->nid_no && $profile->nid_photo_path && ! $profile->nid_verified_at ? ['nid_verified_at' => now()] : []));
        $user->update(['status' => 'active']);
        $this->credit->account($user);
        ActivityLogService::log('shopkeeper.approved', $profile, $old, ['verification_status' => 'approved']);
        $this->sms->send($user->phone, \App\Support\SmsText::get('account_approved'), 'account_approved', $user->id);

        return back()->with('success', __('দোকানদার অনুমোদিত হয়েছে।'));
    }

    public function reject(Request $request, User $user)
    {
        $this->authorize('viewShopkeeper', $user);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $profile = $user->profile;
        $old = $profile->only('verification_status');
        $profile->update(['verification_status' => 'rejected', 'rejection_reason' => $data['reason'], 'verified_by' => auth()->id(), 'verified_at' => now()]);
        ActivityLogService::log('shopkeeper.rejected', $profile, $old, ['verification_status' => 'rejected', 'reason' => $data['reason']]);
        $this->sms->send($user->phone, \App\Support\SmsText::get('account_rejected', ['reason' => $data['reason']]), 'account_rejected', $user->id);

        return back()->with('success', __('দোকানদার রিজেক্ট করা হয়েছে।'));
    }

    /** শপ ম্যানেজারের "ভেরিফাই সুপারিশ" */
    public function recommend(User $user)
    {
        $this->authorize('viewShopkeeper', $user);
        $user->profile->update(['manager_recommended' => true]);
        ActivityLogService::log('shopkeeper.recommended', $user->profile);

        return back()->with('success', __('ভেরিফিকেশনের জন্য সুপারিশ করা হয়েছে।'));
    }

    public function updateCreditLimit(Request $request, User $user)
    {
        $data = $request->validate([
            'credit_limit' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        if (! $user->profile?->isApproved()) {
            return back()->with('error', __('আগে দোকানদারকে approve করুন।'));
        }
        $this->credit->setLimit($user, $data['credit_limit'], $data['note'] ?? null);
        // v6.1: "এখনই চালু করুন" — অ্যাডমিনের অনুমতিতে NID/ফিল্ড যাচাই সম্পন্ন ধরা হয়, ব্লক থাকলে খুলে দেয়
        if ($request->boolean('activate_now') && (float) $data['credit_limit'] > 0) {
            $user->profile->forceFill([
                'nid_verified_at' => $user->profile->nid_verified_at ?? now(),
                'credit_verified_at' => $user->profile->credit_verified_at ?? now(),
            ])->save();
            if ($this->credit->account($user)->status !== 'active') {
                $this->credit->unblock($user, true);
            }
            ActivityLogService::log('credit.activated_by_admin', $user, [], ['limit' => $data['credit_limit']]);
        }

        return back()->with('success', __('ক্রেডিট লিমিট আপডেট হয়েছে।'));
    }

    public function toggleCreditStatus(User $user)
    {
        $account = $this->credit->account($user);
        $account->status === 'active' ? $this->credit->block($user, 'admin') : $this->credit->unblock($user, true);

        return back()->with('success', __('ক্রেডিট স্ট্যাটাস বদলানো হয়েছে।'));
    }

    public function toggleAccountStatus(User $user)
    {
        abort_unless($user->isShopkeeper(), 404);
        $new = $user->status === 'blocked' ? 'active' : 'blocked';
        ActivityLogService::log('shopkeeper.account_status', $user, ['status' => $user->status], ['status' => $new]);
        $user->update(['status' => $new]);

        return back()->with('success', __('অ্যাকাউন্ট স্ট্যাটাস বদলানো হয়েছে।'));
    }

    /** একই উপজেলায় ২টা শপ থাকলে অ্যাডমিন হাতে শপ বদলাতে পারে */
    public function assignShop(Request $request, User $user)
    {
        $data = $request->validate(['shop_id' => ['required', 'exists:shops,id']]);
        $old = $user->profile->shop_id;
        $user->profile->update(['shop_id' => $data['shop_id']]);
        ActivityLogService::log('shopkeeper.shop_assigned', $user->profile, ['shop_id' => $old], $data);

        return back()->with('success', __('শপ অ্যাসাইন করা হয়েছে।'));
    }

    /** v6.1: সুপার অ্যাডমিন দোকানদার/কাস্টমারের অ্যাকাউন্ট পুরোপুরি ডিলিট করেন; একই নম্বরে আবার রেজিস্ট্রেশন করা যায় */
    public function destroy(Request $request, User $user, \App\Services\AccountDeletionService $svc)
    {
        abort_unless($user->isShopkeeper(), 404);
        $request->validate(['confirm_phone' => ['required', 'string']], ['confirm_phone.required' => __('নিশ্চিত করতে মোবাইল নম্বরটা লিখুন।')]);
        if (\App\Support\Phone::normalize($request->input('confirm_phone')) !== $user->phone) {
            return back()->withErrors(['confirm_phone' => __('মোবাইল নম্বর মেলেনি — ডিলিট হয়নি।')]);
        }
        $name = $user->name;
        $mode = $svc->delete($user, $request->user(), $request->boolean('forfeit'));

        return redirect()->route('admin.shopkeepers.index')->with('success', $mode === 'erased'
            ? __(':name এর অ্যাকাউন্ট পুরোপুরি মুছে ফেলা হয়েছে। এই নম্বরে আবার নতুন করে রেজিস্ট্রেশন করা যাবে।', ['name' => $name])
            : __(':name এর অ্যাকাউন্ট ডিলিট হয়েছে। আগের অর্ডার ও পেমেন্টের হিসাব রিপোর্টে থাকবে। এই নম্বরে আবার নতুন করে রেজিস্ট্রেশন করা যাবে।', ['name' => $name]));
    }
}
