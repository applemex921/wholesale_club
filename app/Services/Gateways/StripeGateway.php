<?php

namespace App\Services\Gateways;

use App\Exceptions\BusinessException;
use App\Models\Payment;
use App\Models\User;
use App\Support\Gateway;
use App\Support\Money;
use Illuminate\Support\Facades\Http;

/**
 * Stripe Checkout (আন্তর্জাতিক Visa/Mastercard/Amex, Apple Pay, Google Pay)।
 *   start()  → Checkout Session তৈরি, দোকানদারকে Stripe এর পেমেন্ট পেজে পাঠায়
 *   verify() → সার্ভার থেকে Session আবার এনে payment_status = paid, টাকা ও client_reference_id মেলায়
 *   webhook  → checkout.session.completed এলে Stripe-Signature (HMAC-SHA256) যাচাই করে verify() চালায়
 * মুদ্রা BDT না হলে (যেমন USD) সেটআপের rate দিয়ে টাকা → ডলার রূপান্তর হয়।
 */
class StripeGateway
{
    private const API = 'https://api.stripe.com/v1';

    private array $c;

    public function __construct()
    {
        $this->c = Gateway::stripe();
    }

    /** টাকা → Stripe এর ছোট একক (পয়সা/সেন্ট) */
    public function minorAmount(string $bdt): int
    {
        $paisa = Money::toPaisa($bdt);
        if ($this->c['currency'] === 'bdt') {
            return $paisa;
        }

        return (int) round($paisa / $this->c['rate']);
    }

    public function start(Payment $payment, User $user): string
    {
        $res = Http::timeout(30)->asForm()->withToken($this->c['secret_key'])->post(self::API . '/checkout/sessions', [
            'mode' => 'payment',
            'client_reference_id' => $payment->tran_id,
            'success_url' => route('payment.stripe.return', $payment->tran_id) . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('payment.stripe.return', $payment->tran_id) . '?cancel=1',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $this->c['currency'],
                    'unit_amount' => $this->minorAmount((string) $payment->amount),
                    'product_data' => ['name' => config('app.name') . ' · ' . $payment->tran_id],
                ],
            ]],
            'metadata' => ['tran_id' => $payment->tran_id, 'user_id' => $user->id],
            'customer_email' => $user->email ?: null,
        ]);
        $id = $res->json('id');
        $url = $res->json('url');
        if (! $id || ! $url) {
            $payment->update(['status' => 'failed', 'raw_response' => ['create' => $res->json() ?? ['body' => mb_substr($res->body(), 0, 500)]]]);

            throw new BusinessException(__('Stripe পেমেন্ট শুরু করা যায়নি। অ্যাডমিন Stripe সেটিং যাচাই করুন।'));
        }
        $payment->update(['gateway_ref' => $id]);

        return $url;
    }

    public function verify(Payment $payment): GatewayResult
    {
        if (! $payment->gateway_ref) {
            return GatewayResult::pending([]);
        }
        $d = Http::timeout(30)->withToken($this->c['secret_key'])->get(self::API . '/checkout/sessions/' . urlencode($payment->gateway_ref))->json() ?? [];
        $status = match (true) {
            ($d['payment_status'] ?? '') === 'paid' => 'success',
            ($d['status'] ?? '') === 'expired' => 'cancelled',
            ($d['status'] ?? '') === 'open' => 'pending',
            default => 'failed',
        };
        // Stripe এর টাকার পরিমাণ মিললে তবেই আমাদের টাকায় সমান ধরা হবে
        $amountOk = (int) ($d['amount_total'] ?? -1) === $this->minorAmount((string) $payment->amount)
            && strtolower((string) ($d['currency'] ?? '')) === $this->c['currency'];

        return new GatewayResult($status, $amountOk ? (string) $payment->amount : '0.00', $d['payment_intent'] ?? null, $d, $d['client_reference_id'] ?? null);
    }

    /** Stripe-Signature হেডার যাচাই (t=…,v1=…), ৫ মিনিটের বেশি পুরনো হলে বাতিল */
    public function validSignature(string $body, ?string $header): bool
    {
        if (! $this->c['webhook_secret'] || ! $header) {
            return false;
        }
        $parts = [];
        foreach (explode(',', $header) as $kv) {
            [$k, $v] = array_pad(explode('=', trim($kv), 2), 2, '');
            $parts[$k][] = $v;
        }
        $t = (int) ($parts['t'][0] ?? 0);
        if (! $t || abs(time() - $t) > 300) {
            return false;
        }
        $expected = hash_hmac('sha256', $t . '.' . $body, $this->c['webhook_secret']);
        foreach ($parts['v1'] ?? [] as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
