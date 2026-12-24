<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\CardGateway;
use App\Models\InstallmentPlan;
use App\Models\IpnLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PaymentRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\Gateways\AamarpayGateway;
use App\Services\Gateways\GatewayResult;
use App\Services\Gateways\MpgsGateway;
use App\Services\Gateways\NagadGateway;
use App\Services\Gateways\EpsGateway;
use App\Services\Gateways\PaystationGateway;
use App\Services\Gateways\ShurjopayGateway;
use App\Services\Gateways\StripeGateway;
use App\Support\GatewayCatalog;
use App\Support\Gateway;
use App\Support\Money;
use App\Support\SmsText;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * সব পেমেন্ট এক জায়গায় (PDF 6.7 + v1.1)। তিন উদ্দেশ্য: wallet_topup / installment / order — সবগুলো শেষে finalize()।
 *
 *   initiate()          → payments রো (initiated) + গেটওয়ে (SSLCommerz বা সরাসরি বিকাশ) → রিডাইরেক্ট URL
 *   handleIpn()         → SSLCommerz IPN। validation API দিয়ে যাচাই করে তবেই টাকা যোগ (ipn_logs এ সব হিট)
 *   bkashCallback()     → বিকাশ পেজ থেকে ফেরার পর execute API দিয়ে নিশ্চিত হয়ে টাকা যোগ
 *   nagadCallback() / aamarpayReturn() / shurjopayReturn() / cardReturn() → গেটওয়ের verify API → applyResult()
 *   reconcile()         → IPN মিস হলে প্রতি ১০ মিনিটে গেটওয়েকে জিজ্ঞেস (A10); ২৪ ঘণ্টা পর expired
 *   submitManual()      → বিকাশ/নগদ/রকেট/ব্যাংকে টাকা পাঠিয়ে TrxID + প্রুফ জমা (pending)
 *   approveRequest()    → অ্যাডমিন যাচাই করে অ্যাপ্রুভ → আসল Payment + টাকা যোগ
 *   recordManual()      → শপে হাতে ক্যাশ (রিসিপ্ট নম্বর অটো), payFromWallet() → ওয়ালেট থেকে কিস্তি
 *   requestReversal() / approveReversal() → ভুল ক্যাশ এন্ট্রি উল্টানো (A9)
 * success/fail/cancel রিডাইরেক্টে কখনো টাকা যোগ হয় না। একই tran_id দুবার এলেও টাকা একবারই যোগ হয়।
 */
class PaymentService
{
    public function __construct(
        private WalletService $wallet,
        private InstallmentService $installments,
        private SmsService $sms,
        private SequenceService $sequence,
    ) {
    }

    private function orders(): OrderService
    {
        return app(OrderService::class);
    }

    /** কোন কোন অনলাইন গেটওয়ে চালু (চেকআউট/ওয়ালেট/কিস্তি পেজে বাটন দেখাতে)। key => দেখানোর নাম */
    public static function onlineGateways(): array
    {
        $list = [];
        if (Gateway::bkashReady()) {
            $list['bkash'] = 'বিকাশ';
        }
        if (Gateway::nagadReady()) {
            $list['nagad'] = 'নগদ';
        }
        foreach (Gateway::cards() as $card) {
            $list['card_' . $card->id] = $card->label();
        }
        if (Gateway::sslcReady() || app()->environment('testing')) {
            $list['sslcommerz'] = 'বিকাশ / নগদ / রকেট / উপায় / কার্ড (SSLCommerz)';
        }
        if (Gateway::aamarpayReady()) {
            $list['aamarpay'] = 'বিকাশ / নগদ / রকেট / উপায় / কার্ড (aamarPay)';
        }
        if (Gateway::shurjopayReady()) {
            $list['shurjopay'] = 'বিকাশ / নগদ / রকেট / উপায় / কার্ড (shurjoPay)';
        }
        if (Gateway::paystationReady()) {
            $list['paystation'] = 'বিকাশ / নগদ / রকেট / উপায় / কার্ড (PayStation)';
        }
        if (Gateway::epsReady()) {
            $list['eps'] = 'বিকাশ / নগদ / রকেট / উপায় / কার্ড (EPS)';
        }
        if (Gateway::stripeReady()) {
            $list['stripe'] = 'International Card (Stripe)';
        }
        // অ্যাডমিন সেটআপে নিজের দেওয়া নাম থাকলে সেটাই দেখাবে
        foreach ($list as $key => $label) {
            $list[$key] = GatewayCatalog::displayName($key, $label);
        }

        return $list;
    }

    /** চেকআউটে গেটওয়ের পাশে লোগো */
    public static function gatewayLogo(string $key): string
    {
        if ($custom = GatewayCatalog::customLogo($key)) {
            return $custom;
        }
        if (str_starts_with($key, 'card_')) {
            return \App\Models\CardGateway::find((int) substr($key, 5))?->logoUrl() ?? asset('images/pay/card.svg');
        }

        return asset('images/pay/' . match ($key) {
            'bkash' => 'bkash.svg',
            'nagad' => 'nagad.svg',
            'stripe' => 'stripe.svg',
            default => 'card.svg',
        });
    }

