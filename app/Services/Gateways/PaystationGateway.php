<?php

namespace App\Services\Gateways;

use App\Exceptions\BusinessException;
use App\Models\Payment;
use App\Models\User;
use App\Support\Gateway;
use Illuminate\Support\Facades\Http;

/**
 * PayStation (paystation.com.bd)। initiate-payment → payment_url এ দোকানদার পেমেন্ট করে → callback_url এ ফেরে
 * (অথবা PayStation সরাসরি IPN পাঠায়) → transaction-status API তে trx_status "success" আর টাকার পরিমাণ মিললে তবেই টাকা যোগ।
 * ব্রাউজারের ?status=Successful কখনো বিশ্বাস করা হয় না। ডক: https://paystation.com.bd/documentation
 */
class PaystationGateway
{
    private array $c;

    public function __construct()
    {
        $this->c = Gateway::paystation();
    }

    /** PayStation টাকা পূর্ণ সংখ্যায় চায়; পয়সা থাকলে দুই ঘর দশমিকসহ পাঠানো হয় */
    public static function amount(string|float|int $amount): string
    {
        $s = number_format((float) $amount, 2, '.', '');

        return str_ends_with($s, '.00') ? substr($s, 0, -3) : $s;
    }

    /** পেমেন্ট শুরু: PayStation এর পেমেন্ট পেজের লিংক ফেরত দেয় */
    public function initiate(array $fields): \Illuminate\Http\Client\Response
    {
        return Http::timeout(30)->acceptJson()->asMultipart()->post($this->c['base_url'] . '/initiate-payment', $fields + [
            'merchantId' => $this->c['merchant_id'],
            'password' => $this->c['password'],
            'currency' => 'BDT',
            'pay_with_charge' => '0', // চার্জ আমরা দিই — দোকানদারের চার্জ আমাদের নিজের নিয়মে (gw_paystation_fee_*) যোগ হয়
        ]);
    }

    public function start(Payment $payment, User $user): string
    {
        $res = $this->initiate([
            'invoice_number' => $payment->tran_id,
            'payment_amount' => self::amount($payment->amount),
            'reference' => $payment->purpose,
            'cust_name' => $user->name,
            'cust_phone' => $user->phone,
            'cust_email' => $user->email ?: 'noemail@example.com',
            'cust_address' => $user->profile?->address ?: 'Bangladesh',
            'callback_url' => route('payment.paystation.return', $payment->tran_id),
            'checkout_items' => mb_substr('Wholesale Club ' . $payment->purpose . ' ' . $payment->tran_id, 0, 190),
        ]);
        $url = $res->json('payment_url');
        if (! $url || (string) $res->json('status_code') !== '200') {
            $payment->update(['status' => 'failed', 'raw_response' => $res->json() ?? ['body' => mb_substr($res->body(), 0, 500)]]);

            throw new BusinessException(__('PayStation পেমেন্ট শুরু করা যায়নি।') . ($res->json('message') ? ' (' . $res->json('message') . ')' : ''));
        }
        $payment->update(['raw_response' => ['create' => $res->json()]]);

        return $url;
    }

    /** PayStation সার্ভার থেকে লেনদেনের আসল অবস্থা (invoice_number = আমাদের tran_id) */
    public function verify(string $invoice): GatewayResult
    {
        $res = Http::timeout(30)->acceptJson()->withHeaders(['merchantId' => $this->c['merchant_id']])
            ->post($this->c['base_url'] . '/transaction-status', ['invoice_number' => $invoice]);
        $d = $res->json() ?? [];
        $row = (array) ($d['data'] ?? []);
        if ((string) ($d['status_code'] ?? '') !== '200' || ! isset($row['trx_status'])) {
            return GatewayResult::pending($d);
        }
        $status = match (strtolower(trim((string) $row['trx_status']))) {
            'success', 'successful', 'complete', 'completed' => 'success',
            'failed', 'failure', 'refund', 'refunded' => 'failed',
            'cancel', 'canceled', 'cancelled' => 'cancelled',
            default => 'pending', // processing
        };

        return new GatewayResult($status, isset($row['payment_amount']) ? (string) $row['payment_amount'] : null, $row['trx_id'] ?? null, $row, $row['invoice_number'] ?? null);
    }
}
