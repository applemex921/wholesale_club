<?php

namespace App\Services\Gateways;

use App\Exceptions\BusinessException;
use App\Models\CardGateway;
use App\Models\Payment;
use App\Models\User;
use App\Support\Brand;
use Illuminate\Support\Facades\Http;

/**
 * ব্যাংকের কার্ড গেটওয়ে — Mastercard Payment Gateway Services (MPGS) Hosted Checkout।
 *   ১. INITIATE_CHECKOUT → session.id + successIndicator
 *   ২. আমাদের পেজ ব্যাংকের checkout.min.js লোড করে ব্যাংকের কার্ড পেমেন্ট পেজ খোলে (Visa/Master/Amex, 3D Secure OTP)
 *   ৩. ফেরার সময় resultIndicator == successIndicator কিনা দেখে, তারপর ORDER RETRIEVE করে
 *      result=SUCCESS, status=CAPTURED ও টাকার পরিমাণ মিললে তবেই টাকা যোগ
 */
class MpgsGateway
{
    public function __construct(private CardGateway $g)
    {
    }

    private function http()
    {
        return Http::timeout(30)->acceptJson()->withBasicAuth('merchant.' . $this->g->merchant_id, (string) $this->g->api_password);
    }

    /** @return array{session:string, success:string} */
    public function start(Payment $payment, User $user): array
    {
        $res = $this->http()->post($this->g->apiBase() . '/session', [
            'apiOperation' => 'INITIATE_CHECKOUT',
            'interaction' => [
                'operation' => in_array($this->g->operation, ['PURCHASE', 'PAY'], true) ? $this->g->operation : 'PURCHASE',
                'returnUrl' => route('payment.card.return', $payment->tran_id),
                'cancelUrl' => route('payment.card.return', [$payment->tran_id, 'cancel' => 1]),
                'merchant' => ['name' => mb_substr($this->g->merchant_name ?: Brand::name(), 0, 40)],
                'displayControl' => ['billingAddress' => 'HIDE', 'shipping' => 'HIDE'],
            ],
            'order' => [
                'id' => $payment->tran_id,
                'amount' => number_format((float) $payment->amount, 2, '.', ''),
                'currency' => 'BDT',
                'description' => $payment->purpose . ' ' . $user->phone,
            ],
        ]);
        $session = $res->json('session.id');
        if (! $session || $res->json('result') !== 'SUCCESS') {
            $payment->update(['status' => 'failed', 'raw_response' => ['session' => $res->json() ?? mb_substr($res->body(), 0, 500)]]);

            throw new BusinessException(__('কার্ড পেমেন্ট শুরু করা যায়নি।') . ' ' . ($res->json('error.explanation') ?? ''));
        }
        $payment->update(['val_id' => $session, 'gateway_ref' => (string) $res->json('successIndicator')]);

        return ['session' => $session, 'success' => (string) $res->json('successIndicator')];
    }

    public function scriptUrl(): string
    {
        return rtrim($this->g->base_url, '/') . '/static/checkout/checkout.min.js';
    }

    public function verify(string $orderId): GatewayResult
    {
        $res = $this->http()->get($this->g->apiBase() . '/order/' . rawurlencode($orderId));
        $d = $res->json() ?? [];
        if (! $res->successful() || ! isset($d['status'])) {
            return $res->status() === 404 ? new GatewayResult('failed', raw: $d) : GatewayResult::pending($d);
        }
        $ok = ($d['result'] ?? null) === 'SUCCESS' && in_array($d['status'], ['CAPTURED', 'PURCHASED'], true) && ($d['currency'] ?? 'BDT') === 'BDT';
        $status = $ok ? 'success' : (in_array($d['status'], ['AUTHENTICATION_INITIATED', 'AUTHENTICATION_PENDING'], true) ? 'pending' : 'failed');
        $trx = collect($d['transaction'] ?? [])->last();

        return new GatewayResult($status, isset($d['totalCapturedAmount']) ? (string) $d['totalCapturedAmount'] : ($d['amount'] ?? null), $trx['transaction']['receipt'] ?? ($trx['transaction']['id'] ?? null), $d, $d['id'] ?? null);
    }
}
