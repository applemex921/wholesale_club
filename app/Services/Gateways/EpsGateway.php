<?php

namespace App\Services\Gateways;

use App\Exceptions\BusinessException;
use App\Models\Payment;
use App\Models\User;
use App\Support\Gateway;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * EPS (Easy Payment System, eps.com.bd) — v6.1
 *   ১. POST /v1/Auth/GetToken  {userName, password}            x-hash = HMAC-SHA512(userName, Hash Key) → Base64
 *   ২. POST /v1/EPSEngine/InitializeEPS  (Bearer token)         x-hash = HMAC-SHA512(merchantTransactionId, Hash Key)
 *      → RedirectURL এ দোকানদার/কাস্টমার পেমেন্ট করে → successUrl / failUrl / cancelUrl এ ফেরে
 *   ৩. GET  /v1/EPSEngine/CheckMerchantTransactionStatus?merchantTransactionId=…  (Bearer + x-hash)
 *      → Status "Success" আর টাকার পরিমাণ মিললে তবেই টাকা যোগ। ব্রাউজারের কথায় কখনো নয়।
 * সব তথ্য (User Name, Password, Store ID, Hash Key) অ্যাডমিন → সেটআপ → পেমেন্ট থেকে দেওয়া হয়; কোডে কিছু লেখা নেই।
 */
class EpsGateway
{
    private array $c;

    public function __construct()
    {
        $this->c = Gateway::eps();
    }

    /** EPS এর নিয়ম: HMAC-SHA512 (কী = Hash Key), ফল Base64 */
    public function hash(string $data): string
    {
        return base64_encode(hash_hmac('sha512', $data, $this->c['hash_key'], true));
    }

    private function cacheKey(): string
    {
        return 'eps.token.' . md5($this->c['username'] . $this->c['base_url'] . $this->c['store_id']);
    }

    /** টোকেন (৩০ মিনিট ক্যাশ; সমস্যা হলে নতুন করে নেয়) */
    public function token(bool $fresh = false): string
    {
        if ($fresh) {
            Cache::forget($this->cacheKey());
        }
        $token = Cache::get($this->cacheKey());
        if ($token) {
            return $token;
        }
        $res = $this->tokenResponse();
        $token = (string) ($res->json('token') ?? $res->json('Token') ?? '');
        if ($token === '') {
            throw new BusinessException(__('EPS এ লগইন করা যায়নি। অ্যাডমিন EPS এর User Name, Password ও Hash Key যাচাই করুন।')
                . (($m = $res->json('errorMessage') ?? $res->json('ErrorMessage')) ? ' (' . mb_substr((string) $m, 0, 150) . ')' : ''));
        }
        Cache::put($this->cacheKey(), $token, now()->addMinutes(30));

        return $token;
    }

    public function tokenResponse(): \Illuminate\Http\Client\Response
    {
        return Http::timeout(30)->acceptJson()->asJson()->withHeaders(['x-hash' => $this->hash($this->c['username'])])
            ->post($this->c['base_url'] . '/v1/Auth/GetToken', ['userName' => $this->c['username'], 'password' => $this->c['password']]);
    }

    private function api(string $merchantTxnId, bool $fresh = false): \Illuminate\Http\Client\PendingRequest
    {
        return Http::timeout(30)->acceptJson()->asJson()->withToken($this->token($fresh))->withHeaders(['x-hash' => $this->hash($merchantTxnId)]);
    }

