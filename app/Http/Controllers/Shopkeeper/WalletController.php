<?php

namespace App\Http\Controllers\Shopkeeper;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use App\Exceptions\BusinessException;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PaymentRequest;
use App\Models\Setting;
use App\Support\ManualProof;
use App\Support\Money;
use Illuminate\Http\Request;

/**
 * ওয়ালেট (PDF 6.4): ব্যালেন্স, স্টেটমেন্ট (তারিখ ফিল্টারসহ), SSLCommerz দিয়ে টপআপ।
 * টপআপের টাকা যোগ হয় শুধু IPN যাচাইয়ের পর (PaymentService::handleIpn)।
 */
class WalletController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $user = $request->user();

        $transactions = $user->walletTransactions()
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('reason'), fn ($q) => $q->where('reason', $request->reason))
            ->latest('id')->paginate(20)->withQueryString();

        return view('shopkeeper.wallet', [
            'user' => $user,
            'transactions' => $transactions,
            'gateways' => PaymentService::onlineGateways(),
            'manualMethods' => Setting::enabled('manual_payment_enabled') ? PaymentMethod::active()->get() : collect(),
            'requests' => $user->paymentRequests()->with('method')->where('purpose', 'wallet_topup')->latest()->limit(5)->get(),
            'min' => Setting::get('topup_min'),
            'max' => Setting::get('topup_max'),
            'earned' => [
                'profit' => (float) $user->walletTransactions()->where('reason', 'profit')->sum('amount'),
                'cashback' => (float) $user->walletTransactions()->where('reason', 'cashback')->sum('amount'),
                'cashback_pending' => (float) \App\Models\CashbackAward::where('user_id', $user->id)->where('status', 'pending')->sum('amount'),
            ],
        ]);
    }

    public function topup(Request $request, PaymentService $payments)
    {
        $min = (float) Setting::get('topup_min', 100);
        $max = (float) Setting::get('topup_max', 50000);
        $rules = ['amount' => ['required', 'numeric', 'min:' . $min, 'max:' . $max], 'method' => ['required', 'in:online,manual'], 'online_gateway' => ['nullable', 'string', 'max:30']];
        if ($request->input('method') === 'manual') {
            $rules += ManualProof::rules();
        }
        $data = $request->validate($rules, ManualProof::messages());
        $user = $request->user();

        // দিনে সর্বোচ্চ টপআপ (PDF v1.1)
        $today = Payment::where('user_id', $user->id)->where('purpose', 'wallet_topup')->where('status', 'success')->whereDate('created_at', today())->sum('amount')
            + PaymentRequest::where('user_id', $user->id)->where('purpose', 'wallet_topup')->where('status', 'pending')->sum('amount');
        if ($today + (float) $data['amount'] > (float) Setting::get('topup_daily_max', 100000)) {
            throw new BusinessException(__('আজকের টপআপ সীমা (:amount টাকা) পার হয়ে যাচ্ছে।', ['amount' => Money::format(Setting::get('topup_daily_max'))]));
        }

        if ($data['method'] === 'manual') {
            [$method, $trx, $sender, $path] = ManualProof::fromRequest($request);
            try {
                $payments->submitManual($user, 'wallet_topup', $method, $data['amount'], $trx, $sender, $path);
            } catch (\Throwable $e) {
                \App\Support\PrivateImage::delete($path);
                throw $e;
            }

            return back()->with('success', __('টপআপের তথ্য জমা হয়েছে। যাচাই হলে টাকা ওয়ালেটে যোগ হবে।'));
        }
        if (! PaymentService::onlineGateways()) {
            throw new BusinessException(__('অনলাইন পেমেন্ট এখন চালু নেই। অন্য মেথড বাছাই করুন।'));
        }

        return redirect()->away($payments->initiate($user, 'wallet_topup', $data['amount'], null, null, $data['online_gateway'] ?? null));
    }
}