    public function initiate(User $user, string $purpose, $amount, ?InstallmentPlan $plan = null, ?Order $order = null, ?string $gateway = null): string
    {
        $available = self::onlineGateways();
        $gateway ??= array_key_first($available) ?? 'sslcommerz';
        if (! isset($available[$gateway])) {
            throw new BusinessException(__('পেমেন্ট মেথড সঠিক নয়।'));
        }
        $card = str_starts_with($gateway, 'card_') ? CardGateway::find((int) substr($gateway, 5)) : null;
        // ডিপোজিট (ওয়ালেট টপআপ) এর সর্বনিম্ন/সর্বোচ্চ সীমা — গেটওয়ে অনুযায়ী
        if ($purpose === 'wallet_topup') {
            [$min, $max] = GatewayCatalog::limits($gateway);
            if ($min !== null && Money::cmp($amount, $min) < 0) {
                throw new BusinessException(__(':gateway দিয়ে সর্বনিম্ন :amount টাকা জমা দেওয়া যায়।', ['gateway' => $available[$gateway], 'amount' => Money::format($min)]));
            }
            if ($max !== null && Money::cmp($amount, $max) > 0) {
                throw new BusinessException(__(':gateway দিয়ে সর্বোচ্চ :amount টাকা জমা দেওয়া যায়।', ['gateway' => $available[$gateway], 'amount' => Money::format($max)]));
            }
        }
        // ট্রানজ্যাকশন চার্জ: দোকানদার দিলে টাকার সাথে যোগ হয়; finalize এ শুধু আসল টাকা জমা/হিসাব হয়
        $fee = GatewayCatalog::customerFee($gateway, (string) $amount);
        $payment = Payment::create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'plan_id' => $plan?->id,
            'order_id' => $order?->id,
            'shop_id' => $order?->shop_id ?? $plan?->order?->shop_id ?? $user->profile?->shop_id,
            'amount' => Money::add(Money::fromPaisa(Money::toPaisa($amount)), $fee),
            'gateway_fee' => $fee,
            'currency' => 'BDT',
            'gateway' => $card ? 'card' : $gateway,
            'card_gateway_id' => $card?->id,
            // অনুমানযোগ্য নয় এমন tran_id (PDF v1.1 A10)
            'tran_id' => 'WC' . strtoupper(substr(str_replace('-', '', (string) Str::uuid()), 0, 16)),
            'status' => 'initiated',
            'expires_at' => now()->addDay(),
        ]);

        return match (true) {
            $card !== null => $this->cardStart($payment, $user, $card),
            $gateway === 'bkash' => $this->bkashCreate($payment, $user),
            $gateway === 'nagad' => (new NagadGateway())->start($payment, $user),
            $gateway === 'aamarpay' => (new AamarpayGateway())->start($payment, $user),
            $gateway === 'shurjopay' => (new ShurjopayGateway())->start($payment, $user),
            $gateway === 'paystation' => (new PaystationGateway())->start($payment, $user),
            $gateway === 'eps' => (new EpsGateway())->start($payment, $user),
            $gateway === 'stripe' => (new StripeGateway())->start($payment, $user),
            default => $this->sslcSession($payment, $user, $purpose),
        };
    }

    // ---------------- নগদ / aamarPay / shurjoPay / ব্যাংক কার্ড (MPGS) ----------------

    private function cardStart(Payment $payment, User $user, CardGateway $card): string
    {
        (new MpgsGateway($card))->start($payment, $user);

        return route('payment.card.pay', $payment->tran_id); // এই পেজ ব্যাংকের কার্ড পেমেন্ট পেজ খোলে
    }

    /** নগদ থেকে ফেরা (?payment_ref_id=..&order_id=..&status=..) */
    public function nagadCallback(array $q): ?Payment
    {
        IpnLog::create(['gateway' => 'nagad', 'tran_id' => $q['order_id'] ?? null, 'payload' => $q, 'ip' => request()->ip()]);
        $payment = Payment::where('gateway', 'nagad')->where('tran_id', (string) ($q['order_id'] ?? ''))->first();
        if (! $payment || $payment->status === 'success') {
            return $payment;
        }
        $ref = (string) ($q['payment_ref_id'] ?? $payment->gateway_ref);
        if ($ref === '') {
            return $payment;
        }

        return $this->applyResult($payment, (new NagadGateway())->verify($ref));
    }

    /** aamarPay success/fail/cancel (POST mer_txnid ..) */
    public function aamarpayReturn(array $data): ?Payment
    {
        $tran = (string) ($data['mer_txnid'] ?? $data['tran_id'] ?? '');
        IpnLog::create(['gateway' => 'aamarpay', 'tran_id' => $tran ?: null, 'payload' => $data, 'ip' => request()->ip()]);
        $payment = $tran ? Payment::where('gateway', 'aamarpay')->where('tran_id', $tran)->first() : null;
        if (! $payment || $payment->status === 'success') {
            return $payment;
        }

        return $this->applyResult($payment, (new AamarpayGateway())->verify($payment->tran_id));
    }

    public function shurjopayReturn(string $tranId): ?Payment
    {
        IpnLog::create(['gateway' => 'shurjopay', 'tran_id' => $tranId, 'payload' => request()->query(), 'ip' => request()->ip()]);
        $payment = Payment::where('gateway', 'shurjopay')->where('tran_id', $tranId)->first();
        if (! $payment || $payment->status === 'success' || ! $payment->gateway_ref) {
            return $payment;
        }

        return $this->applyResult($payment, (new ShurjopayGateway())->verify($payment->gateway_ref));
    }

    /**
     * PayStation থেকে ফেরা (callback_url, ?status=Successful|Failed|Canceled&invoice_number=..&trx_id=..) বা IPN (JSON)।
     * দুই ক্ষেত্রেই PayStation সার্ভারকে আবার জিজ্ঞেস করা হয় — ব্রাউজার/IPN এর কথায় টাকা যোগ হয় না।
     */
    public function paystationReturn(string $tranId, array $data = [], bool $ipn = false): ?Payment
    {
        IpnLog::create(['gateway' => 'paystation', 'tran_id' => $tranId ?: null, 'payload' => $data + ['source' => $ipn ? 'ipn' : 'callback'], 'ip' => request()->ip()]);
        $payment = $tranId ? Payment::where('gateway', 'paystation')->where('tran_id', $tranId)->first() : null;
        if (! $payment || $payment->status === 'success' || ! Gateway::paystationReady()) {
            return $payment;
        }
        $result = (new PaystationGateway())->verify($payment->tran_id);
        // সার্ভার এখনো নিশ্চিত না, কিন্তু দোকানদার নিজে বাতিল করে ফিরে এসেছে → বাতিল (টাকা যোগ হয় না, তাই নিরাপদ)
        if ($result->status === 'pending' && ! $ipn && in_array(strtolower((string) ($data['status'] ?? '')), ['canceled', 'cancelled', 'cancel'], true)) {
            $result = new GatewayResult('cancelled', raw: $result->raw);
        }

        return $this->applyResult($payment, $result);
    }

    /** v6.1 EPS থেকে ফেরা (success / fail / cancel) — সবসময় EPS সার্ভারকে জিজ্ঞেস করে তবেই টাকা যোগ */
    public function epsReturn(string $tranId, string $type, array $data = []): ?Payment
    {
        IpnLog::create(['gateway' => 'eps', 'tran_id' => $tranId ?: null, 'payload' => $data + ['source' => $type], 'ip' => request()->ip()]);
        $payment = $tranId ? Payment::where('gateway', 'eps')->where('tran_id', $tranId)->first() : null;
        if (! $payment || $payment->status === 'success' || ! Gateway::epsReady()) {
            return $payment;
        }
        try {
            $result = (new EpsGateway())->verify($payment->tran_id);
        } catch (\Throwable $e) {
            report($e);
            $result = GatewayResult::pending();
        }
        // EPS এখনো নিশ্চিত না, কিন্তু নিজে বাতিল/ব্যর্থ হয়ে ফিরেছে → সেটাই (টাকা যোগ হয় না, তাই নিরাপদ)
        if ($result->status === 'pending' && in_array($type, ['cancel', 'fail'], true)) {
            $result = new GatewayResult($type === 'cancel' ? 'cancelled' : 'failed', raw: $result->raw);
        }

        return $this->applyResult($payment, $result);
    }

    /** Stripe পেজ থেকে ফেরা (?session_id=… বা ?cancel=1) — ব্রাউজারের কথায় নয়, Stripe সার্ভার থেকে যাচাই */
    public function stripeReturn(string $tranId, bool $cancelled = false): ?Payment
    {
        IpnLog::create(['gateway' => 'stripe', 'tran_id' => $tranId, 'payload' => request()->query(), 'ip' => request()->ip()]);
        $payment = Payment::where('gateway', 'stripe')->where('tran_id', $tranId)->first();
        if (! $payment || $payment->status === 'success') {
            return $payment;
        }
        $result = (new StripeGateway())->verify($payment);
        if ($cancelled && $result->status !== 'success') {
            $payment->update(['status' => 'cancelled']);

            return $payment;
        }

        return $this->applyResult($payment, $result);
    }

    /** Stripe webhook (checkout.session.completed / async_payment_succeeded / expired) */
    public function stripeWebhook(string $body, ?string $signature): bool
    {
        $gw = new StripeGateway();
        $event = json_decode($body, true) ?: [];
        $tran = (string) data_get($event, 'data.object.client_reference_id', '');
        IpnLog::create(['gateway' => 'stripe', 'tran_id' => $tran ?: null, 'payload' => ['type' => $event['type'] ?? null, 'id' => $event['id'] ?? null], 'ip' => request()->ip()]);
        if (! $gw->validSignature($body, $signature)) {
            return false;
        }
        $payment = $tran ? Payment::where('gateway', 'stripe')->where('tran_id', $tran)->first() : null;
        if ($payment && $payment->status !== 'success') {
            $this->applyResult($payment, $gw->verify($payment));
        }

        return true;
    }

    public function cardReturn(string $tranId, ?string $resultIndicator, bool $cancelled = false): ?Payment
    {
        IpnLog::create(['gateway' => 'card', 'tran_id' => $tranId, 'payload' => request()->query(), 'ip' => request()->ip()]);
        $payment = Payment::where('gateway', 'card')->where('tran_id', $tranId)->first();
        if (! $payment || $payment->status === 'success' || ! $payment->cardGateway) {
            return $payment;
        }
        if ($cancelled && ! $resultIndicator) {
            $payment->update(['status' => 'cancelled']);

            return $payment;
        }
        if (! $resultIndicator || ! hash_equals((string) $payment->gateway_ref, (string) $resultIndicator)) {
            // ইন্ডিকেটর না মিললেও ব্যাংককে জিজ্ঞেস করে দেখা হয় (ব্রাউজারের কথায় টাকা যোগ হয় না)
            $result = (new MpgsGateway($payment->cardGateway))->verify($payment->tran_id);

            return $result->status === 'success' ? $this->applyResult($payment, $result) : $payment;
        }

        return $this->applyResult($payment, (new MpgsGateway($payment->cardGateway))->verify($payment->tran_id));
    }

    /**
     * সব নতুন গেটওয়ের একই নিয়ম: গেটওয়ের সার্ভার "success" বললে এবং টাকার পরিমাণ (ও অর্ডার আইডি) মিললে তবেই টাকা যোগ।
     * একই পেমেন্ট দুবার এলেও lock + status চেকের কারণে টাকা একবারই যোগ হয়।
     */
    public function applyResult(Payment $payment, GatewayResult $r): Payment
    {
        return DB::transaction(function () use ($payment, $r) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if ($payment->status === 'success' || $r->status === 'pending') {
                return $payment;
            }
            $raw = array_merge((array) $payment->raw_response, ['verify' => $r->raw]);
            if ($r->status !== 'success') {
                $payment->update(['status' => $r->status === 'cancelled' ? 'cancelled' : 'failed', 'raw_response' => $raw]);

                return $payment;
            }
            $okAmount = $r->amount !== null && Money::cmp($r->amount, $payment->amount) === 0;
            $okOrder = $r->orderRef === null || $r->orderRef === $payment->tran_id;
            if (! $okAmount || ! $okOrder) {
                $payment->update(['status' => 'failed', 'raw_response' => $raw]);
                Log::alert('Gateway amount/order mismatch', ['tran_id' => $payment->tran_id, 'gateway' => $payment->gateway]);
                ActivityLogService::log('payment.mismatch', $payment, [], ['gateway' => $payment->gateway, 'amount' => $r->amount]);

                return $payment;
            }
            $payment->update(['status' => 'success', 'receipt_no' => $r->trxId ? mb_substr($r->trxId, 0, 190) : null, 'paid_at' => now(), 'raw_response' => $raw]);
            $this->finalize($payment);

            return $payment;
        });
    }

    // ---------------- SSLCommerz ----------------

    private function sslcSession(Payment $payment, User $user, string $purpose): string
    {
        $cfg = Gateway::sslc();
        $res = Http::asForm()->timeout(30)->post($this->sslcBase() . '/gwprocess/v4/api.php', [
            'store_id' => $cfg['store_id'],
            'store_passwd' => $cfg['store_password'],
            'total_amount' => $payment->amount,
            'currency' => 'BDT',
            'tran_id' => $payment->tran_id,
            'success_url' => $cfg['success_url'],
            'fail_url' => $cfg['fail_url'],
            'cancel_url' => $cfg['cancel_url'],
            'ipn_url' => $cfg['ipn_url'],
            'cus_name' => $user->name,
            'cus_phone' => $user->phone,
            'cus_email' => $user->email ?: 'noemail@example.com',
            'cus_add1' => $user->profile?->address ?: 'Bangladesh',
            'cus_city' => $user->profile?->district?->name ?: 'Dhaka',
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'product_name' => $purpose,
            'product_category' => 'wholesale',
            'product_profile' => 'general',
        ]);
        $url = $res->json('GatewayPageURL');
        if (! $res->successful() || ! $url) {
            // স্টোর পাসওয়ার্ড কখনো লগে যাবে না — শুধু গেটওয়ের উত্তর
            $payment->update(['status' => 'failed', 'raw_response' => $res->json() ?? ['body' => mb_substr($res->body(), 0, 500)]]);
            throw new BusinessException(__('পেমেন্ট গেটওয়ে চালু করা যায়নি। পরে চেষ্টা করুন।'));
        }

        return $url;
    }

    /** IPN হ্যান্ডলার — টাকার মূল সোর্স */
    public function handleIpn(array $data): ?Payment
    {
        $tranId = $data['tran_id'] ?? null;
        $log = IpnLog::create(['gateway' => 'sslcommerz', 'tran_id' => $tranId, 'payload' => $data, 'ip' => request()->ip()]);
        if (! $tranId) {
            $log->update(['error' => 'tran_id নেই']);

            return null;
        }

        $payment = DB::transaction(function () use ($tranId, $data, $log) {
            $payment = Payment::where('tran_id', $tranId)->lockForUpdate()->first();
            if (! $payment || $payment->status === 'success') {
                $log->update(['error' => $payment ? 'আগেই প্রসেস হয়েছে' : 'অজানা tran_id']);

                return $payment; // idempotent
            }
            $valId = $data['val_id'] ?? null;
            if (! $valId || ! in_array($data['status'] ?? '', ['VALID', 'VALIDATED'], true)) {
                $payment->update(['status' => in_array($data['status'] ?? '', ['CANCELLED']) ? 'cancelled' : 'failed', 'raw_response' => $data]);
                $log->update(['validation_result' => $data['status'] ?? 'INVALID', 'processed' => true]);

                return $payment;
            }
            $validation = $this->sslcValidate($valId);
            $ok = $this->validationMatches($validation, $payment);
            $log->update(['validation_result' => $validation['status'] ?? 'NO_RESPONSE']);
            if (! $ok) {
                $payment->update(['status' => 'failed', 'val_id' => $valId, 'raw_response' => ['ipn' => $data, 'validation' => $validation]]);
                Log::alert('SSLCommerz amount/tran mismatch', ['tran_id' => $payment->tran_id]);
                ActivityLogService::log('payment.mismatch', $payment, [], ['validation' => $validation]);
                $log->update(['error' => 'amount/tran mismatch', 'processed' => true]);

                return $payment;
            }
            $payment->update(['status' => 'success', 'val_id' => $valId, 'raw_response' => ['ipn' => $data, 'validation' => $validation], 'paid_at' => now()]);
            $this->finalize($payment);
            $log->update(['processed' => true]);

            return $payment;
        });

        return $payment;
    }

    private function validationMatches(array $v, Payment $payment): bool
    {
        return in_array($v['status'] ?? '', ['VALID', 'VALIDATED'], true)
            && ($v['tran_id'] ?? null) === $payment->tran_id
            && ($v['currency_type'] ?? $v['currency'] ?? null) === 'BDT'
            && Money::cmp($v['currency_amount'] ?? $v['amount'] ?? 0, $payment->amount) === 0;
    }

    private function sslcValidate(string $valId): array
    {
        $cfg = Gateway::sslc();
        $res = Http::timeout(30)->get($this->sslcBase() . '/validator/api/validationserverAPI.php', [
            'val_id' => $valId,
            'store_id' => $cfg['store_id'],
            'store_passwd' => $cfg['store_password'],
            'format' => 'json',
        ]);

        return $res->json() ?? [];
    }

    private function sslcBase(): string
    {
        return Gateway::sslc()['sandbox'] ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
    }

    // ---------------- সরাসরি বিকাশ (Tokenized Checkout) ----------------

    private function bkashToken(): string
    {
        $c = Gateway::bkash();

        return Cache::remember('bkash.id_token.' . md5($c['app_key'] . $c['base_url']), now()->addMinutes(50), function () use ($c) {
            $res = Http::timeout(30)->acceptJson()->withHeaders(['username' => $c['username'], 'password' => $c['password']])
                ->post($c['base_url'] . '/tokenized/checkout/token/grant', ['app_key' => $c['app_key'], 'app_secret' => $c['app_secret']]);
            $token = $res->json('id_token');
            if (! $token) {
                Log::warning('bKash grant token failed', ['status' => $res->status(), 'msg' => $res->json('statusMessage') ?? $res->json('msg')]);
                throw new BusinessException(__('বিকাশ গেটওয়েতে সংযোগ করা যায়নি। অ্যাডমিন বিকাশ API সেটিং যাচাই করুন।'));
            }

            return $token;
        });
    }

    private function bkashHttp()
    {
        $c = Gateway::bkash();

        return Http::timeout(30)->acceptJson()->withHeaders(['Authorization' => $this->bkashToken(), 'X-APP-Key' => $c['app_key']]);
    }

    private function bkashCreate(Payment $payment, User $user): string
    {
        $res = $this->bkashHttp()->post(Gateway::bkash()['base_url'] . '/tokenized/checkout/create', [
            'mode' => '0011',
            'payerReference' => $user->phone,
            'callbackURL' => route('payment.bkash.callback'),
            'amount' => number_format((float) $payment->amount, 2, '.', ''),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $payment->tran_id,
        ]);
        $url = $res->json('bkashURL');
        if (! $url || ! $res->json('paymentID')) {
            $payment->update(['status' => 'failed', 'raw_response' => $res->json() ?? ['body' => mb_substr($res->body(), 0, 500)]]);
            throw new BusinessException(__('বিকাশ পেমেন্ট শুরু করা যায়নি।') . ' ' . ($res->json('statusMessage') ?? ''));
        }
        $payment->update(['val_id' => $res->json('paymentID'), 'raw_response' => ['create' => $res->json()]]);

        return $url;
    }

    /** বিকাশ পেজ থেকে ফেরা: status=success হলে execute করে নিশ্চিত হওয়া */
    public function bkashCallback(?string $paymentId, ?string $status): ?Payment
    {
        IpnLog::create(['gateway' => 'bkash', 'tran_id' => $paymentId, 'payload' => request()->query(), 'ip' => request()->ip()]);
        $payment = $paymentId ? Payment::where('gateway', 'bkash')->where('val_id', $paymentId)->first() : null;
        if (! $payment || $payment->status === 'success') {
            return $payment;
        }
        if ($status !== 'success') {
            $payment->update(['status' => $status === 'cancel' ? 'cancelled' : 'failed']);

            return $payment;
        }
        $res = $this->bkashHttp()->post(Gateway::bkash()['base_url'] . '/tokenized/checkout/execute', ['paymentID' => $paymentId]);
        $data = $res->json() ?? [];
        if (($data['transactionStatus'] ?? null) !== 'Completed') {
            // execute টাইমআউট হলে স্ট্যাটাস কোয়েরি করে দেখা
            $data = $this->bkashHttp()->post(Gateway::bkash()['base_url'] . '/tokenized/checkout/payment/status', ['paymentID' => $paymentId])->json() ?? $data;
        }

        return $this->bkashApply($payment, $data);
    }

    private function bkashApply(Payment $payment, array $data): Payment
    {
        return DB::transaction(function () use ($payment, $data) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if ($payment->status === 'success') {
                return $payment;
            }
            $ok = ($data['transactionStatus'] ?? null) === 'Completed' && Money::cmp($data['amount'] ?? 0, $payment->amount) === 0;
            if (! $ok) {
                $payment->update(['status' => 'failed', 'raw_response' => ['create' => $payment->raw_response['create'] ?? null, 'execute' => $data]]);

                return $payment;
            }
            $payment->update(['status' => 'success', 'receipt_no' => $data['trxID'] ?? null, 'paid_at' => now(),
                'raw_response' => ['create' => $payment->raw_response['create'] ?? null, 'execute' => $data]]);
            $this->finalize($payment);

            return $payment;
        });
    }

    /**
     * IPN মিস রিকনসিলিয়েশন (PDF v1.1 A10): ১৫ মিনিটের বেশি পুরনো initiated পেমেন্ট গেটওয়েকে জিজ্ঞেস করে দেখা।
     * ২৪ ঘণ্টা পরও না হলে expired।
     */
    public function reconcile(): array
    {
        $done = ['success' => 0, 'expired' => 0];
        Payment::where('status', 'initiated')->whereIn('gateway', ['sslcommerz', 'bkash', 'nagad', 'aamarpay', 'shurjopay', 'paystation', 'eps', 'card', 'stripe'])->where('created_at', '<', now()->subMinutes(15))
            ->orderBy('id')->limit(100)->get()->each(function (Payment $p) use (&$done) {
                try {
                    if ($p->gateway === 'sslcommerz' && Gateway::sslcReady()) {
                        $cfg = Gateway::sslc();
                        $res = Http::timeout(30)->get($this->sslcBase() . '/validator/api/merchantTransIDvalidationAPI.php', [
                            'tran_id' => $p->tran_id, 'store_id' => $cfg['store_id'], 'store_passwd' => $cfg['store_password'], 'format' => 'json',
                        ])->json() ?? [];
                        foreach ((array) ($res['element'] ?? []) as $el) {
                            if (in_array($el['status'] ?? '', ['VALID', 'VALIDATED'], true) && ! empty($el['val_id'])) {
                                $this->handleIpn(['tran_id' => $p->tran_id, 'val_id' => $el['val_id'], 'status' => 'VALID']);
                                break;
                            }
                        }
                    } elseif ($p->gateway === 'bkash' && $p->val_id && Gateway::bkashReady()) {
                        $data = $this->bkashHttp()->post(Gateway::bkash()['base_url'] . '/tokenized/checkout/payment/status', ['paymentID' => $p->val_id])->json() ?? [];
                        $this->bkashApply($p, $data);
                    } elseif ($p->gateway === 'nagad' && $p->gateway_ref && Gateway::nagadReady()) {
                        $this->applyResult($p, (new NagadGateway())->verify($p->gateway_ref));
                    } elseif ($p->gateway === 'aamarpay' && Gateway::aamarpayReady()) {
                        $this->applyResult($p, (new AamarpayGateway())->verify($p->tran_id));
                    } elseif ($p->gateway === 'shurjopay' && $p->gateway_ref && Gateway::shurjopayReady()) {
                        $this->applyResult($p, (new ShurjopayGateway())->verify($p->gateway_ref));
                    } elseif ($p->gateway === 'paystation' && Gateway::paystationReady()) {
                        $this->applyResult($p, (new PaystationGateway())->verify($p->tran_id));
                    } elseif ($p->gateway === 'eps' && Gateway::epsReady()) {
                        $this->applyResult($p, (new EpsGateway())->verify($p->tran_id));
                    } elseif ($p->gateway === 'stripe' && $p->gateway_ref && Gateway::stripeReady()) {
                        $this->applyResult($p, (new StripeGateway())->verify($p));
                    } elseif ($p->gateway === 'card' && $p->cardGateway && $p->val_id) {
                        $this->applyResult($p, (new MpgsGateway($p->cardGateway))->verify($p->tran_id));
                    }
                } catch (\Throwable $e) {
                    report($e);
                }
                $p->refresh();
                if ($p->status === 'success') {
                    $done['success']++;
                } elseif ($p->status === 'initiated' && $p->created_at->lt(now()->subDay())) {
                    $p->update(['status' => 'expired']);
                    $done['expired']++;
                }
            });

        return $done;
    }

    // ---------------- ম্যানুয়াল (বিকাশ/নগদ/রকেট/ব্যাংক) প্রুফ ----------------

    public function submitManual(User $user, string $purpose, PaymentMethod $method, $amount, string $trxId, ?string $sender, ?string $proofPath, ?Order $order = null, ?InstallmentPlan $plan = null): PaymentRequest
    {
        if (! Setting::enabled('manual_payment_enabled') || ! $method->is_active) {
            throw new BusinessException(__('এই পেমেন্ট মেথড বর্তমানে বন্ধ আছে।'));
        }
        if ($method->require_proof && ! $proofPath) {
            throw new BusinessException(__('এই মেথডে পেমেন্টের স্ক্রিনশট/PDF দিতে হবে।'));
        }
        $trxId = strtoupper(trim($trxId));
        if (PaymentRequest::where('payment_method_id', $method->id)->where('trx_id', $trxId)->exists()) {
            throw new BusinessException(__('এই ট্রানজ্যাকশন আইডি আগেই জমা দেওয়া হয়েছে।'));
        }
        if (Money::toPaisa($amount) <= 0) {
            throw new BusinessException(__('টাকার পরিমাণ ০ এর বেশি হতে হবে।'));
        }

        $req = PaymentRequest::create([
            'user_id' => $user->id, 'purpose' => $purpose, 'order_id' => $order?->id, 'plan_id' => $plan?->id,
            'payment_method_id' => $method->id, 'amount' => Money::fromPaisa(Money::toPaisa($amount)),
            'trx_id' => $trxId, 'sender_number' => $sender, 'proof_path' => $proofPath, 'status' => 'pending',
        ]);
        ActivityLogService::log('payment.proof_submitted', $req, [], ['amount' => $req->amount, 'method' => $method->name, 'trx_id' => $trxId]);

        return $req;
    }

    public function approveRequest(PaymentRequest $req, ?string $amount = null): Payment
    {
        return DB::transaction(function () use ($req, $amount) {
            $req = PaymentRequest::whereKey($req->id)->lockForUpdate()->firstOrFail();
            if ($req->status !== 'pending') {
                throw new BusinessException(__('এই পেমেন্ট আগেই যাচাই করা হয়েছে।'));
            }
            if ($req->order && $req->order->status === 'cancelled') {
                throw new BusinessException(__('অর্ডারটি বাতিল হয়ে গেছে; টাকা ওয়ালেটে দিতে চাইলে ওয়ালেট অ্যাডজাস্ট করুন।'));
            }
            $amount = $amount !== null && $amount !== '' ? Money::fromPaisa(Money::toPaisa($amount)) : $req->amount;
            $payment = Payment::create([
                'user_id' => $req->user_id, 'purpose' => $req->purpose, 'plan_id' => $req->plan_id, 'order_id' => $req->order_id,
                'shop_id' => $req->order?->shop_id ?? $req->user->profile?->shop_id,
                'amount' => $amount, 'currency' => 'BDT', 'gateway' => 'manual',
                'tran_id' => 'MP' . strtoupper(substr(str_replace('-', '', (string) Str::uuid()), 0, 14)),
                'status' => 'success', 'receipt_no' => $this->sequence->next('receipt'),
                'note' => $req->method->name . ' · TrxID ' . $req->trx_id, 'collected_by' => auth()->id(), 'paid_at' => now(),
                'payment_method_id' => $req->payment_method_id,
            ]);
            $req->update(['status' => 'approved', 'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'payment_id' => $payment->id, 'amount' => $amount]);
            $this->finalize($payment);
            ActivityLogService::log('payment.proof_approved', $req, [], ['amount' => $amount]);

            return $payment;
        });
    }

    public function rejectRequest(PaymentRequest $req, string $reason): void
    {
        if ($req->status !== 'pending') {
            throw new BusinessException(__('এই পেমেন্ট আগেই যাচাই করা হয়েছে।'));
        }
        $req->update(['status' => 'rejected', 'reject_reason' => $reason, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
        ActivityLogService::log('payment.proof_rejected', $req, [], ['reason' => $reason]);
        $this->sms->send($req->user->phone, SmsText::get('payment_rejected', ['amount' => $req->amount]), 'payment_rejected', $req->user_id);
    }

    // ---------------- ক্যাশ / ওয়ালেট থেকে কিস্তি ----------------

    /** শপ ম্যানেজার/অ্যাডমিন হাতে ক্যাশ নিলে কিস্তিতে এন্ট্রি; রিসিপ্ট নম্বর অটো (A9)। এডিট/ডিলিট নেই, শুধু reversal। */
    public function recordManual(InstallmentPlan $plan, $amount, ?string $receiptNo, ?string $note): Payment
    {
        $payment = DB::transaction(function () use ($plan, $amount, $note) {
            $payment = Payment::create([
                'user_id' => $plan->user_id,
                'purpose' => 'installment',
                'plan_id' => $plan->id,
                'shop_id' => $plan->order?->shop_id,
                'amount' => Money::fromPaisa(Money::toPaisa($amount)),
                'currency' => 'BDT',
                'gateway' => 'manual',
                'tran_id' => 'CASH' . strtoupper(substr(str_replace('-', '', (string) Str::uuid()), 0, 14)),
                'status' => 'success',
                'receipt_no' => $this->sequence->next('receipt'),
                'note' => $note,
                'collected_by' => auth()->id(),
                'paid_at' => now(),
            ]);
            $this->installments->applyPayment($plan, $payment->amount, $payment);
            ActivityLogService::log('payment.manual', $payment, [], ['amount' => $payment->amount, 'plan_id' => $plan->id]);

            return $payment;
        });
        // দোকানদারকে প্রতিটি ক্যাশ এন্ট্রির SMS (ম্যানেজারের ভুল/অসাধু এন্ট্রি ধরতে)
        $this->sms->send($plan->user->phone, SmsText::get('manual_cash', ['amount' => $payment->amount, 'receipt' => $payment->receipt_no]), 'manual_cash', $plan->user_id);

        return $payment;
    }

    /** ওয়ালেট থেকে কিস্তি (PDF v1.1 6.4) */
    public function payFromWallet(InstallmentPlan $plan, $amount): Payment
    {
        return DB::transaction(function () use ($plan, $amount) {
            $user = $plan->user;
            $amount = Money::fromPaisa(Money::toPaisa($amount));
            $payment = Payment::create([
                'user_id' => $user->id, 'purpose' => 'installment', 'plan_id' => $plan->id, 'shop_id' => $plan->order?->shop_id,
                'amount' => $amount, 'currency' => 'BDT', 'gateway' => 'wallet',
                'tran_id' => 'WL' . strtoupper(substr(str_replace('-', '', (string) Str::uuid()), 0, 14)),
                'status' => 'success', 'receipt_no' => $this->sequence->next('receipt'), 'paid_at' => now(),
            ]);
            $this->wallet->debit($user, $amount, 'installment', $payment, 'কিস্তি পরিশোধ');
            $plan = $this->installments->applyPayment($plan, $amount, $payment);
            $this->sms->send($user->phone, SmsText::get('payment_success', ['amount' => $amount, 'remaining' => $plan->remaining()]), 'payment_success', $user->id);

            return $payment;
        });
    }

    public function requestReversal(Payment $payment, string $reason): void
    {
        if ($payment->gateway !== 'manual' || $payment->status !== 'success' || $payment->purpose !== 'installment') {
            throw new BusinessException(__('শুধু শপের ক্যাশ এন্ট্রি রিভার্স করা যায়।'));
        }
        if ($payment->reversal_status === 'requested') {
            throw new BusinessException(__('রিভার্সাল অনুরোধ আগেই পাঠানো হয়েছে।'));
        }
        $payment->update(['reversal_status' => 'requested', 'reverse_reason' => $reason, 'reversal_requested_by' => auth()->id()]);
        ActivityLogService::log('payment.reversal_requested', $payment, [], ['reason' => $reason]);
    }

    /** সুপার অ্যাডমিন অনুমোদন: উল্টো এন্ট্রি, কিস্তির হিসাব ও ক্রেডিট উল্টে যায় */
    public function approveReversal(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'success' || $payment->reversal_status !== 'requested') {
                throw new BusinessException(__('এই এন্ট্রির রিভার্সাল অনুরোধ নেই।'));
            }
            $plan = $payment->plan;
            $this->installments->reverseAllocation($plan, $payment->amount, $payment);
            Payment::create([
                'user_id' => $payment->user_id, 'purpose' => 'installment', 'plan_id' => $payment->plan_id, 'shop_id' => $payment->shop_id,
                'amount' => Money::fromPaisa(-Money::toPaisa($payment->amount)), 'currency' => 'BDT', 'gateway' => 'manual',
                'tran_id' => 'REV' . strtoupper(substr(str_replace('-', '', (string) Str::uuid()), 0, 14)),
                'status' => 'reversed', 'receipt_no' => $this->sequence->next('receipt'), 'reversed_of_id' => $payment->id,
                'reverse_reason' => $payment->reverse_reason, 'collected_by' => auth()->id(), 'paid_at' => now(),
            ]);
            $payment->update(['status' => 'reversed', 'reversal_status' => 'approved']);
            ActivityLogService::log('payment.reversed', $payment, [], ['amount' => $payment->amount]);
        });
        $payment->refresh();
        $this->sms->send($payment->user->phone, SmsText::get('reversal', ['receipt' => $payment->receipt_no, 'amount' => $payment->amount]), 'reversal', $payment->user_id);
    }

    public function rejectReversal(Payment $payment): void
    {
        $payment->update(['reversal_status' => 'rejected']);
        ActivityLogService::log('payment.reversal_rejected', $payment, [], []);
    }

    // ---------------- সফল পেমেন্টের পর (সব গেটওয়ে/মেথড একই পথে) ----------------

    public function finalize(Payment $payment): void
    {
        $user = $payment->user;
        // গেটওয়ে চার্জ বাদে আসল টাকা (চার্জ দোকানদার দিলে amount এ যোগ করা ছিল)
        $base = Money::sub($payment->amount, $payment->gateway_fee ?? 0);
        if ($payment->purpose === 'wallet_topup') {
            $this->wallet->credit($user, $base, 'topup', $payment, 'ওয়ালেট টপআপ');
            $this->sms->send($user->phone, SmsText::get('topup_success', ['amount' => $base, 'remaining' => $user->fresh()->wallet_balance]), 'payment_success', $user->id);
        } elseif ($payment->purpose === 'installment' && $payment->plan) {
            $plan = $this->installments->applyPayment($payment->plan, $base, $payment);
            $this->sms->send($user->phone, SmsText::get('payment_success', ['amount' => $base, 'remaining' => $plan->remaining()]), 'payment_success', $user->id);
        } elseif ($payment->purpose === 'order' && $payment->order) {
            $order = $payment->order;
            if ($order->status === 'cancelled') {
                // মেয়াদ শেষে বাতিলের পরে দেরিতে টাকা এলে: ওয়ালেটে জমা, অর্ডার আর চালু হয় না (A1)
                $this->wallet->credit($user, $base, 'refund', $payment, 'বাতিল অর্ডার #' . $order->order_no . ' এর দেরিতে আসা পেমেন্ট');
            } elseif (Money::cmp($base, $order->total) < 0) {
                // অর্ডারের চেয়ে কম টাকা এলে অর্ডার চালু হয় না, টাকা ওয়ালেটে জমা হয় (দোকানদার বাকিটা ওয়ালেট দিয়ে দিতে পারবে না — অর্ডার পেজে আবার পেমেন্ট দেবে)
                $this->wallet->credit($user, $base, 'refund', $payment, 'অর্ডার #' . $order->order_no . ' এর আংশিক পেমেন্ট');
            } else {
                $this->orders()->markPaid($order, $payment->gateway === 'manual' ? 'ম্যানুয়াল পেমেন্ট যাচাই হয়েছে' : 'অনলাইন পেমেন্ট সফল');
            }
        }
    }
}
