<?php

namespace App\Services\Gateways;

use App\Exceptions\BusinessException;
use App\Models\Payment;
use App\Models\User;
use App\Support\Gateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * নগদ মার্চেন্ট পেমেন্ট গেটওয়ে (Checkout API v-0.2.0)।
 *   ১. initialize → নগদের পাবলিক কী দিয়ে এনক্রিপ্ট করা তথ্য + আমাদের প্রাইভেট কী দিয়ে সিগনেচার
 *   ২. complete   → paymentReferenceId + challenge দিয়ে টাকার পরিমাণ পাঠানো → নগদের পেমেন্ট পেজের URL
 *   ৩. দোকানদার নগদ নম্বর → OTP → PIN দেয়, নগদ callback এ ফেরত পাঠায়
 *   ৪. verify     → সার্ভার থেকে নগদকে জিজ্ঞেস করে status=Success ও টাকার পরিমাণ মিলিয়ে তবেই টাকা যোগ
 */
class NagadGateway
{
    private array $c;

    public function __construct()
    {
        $this->c = Gateway::nagad();
    }

    private function http()
    {
        return Http::timeout(30)->acceptJson()->withHeaders([
            'X-KM-IP-V4' => request()->ip() ?: '127.0.0.1',
            'X-KM-Api-Version' => 'v-0.2.0',
            'X-KM-Client-Type' => 'PC_WEB',
        ]);
    }

    public function start(Payment $payment, User $user): string
    {
        $orderId = $payment->tran_id;
        $now = now('Asia/Dhaka')->format('YmdHis');
        $init = $this->http()->post($this->c['base_url'] . 'check-out/initialize/' . $this->c['merchant_id'] . '/' . $orderId, [
            'accountNumber' => $this->c['merchant_number'],
            'dateTime' => $now,
            'sensitiveData' => $this->encrypt(['merchantId' => $this->c['merchant_id'], 'datetime' => $now, 'orderId' => $orderId, 'challenge' => Str::random(40)]),
            'signature' => $this->sign(['merchantId' => $this->c['merchant_id'], 'datetime' => $now, 'orderId' => $orderId]),
        ]);
        $data = $init->json('sensitiveData') ? $this->decrypt($init->json('sensitiveData')) : [];
        if (empty($data['paymentReferenceId']) || empty($data['challenge'])) {
            $this->fail($payment, ['initialize' => $init->json() ?? mb_substr($init->body(), 0, 500)]);
        }

        $amount = number_format((float) $payment->amount, 2, '.', '');
        $complete = $this->http()->post($this->c['base_url'] . 'check-out/complete/' . $data['paymentReferenceId'], [
            'sensitiveData' => $this->encrypt(['merchantId' => $this->c['merchant_id'], 'orderId' => $orderId, 'currencyCode' => '050', 'amount' => $amount, 'challenge' => $data['challenge']]),
            'signature' => $this->sign(['merchantId' => $this->c['merchant_id'], 'orderId' => $orderId, 'currencyCode' => '050', 'amount' => $amount, 'challenge' => $data['challenge']]),
            'merchantCallbackURL' => $this->c['callback_url'],
            'additionalMerchantInfo' => ['purpose' => $payment->purpose, 'customer' => $user->phone],
        ]);
        $url = $complete->json('callBackUrl');
        if ($complete->json('status') !== 'Success' || ! $url) {
            $this->fail($payment, ['complete' => $complete->json() ?? mb_substr($complete->body(), 0, 500)]);
        }
        $payment->update(['gateway_ref' => $data['paymentReferenceId'], 'raw_response' => ['complete' => $complete->json()]]);

        return $url;
    }

    public function verify(string $paymentRefId): GatewayResult
    {
        $res = $this->http()->get($this->c['base_url'] . 'verify/payment/' . $paymentRefId);
        $d = $res->json() ?? [];
        if (! $res->successful() || ! isset($d['status'])) {
            return GatewayResult::pending($d);
        }
        $status = match ($d['status']) {
            'Success' => 'success',
            'Aborted', 'Cancelled' => 'cancelled',
            'Ready', 'InProgress', 'Initiated' => 'pending',
            default => 'failed',
        };

        return new GatewayResult($status, $d['amount'] ?? null, $d['issuerPaymentRefNo'] ?? ($d['paymentRefId'] ?? null), $d, $d['orderId'] ?? null);
    }

    private function fail(Payment $payment, array $raw): never
    {
        $payment->update(['status' => 'failed', 'raw_response' => $raw]);
        Log::warning('Nagad start failed', ['tran_id' => $payment->tran_id, 'reason' => data_get($raw, '*.reason') ?? data_get($raw, '*.message')]);

        throw new BusinessException(__('নগদ পেমেন্ট শুরু করা যায়নি। অ্যাডমিন নগদ API সেটিং যাচাই করুন।'));
    }

    private function encrypt(array $data): string
    {
        $key = openssl_get_publickey($this->c['public_key']);
        if (! $key || ! openssl_public_encrypt(json_encode($data), $out, $key)) {
            throw new BusinessException(__('নগদের পাবলিক কী সঠিক নয়। সেটআপ পেজে আবার দিন।'));
        }

        return base64_encode($out);
    }

    private function sign(array $data): string
    {
        $key = openssl_get_privatekey($this->c['private_key']);
        if (! $key || ! openssl_sign(json_encode($data), $sig, $key, OPENSSL_ALGO_SHA256)) {
            throw new BusinessException(__('মার্চেন্ট প্রাইভেট কী সঠিক নয়। সেটআপ পেজে আবার দিন।'));
        }

        return base64_encode($sig);
    }

    private function decrypt(string $data): array
    {
        $key = openssl_get_privatekey($this->c['private_key']);
        if (! $key || ! openssl_private_decrypt(base64_decode($data), $out, $key)) {
            return [];
        }

        return json_decode($out, true) ?: [];
    }
}