    /** InitializeEPS এর বডি — EPS এর Postman কালেকশনের সব ঘর */
    public function body(Payment $payment, User $user): array
    {
        $order = $payment->order()->with('items')->first();
        $a = (array) ($order?->address_snapshot ?? []);
        $p = $user->profile;
        $address = mb_substr($order?->deliveryAddress() ?: trim(($p?->address ?? '') . ', ' . ($p?->upazila?->name ?? ''), ', ') ?: 'Bangladesh', 0, 200);
        $city = (string) ($a['district'] ?? $p?->upazila?->district?->name ?? 'Dhaka');
        $state = (string) ($a['upazila'] ?? $p?->upazila?->name ?? $city);
        $phone = (string) ($a['phone'] ?? $user->phone);
        $name = mb_substr((string) ($a['name'] ?? $user->name), 0, 100);
        $amount = (float) number_format((float) $payment->amount, 2, '.', '');

        $items = $order ? $order->items->map(fn ($i) => [
            'ProductName' => mb_substr((string) $i->product_name_snapshot, 0, 100),
            'NoOfItem' => (string) $i->qty,
            'ProductProfile' => 'general',
            'ProductCategory' => 'general',
            'ProductPrice' => number_format((float) $i->unit_price, 2, '.', ''),
        ])->values()->all() : [];
        if (! $items) {
            $items = [['ProductName' => 'Wholesale Club ' . $payment->purpose, 'NoOfItem' => '1', 'ProductProfile' => 'general', 'ProductCategory' => 'general', 'ProductPrice' => number_format($amount, 2, '.', '')]];
        }

        return [
            'storeId' => $this->c['store_id'],
            'merchantTransactionId' => $payment->tran_id,              // প্রতিবার নতুন (আমাদের tran_id)
            'CustomerOrderId' => $order?->order_no ?? $payment->tran_id,
            'transactionTypeId' => (int) $this->c['transaction_type'],
            'financialEntityId' => 0,
            'transitionStatusId' => 0,
            'totalAmount' => $amount,
            'ipAddress' => (string) (request()->ip() ?? '127.0.0.1'),
            'version' => '1',
            'successUrl' => route('payment.eps.return', [$payment->tran_id, 'success']),
            'failUrl' => route('payment.eps.return', [$payment->tran_id, 'fail']),
            'cancelUrl' => route('payment.eps.return', [$payment->tran_id, 'cancel']),
            'customerName' => $name,
            'customerEmail' => $user->email ?: 'noemail@example.com',
            'customerAddress' => $address,
            'customerAddress2' => (string) ($a['address_note'] ?? ''),
            'customerCity' => $city,
            'customerState' => $state,
            'customerPostcode' => '1000',
            'customerCountry' => 'BD',
            'customerPhone' => $phone,
            'shipmentName' => $name,
            'shipmentAddress' => $address,
            'shipmentAddress2' => (string) ($a['address_note'] ?? ''),
            'shipmentCity' => $city,
            'shipmentState' => $state,
            'shipmentPostcode' => '1000',
            'shipmentCountry' => 'BD',
            'valueA' => $payment->purpose,
            'valueB' => (string) $payment->id,
            'valueC' => '',
            'valueD' => '',
            'shippingMethod' => 'NO',
            'noOfItem' => (string) count($items),
            'productName' => mb_substr(implode(', ', array_column($items, 'ProductName')), 0, 200),
            'productProfile' => 'general',
            'productCategory' => 'general',
            'ProductList' => $items,
        ];
    }

    public function start(Payment $payment, User $user): string
    {
        $body = $this->body($payment, $user);
        $res = $this->api($payment->tran_id)->post($this->c['base_url'] . '/v1/EPSEngine/InitializeEPS', $body);
        if ($res->status() === 401) { // টোকেনের মেয়াদ শেষ → নতুন টোকেন নিয়ে আরেকবার
            $res = $this->api($payment->tran_id, true)->post($this->c['base_url'] . '/v1/EPSEngine/InitializeEPS', $body);
        }
        $url = $res->json('RedirectURL') ?? $res->json('redirectURL') ?? $res->json('redirectUrl');
        $err = $res->json('ErrorMessage') ?? $res->json('errorMessage');
        if (! $url || $err) {
            $payment->update(['status' => 'failed', 'raw_response' => $res->json() ?? ['body' => mb_substr($res->body(), 0, 500)]]);

            throw new BusinessException(__('EPS পেমেন্ট শুরু করা যায়নি।') . ($err ? ' (' . mb_substr((string) $err, 0, 150) . ')' : ''));
        }
        $payment->update(['gateway_ref' => (string) ($res->json('TransactionId') ?? $res->json('transactionId') ?? '') ?: null, 'raw_response' => ['create' => $res->json()]]);

        return $url;
    }

    /** EPS সার্ভার থেকে লেনদেনের আসল অবস্থা */
    public function verify(string $merchantTxnId): GatewayResult
    {
        $url = $this->c['base_url'] . '/v1/EPSEngine/CheckMerchantTransactionStatus';
        $res = $this->api($merchantTxnId)->get($url, ['merchantTransactionId' => $merchantTxnId]);
        if ($res->status() === 401) {
            $res = $this->api($merchantTxnId, true)->get($url, ['merchantTransactionId' => $merchantTxnId]);
        }
        $d = (array) ($res->json() ?? []);
        $get = fn (string $k) => $d[$k] ?? $d[lcfirst($k)] ?? null;
        if (! $res->successful() || $get('Status') === null) {
            return GatewayResult::pending($d);
        }
        $status = match (strtolower(trim((string) $get('Status')))) {
            'success', 'successful', 'paid', 'complete', 'completed' => 'success',
            'failed', 'fail', 'failure', 'declined', 'refund', 'refunded' => 'failed',
            'cancel', 'canceled', 'cancelled' => 'cancelled',
            default => 'pending', // Initiated / Pending / Processing
        };
        $amount = $get('TotalAmount');

        return new GatewayResult($status, $amount !== null ? number_format((float) $amount, 2, '.', '') : null,
            (string) ($get('EpsTransactionId') ?? $get('EPSTransactionId') ?? $get('TransactionId') ?? '') ?: null, $d, $get('MerchantTransactionId'));
    }
}
