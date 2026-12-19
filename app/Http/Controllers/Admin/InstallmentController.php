<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ManualPaymentRequest;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\CollectionNote;
use App\Models\Payment;
use App\Services\InstallmentService;
use Illuminate\Support\Carbon;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/**
 * কিস্তি/ডিউ লিস্ট:
 *   index()         → আজকের ডিউ / overdue / আসন্ন (tab দিয়ে)
 *   plans()         → সব কিস্তি প্ল্যান
 *   show()          → একটি প্ল্যানের সব কিস্তি + পেমেন্ট + ম্যানুয়াল কালেকশন ফর্ম
 *   manualPayment() → শপে হাতে ক্যাশ নিলে এন্ট্রি
 */
class InstallmentController extends AdminController
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'today');
        $shopId = $this->currentShopFilter();

        $installments = Installment::with('plan.user.profile', 'plan.order.shop')
            ->whereHas('plan', fn ($q) => $q->where('status', 'active')
                ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId))))
            ->when($tab === 'today', fn ($q) => $q->whereDate('due_date', today())->where('status', '!=', 'paid'))
            ->when($tab === 'overdue', fn ($q) => $q->where('status', 'overdue'))
            ->when($tab === 'upcoming', fn ($q) => $q->whereDate('due_date', '>', today())->whereDate('due_date', '<=', today()->addDays(7))->where('status', '!=', 'paid'))
            ->when($request->q, fn ($q, $s) => $q->whereHas('plan.user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->orderBy('due_date')->paginate(40)->withQueryString();

        return view('admin.installments.index', compact('installments', 'tab'));
    }

    public function plans(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $plans = InstallmentPlan::with('user.profile', 'order.shop')
            ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId)))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.installments.plans', compact('plans'));
    }

    public function show(InstallmentPlan $plan)
    {
        $this->authorize('view', $plan);
        $plan->load('installments', 'payments.collector', 'order.shop', 'order.currentVoucher', 'user.profile', 'notes.author');

        return view('admin.installments.show', compact('plan'));
    }

    public function manualPayment(ManualPaymentRequest $request, InstallmentPlan $plan, PaymentService $payments)
    {
        $data = $request->validated();
        $this->authorize('view', $plan);
        $p = $payments->recordManual($plan, $data['amount'], null, $data['note'] ?? null);

        return back()->with('success', __('ক্যাশ কালেকশন এন্ট্রি হয়েছে। রিসিপ্ট: :no', ['no' => $p->receipt_no]));
    }

    /** একটি কিস্তি মওকুফ (শুধু সুপার অ্যাডমিন, কারণসহ) — PDF v1.1 */
    public function waive(Request $request, Installment $installment, InstallmentService $service)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $service->waive($installment, $data['reason']);

        return back()->with('success', __('কিস্তি মওকুফ করা হয়েছে।'));
    }

    /** বাকি কিস্তিগুলোর তারিখ নতুন করে সাজানো (সুপার অ্যাডমিন) */
    public function reschedule(Request $request, InstallmentPlan $plan, InstallmentService $service)
    {
        $data = $request->validate(['start' => ['required', 'date', 'after_or_equal:today'], 'reason' => ['required', 'string', 'max:255']]);
        $service->adminReschedule($plan, Carbon::parse($data['start']), $data['reason']);

        return back()->with('success', __('কিস্তির তারিখ নতুন করে সাজানো হয়েছে।'));
    }

    /** আদায় নোট (ফোন করেছি / কাল দেবে বলেছে ...) — শপ ম্যানেজার ও অ্যাডমিন */
    public function note(Request $request, InstallmentPlan $plan)
    {
        $this->authorize('view', $plan);
        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
            'outcome' => ['required', 'in:' . implode(',', array_keys(CollectionNote::OUTCOMES))],
            'promised_date' => ['nullable', 'date'],
        ]);
        $plan->notes()->create($data + ['user_id' => $plan->user_id, 'created_by' => auth()->id()]);

        return back()->with('success', __('নোট সেভ হয়েছে।'));
    }

    /** ভুল ক্যাশ এন্ট্রি: ম্যানেজার রিভার্সাল চায় → সুপার অ্যাডমিন অ্যাপ্রুভ করলে কিস্তি আগের অবস্থায় (A9) */
    public function requestReversal(Request $request, Payment $payment, PaymentService $payments)
    {
        abort_unless($payment->plan, 404);
        $this->authorize('view', $payment->plan);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $payments->requestReversal($payment, $data['reason']);

        return back()->with('success', __('রিভার্সালের অনুরোধ পাঠানো হয়েছে। সুপার অ্যাডমিন অ্যাপ্রুভ করবেন।'));
    }

    public function decideReversal(Request $request, Payment $payment, PaymentService $payments)
    {
        $request->validate(['decision' => ['required', 'in:approve,reject']]);
        $request->decision === 'approve' ? $payments->approveReversal($payment) : $payments->rejectReversal($payment);

        return back()->with('success', $request->decision === 'approve' ? __('রিভার্সাল অ্যাপ্রুভ হয়েছে।') : __('রিভার্সাল বাতিল করা হয়েছে।'));
    }

    /** পেমেন্ট রিসিপ্ট (প্রিন্ট) */
    public function receipt(Payment $payment)
    {
        if ($payment->plan) {
            $this->authorize('view', $payment->plan);
        } else {
            $this->authorizeShop($payment->shop_id);
        }

        return view('receipt', ['payment' => $payment->load('user.profile', 'plan.order', 'collector', 'method')]);
    }

    /** আজকের ডিউ লিস্ট প্রিন্ট (মাঠে কালেকশনের জন্য) */
    public function printDue(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $rows = Installment::with('plan.user.profile', 'plan.order')
            ->whereHas('plan', fn ($q) => $q->whereIn('status', ['active', 'defaulted'])
                ->when($shopId, fn ($q) => $q->whereHas('order', fn ($o) => $o->where('shop_id', $shopId))))
            ->whereDate('due_date', '<=', today())->whereIn('status', ['pending', 'partial', 'overdue'])
            ->whereNull('waived_at')
            ->orderBy('due_date')->get()->groupBy('plan_id');

        return view('admin.installments.print', ['groups' => $rows, 'shop' => $shopId ? \App\Models\Shop::find($shopId) : null]);
    }
}
