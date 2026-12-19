<?php

namespace App\Services\Gateways;

use App\Exceptions\BusinessException;
use App\Models\Payment;
use App\Models\User;
use App\Support\Gateway;
use Illuminate\Support\Facades\Http;

/**
 * aamarPay (JSON API)। এক গেটওয়েতে বিকাশ, নগদ, রকেট, উপায়, Visa/Master/Amex ও ইন্টারনেট ব্যাংকিং।
 * success/fail/cancel এ aamarPay POST করে ফেরত পাঠায়; তারপর সার্ভার থেকে trxcheck API দিয়ে যাচাই।
 */
class AamarpayGateway
{
    private array $c;

    public function __construct()
    {
        $this->c = Gateway::aamarpay();
    }

    public function start(Payment $payment, User $user): string
    {
        $res = Http::timeout(30)->acceptJson()->post($this->c['base_url'] . '/jsonpost.php', [
            'store_id' => $this->c['store_id'],
            'signature_key' => $this->c['signature_key'],
            'tran_id' => $payment->tran_id,
            'amount' => number_format((float) $payment->amount, 2, '.', ''),
            'currency' => 'BDT',
            'desc' => $payment->purpose,
            'cus_name' => $user->name,
            'cus_email' => $user->email ?: 'noemail@example.com',
            'cus_phone' => $user->phone,
            'cus_add1' => $user->profile?->address ?: 'Bangladesh',
            'cus_city' => $user->profile?->district?->name ?: 'Dhaka',
            'cus_country' => 'Bangladesh',
            'success_url' => route('payment.aamarpay.return', 'success'),
            'fail_url' => route('payment.aamarpay.return', 'fail'),
            'cancel_url' => route('payment.aamarpay.return', 'cancel'),
            'type' => 'json',
        ]);
        $url = $res->json('payment_url');
        if (! $url) {
            $payment->update(['status' => 'failed', 'raw_response' => $res->json() ?? ['body' => mb_substr($res->body(), 0, 500)]]);

            throw new BusinessException(__('aamarPay পেমেন্ট শুরু করা যায়নি। অ্যাডমিন aamarPay সেটিং যাচাই করুন।'));
        }

        return $url;
    }

    public function verify(string $tranId): GatewayResult
    {
        $res = Http::timeout(30)->acceptJson()->get($this->c['base_url'] . '/api/v1/trxcheck/request.php', [
            'request_id' => $tranId, 'store_id' => $this->c['store_id'], 'signature_key' => $this->c['signature_key'], 'type' => 'json',
        ]);
        $d = $res->json() ?? [];
        $ps = strtolower((string) ($d['pay_status'] ?? ''));
        if ($ps === '') {
            return GatewayResult::pending($d);
        }
        $status = match (true) {
            $ps === 'successful' => 'success',
            str_contains($ps, 'cancel') => 'cancelled',
            in_array($ps, ['pending', 'initiated', 'processing'], true) => 'pending',
            default => 'failed',
        };

        return new GatewayResult($status, $d['amount'] ?? null, $d['pg_txnid'] ?? null, $d, $d['mer_txnid'] ?? null);
    }
}
