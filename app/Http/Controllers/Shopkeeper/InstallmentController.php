<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\InstallmentPlan;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Support\ManualProof;
use App\Services\PaymentService;
use App\Support\Money;
use Illuminate\Http\Request;

/**
 * কিস্তি (PDF 6.5, 6.7): প্ল্যানের তালিকা, কিস্তির সূচি, SSLCommerz দিয়ে কিস্তি পরিশোধ।
 * /pay → রিমাইন্ডার SMS এর লিংক। সবচেয়ে পুরনো চালু প্ল্যানের পেজে নিয়ে যায়।
 * পেমেন্ট কমপক্ষে min_daily_installment (বা বাকি টাকা এর চেয়ে কম হলে বাকিটুকু), সর্বোচ্চ বাকি টাকা।
 */
class InstallmentController extends Controller
{
    public function index(Request $request)
    {
        $plans = $request->user()->installmentPlans()->with('order')->latest('id')->paginate(15);

        return view('shopkeeper.installments.index', compact('plans'));
    }

    public function show(InstallmentPlan $plan)
    {
        $this->authorize('view', $plan);
        $plan->load('order.currentVoucher', 'order.currentAgreement', 'installments');
        $payments = $plan->payments()->whereIn('status', ['success', 'reversed'])->latest('id')->get();

        return view('shopkeeper.installments.show', [
            'plan' => $plan,
            'payments' => $payments,
            'minPay' => $this->minPayment($plan),
            'gateways' => PaymentService::onlineGateways(),
            'manualMethods' => Setting::enabled('manual_payment_enabled') ? PaymentMethod::active()->get() : collect(),
            'requests' => $plan->paymentRequests()->with('method')->latest()->limit(5)->get(),
        ]);
    }

    public function pay(Request $request, InstallmentPlan $plan, PaymentService $payments)
    {
        $this->authorize('view', $plan);
        if (! in_array($plan->status, ['active', 'defaulted'], true)) {
            throw new BusinessException(__('এই প্ল্যানটি সক্রিয় নেই।'));
        }
        $rules = ['amount' => ['required', 'numeric'], 'method' => ['nullable', 'in:online,wallet,manual'], 'online_gateway' => ['nullable', 'string', 'max:30']];
        if ($request->input('method') === 'manual') {
            $rules += ManualProof::rules();
        }
        $data = $request->validate($rules, ManualProof::messages());
        if ($request->boolean('full')) {
            $data['amount'] = $plan->remaining(); // আগাম পুরো শোধ (early settlement)
        }
        $min = $this->minPayment($plan);
        if (Money::cmp($data['amount'], $min) < 0 || Money::cmp($data['amount'], $plan->remaining()) > 0) {
            throw new BusinessException(__('পেমেন্ট :min থেকে :max এর মধ্যে হতে হবে।', ['min' => Money::format($min), 'max' => Money::format($plan->remaining())]));
        }

        $method = $data['method'] ?? 'online';
        if ($method === 'wallet') {
            $p = $payments->payFromWallet($plan, $data['amount']);

            return back()->with('success', __('ওয়ালেট থেকে কিস্তি পরিশোধ হয়েছে। রিসিপ্ট: :no', ['no' => $p->receipt_no]));
        }
        if ($method === 'manual') {
            [$m, $trx, $sender, $path] = ManualProof::fromRequest($request);
            try {
                $payments->submitManual($request->user(), 'installment', $m, $data['amount'], $trx, $sender, $path, null, $plan);
            } catch (\Throwable $e) {
                \App\Support\PrivateImage::delete($path);
                throw $e;
            }

            return back()->with('success', __('পেমেন্টের তথ্য জমা হয়েছে। যাচাই হলে কিস্তিতে যোগ হবে।'));
        }
        if (! PaymentService::onlineGateways()) {
            throw new BusinessException(__('অনলাইন পেমেন্ট এখন চালু নেই। অন্য মেথড বাছাই করুন।'));
        }

        return redirect()->away($payments->initiate($request->user(), 'installment', $data['amount'], $plan, null, $data['online_gateway'] ?? null));
    }

    /** পেমেন্ট রিসিপ্ট (প্রিন্ট/PDF হিসেবে সেভ) */
    public function receipt(Request $request, \App\Models\Payment $payment)
    {
        abort_unless($payment->user_id === $request->user()->id && in_array($payment->status, ['success', 'reversed'], true), 404);

        return view('receipt', ['payment' => $payment->load('user.profile', 'plan.order', 'collector', 'method')]);
    }

    /** SMS লিংক: /pay */
    public function payLink(Request $request)
    {
        $plan = $request->user()->installmentPlans()->whereIn('status', ['active', 'defaulted'])->oldest('id')->first();

        return $plan ? redirect()->route('installments.show', $plan) : redirect()->route('installments.index');
    }

    private function minPayment(InstallmentPlan $plan): string
    {
        $min = Setting::get('min_daily_installment', 100);

        return Money::cmp($plan->remaining(), $min) < 0 ? $plan->remaining() : Money::fromPaisa(Money::toPaisa($min));
    }
}
