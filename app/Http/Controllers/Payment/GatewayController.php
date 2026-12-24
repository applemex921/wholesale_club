<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Gateways\MpgsGateway;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/**
 * নগদ, aamarPay, shurjoPay, PayStation ও ব্যাংক কার্ড (MPGS) থেকে ফেরার রুট।
 * প্রতিটিতে গেটওয়ের সার্ভারকে আবার জিজ্ঞেস করে (verify API) তবেই টাকা যোগ হয় — PaymentService::applyResult()।
 */
class GatewayController extends Controller
{
    public function nagad(Request $request, PaymentService $payments)
    {
        return $this->result($payments->nagadCallback($request->query()), $request->query('status'));
    }

    public function aamarpay(Request $request, string $type, PaymentService $payments)
    {
        abort_unless(in_array($type, ['success', 'fail', 'cancel'], true), 404);

        return $this->result($payments->aamarpayReturn($request->all()), $type === 'cancel' ? 'cancel' : null);
    }

    public function shurjopay(Request $request, string $tran, PaymentService $payments)
    {
        return $this->result($payments->shurjopayReturn($tran));
    }

    /** PayStation থেকে ফেরা (?status=Successful|Failed|Canceled&invoice_number=..&trx_id=..) */
    public function paystation(Request $request, string $tran, PaymentService $payments)
    {
        $status = strtolower((string) $request->input('status'));

        return $this->result($payments->paystationReturn($tran, $request->all()), in_array($status, ['canceled', 'cancelled'], true) ? 'cancel' : null);
    }

    /** v6.1 EPS থেকে ফেরা: /payment/eps/{tran}/success|fail|cancel */
    public function eps(Request $request, string $tran, string $type, PaymentService $payments)
    {
        abort_unless(in_array($type, ['success', 'fail', 'cancel'], true), 404);

        return $this->result($payments->epsReturn($tran, $type, $request->only(['Status', 'status', 'MerchantTransactionId', 'merchantTransactionId', 'EPSTransactionId'])), $type === 'cancel' ? 'cancel' : null);
    }

    /** PayStation IPN (সফল লেনদেনে PayStation সার্ভার থেকে JSON POST) — 2xx না পেলে PayStation আবার পাঠায় */
    public function paystationIpn(Request $request, PaymentService $payments)
    {
        $payment = $payments->paystationReturn((string) $request->input('invoice_number'), $request->only(['invoice_number', 'trx_status', 'trx_id', 'trx_amount', 'payment_method']), true);

        return response()->json(['received' => true, 'status' => $payment?->status]);
    }

    /** ব্যাংকের কার্ড পেমেন্ট পেজ খোলার জন্য আমাদের ছোট পেজ (ব্যাংকের checkout.min.js) */
    public function cardPay(Request $request, string $tran)
    {
        $payment = Payment::where('tran_id', $tran)->where('gateway', 'card')->where('user_id', $request->user()?->id)->firstOrFail();
        abort_unless($payment->status === 'initiated' && $payment->val_id && $payment->cardGateway, 404);

        return view('payment.card', [
            'payment' => $payment,
            'script' => (new MpgsGateway($payment->cardGateway))->scriptUrl(),
            'session' => $payment->val_id,
            'bank' => $payment->cardGateway,
        ]);
    }

    public function cardReturn(Request $request, string $tran, PaymentService $payments)
    {
        return $this->result($payments->cardReturn($tran, $request->query('resultIndicator'), $request->boolean('cancel')), $request->boolean('cancel') ? 'cancel' : null);
    }

    /** Stripe Checkout থেকে ফেরা */
    public function stripe(Request $request, string $tran, PaymentService $payments)
    {
        return $this->result($payments->stripeReturn($tran, $request->boolean('cancel')), $request->boolean('cancel') ? 'cancel' : null);
    }

    /** Stripe webhook — সিগনেচার ভুল হলে 400 */
    public function stripeWebhook(Request $request, PaymentService $payments)
    {
        $ok = $payments->stripeWebhook($request->getContent(), $request->header('Stripe-Signature'));

        return response()->json(['received' => $ok], $ok ? 200 : 400);
    }

    private function result(?Payment $payment, ?string $hint = null)
    {
        [$message, $type] = match (true) {
            $payment?->status === 'success' => ['পেমেন্ট সফল হয়েছে, ধন্যবাদ।', 'success'],
            $payment?->status === 'cancelled' || in_array(strtolower((string) $hint), ['cancel', 'aborted', 'cancelled'], true) => ['পেমেন্ট বাতিল করা হয়েছে।', 'error'],
            $payment?->status === 'initiated' => ['পেমেন্ট যাচাই চলছে। কয়েক মিনিটের মধ্যে ব্যালেন্স আপডেট হবে।', 'success'],
            default => ['পেমেন্ট ব্যর্থ হয়েছে।', 'error'],
        };

        return view('payment.result', compact('message', 'type', 'payment'));
    }
}
