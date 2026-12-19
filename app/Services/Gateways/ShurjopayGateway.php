<?php

namespace App\Services\Gateways;

use App\Exceptions\BusinessException;
use App\Models\Payment;
use App\Models\User;
use App\Support\Gateway;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * shurjoPay (REST API v2)। get_token → secret-pay (checkout_url) → দোকানদার পেমেন্ট করে return_url এ ফেরে
 * (?order_id=sp_order_id) → verification API তে sp_code 1000 ও টাকার পরিমাণ মিললে তবেই টাকা যোগ।
 */
class ShurjopayGateway
{
    private array $c;

    public function __construct()
    {
        $this->c = Gateway::shurjopay();
    }

    private function token(): array
    {
        return Cache::remember('shurjopay.token.' . md5($this->c['username'] . $this->c['base_url']), now()->addMinutes(50), function () {
            $res = Http::timeout(30)->acceptJson()->post($this->c['base_url'] . '/api/get_token', ['username' => $this->c['username'], 'password' => $this->c['password']]);
            if (! $res->json('token')) {
                throw new BusinessException(__('shurjoPay এ সংযোগ করা যায়নি। অ্যাডমিন shurjoPay ইউজারনেম/পাসওয়ার্ড যাচাই করুন।'));
            }

            return ['token' => $res->json('token'), 'store_id' => $res->json('store_id'), 'type' => $res->json('token_type') ?: 'Bearer'];
        });
    }

    public function start(Payment $payment, User $user): string
    {
        $t = $this->token();
        $res = Http::timeout(30)->acceptJson()->withToken($t['token'], $t['type'])->post($this->c['base_url'] . '/api/secret-pay', [
            'prefix' => $this->c['prefix'],
            'token' => $t['token'],
            'store_id' => $t['store_id'],
            'return_url' => route('payment.shurjopay.return', $payment->tran_id),
            'cancel_url' => route('payment.shurjopay.return', $payment->tran_id),
            'amount' => number_format((float) $payment->amount, 2, '.', ''),
            'order_id' => $payment->tran_id,
            'currency' => 'BDT',
            'customer_name' => $user->name,
            'customer_address' => $user->profile?->address ?: 'Bangladesh',
            'customer_phone' => $user->phone,
            'customer_city' => $user->profile?->district?->name ?: 'Dhaka',
            'customer_post_code' => '1200',
            'customer_email' => $user->email ?: 'noemail@example.com',
            'client_ip' => request()->ip() ?: '127.0.0.1',
            'value1' => $payment->purpose,
        ]);
        $url = $res->json('checkout_url');
        if (! $url) {
            Cache::forget('shurjopay.token.' . md5($this->c['username'] . $this->c['base_url']));
            $payment->update(['status' => 'failed', 'raw_response' => $res->json() ?? ['body' => mb_substr($res->body(), 0, 500)]]);

            throw new BusinessException(__('shurjoPay পেমেন্ট শুরু করা যায়নি।'));
        }
        $payment->update(['gateway_ref' => $res->json('sp_order_id'), 'raw_response' => ['create' => $res->json()]]);

        return $url;
    }

    public function verify(string $spOrderId): GatewayResult
    {
        $t = $this->token();
        $res = Http::timeout(30)->acceptJson()->withToken($t['token'], $t['type'])->post($this->c['base_url'] . '/api/verification', ['order_id' => $spOrderId]);
        $d = $res->json() ?? [];
        $row = isset($d[0]) ? $d[0] : $d;
        if (! isset($row['sp_code'])) {
            return GatewayResult::pending($d);
        }
        $code = (string) $row['sp_code'];
        $status = match ($code) {
            '1000' => 'success',
            '1002' => 'cancelled',
            '1001', '1003', '1004', '1005', '1011', '1064', '1068' => 'failed',
            default => 'pending',
        };

        return new GatewayResult($status, $row['amount'] ?? ($row['payable_amount'] ?? null), $row['bank_trx_id'] ?? null, $row, $row['customer_order_id'] ?? null);
    }
}
