<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\WalletAdjustRequest;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\ActivityLogService;
use App\Services\WalletService;
use Illuminate\Http\Request;

/**
 * পেমেন্ট ও ওয়ালেট লেনদেন তালিকা, এবং অ্যাডমিনের ম্যানুয়াল ওয়ালেট অ্যাডজাস্টমেন্ট।
 */
class PaymentController extends AdminController
{
    public function index(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $payments = Payment::with('user', 'plan.order', 'collector')
            ->when($shopId, fn ($q) => $q->whereHas('user.profile', fn ($p) => $p->where('shop_id', $shopId)))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->gateway, fn ($q, $g) => $q->where('gateway', $g))
            ->when($request->purpose, fn ($q, $p) => $q->where('purpose', $p))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('tran_id', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('phone', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%"))))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.payments.index', compact('payments'));
    }

    public function walletTransactions(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $transactions = WalletTransaction::with('user', 'creator')
            ->when($shopId, fn ($q) => $q->whereHas('user.profile', fn ($p) => $p->where('shop_id', $shopId)))
            ->when($request->reason, fn ($q, $r) => $q->where('reason', $r))
            ->when($request->user_id, fn ($q, $u) => $q->where('user_id', $u))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id')->paginate(40)->withQueryString();

        return view('admin.payments.wallet', compact('transactions'));
    }

    /** শুধু super_admin: ওয়ালেটে ম্যানুয়াল জমা/কর্তন, কারণসহ, অডিট লগে যায় */
    public function walletAdjust(WalletAdjustRequest $request, User $user, WalletService $wallet)
    {
        abort_unless($user->isShopkeeper(), 404);
        $data = $request->validated();
        $before = $user->wallet_balance;
        $tx = $data['type'] === 'credit'
            ? $wallet->credit($user, $data['amount'], 'admin_adjust', null, $data['note'])
            : $wallet->debit($user, $data['amount'], 'admin_adjust', null, $data['note']);
        ActivityLogService::log('wallet.admin_adjust', $tx, ['balance' => $before], ['balance' => $tx->balance_after, 'type' => $data['type'], 'amount' => $data['amount'], 'note' => $data['note']]);

        return back()->with('success', __('ওয়ালেট অ্যাডজাস্ট হয়েছে।'));
    }

    /** গেটওয়ে-ভিত্তিক রিপোর্ট: প্রতিটি গেটওয়ে/ম্যানুয়াল অ্যাকাউন্টে কত লেনদেন সফল/ব্যর্থ, কত টাকা ও চার্জ */
    public function gatewayReport(Request $request)
    {
        $from = $request->date('from') ?? now()->subDays(29)->startOfDay();
        $to = ($request->date('to') ?? now())->copy()->endOfDay();
        $range = fn ($q) => $q->whereBetween('created_at', [$from, $to]);

        $rows = Payment::query()->tap($range)
            ->selectRaw('gateway, card_gateway_id, status, COUNT(*) as cnt, COALESCE(SUM(amount),0) as total, COALESCE(SUM(gateway_fee),0) as fees')
            ->groupBy('gateway', 'card_gateway_id', 'status')->get();

        $report = [];
        foreach ($rows as $r) {
            $key = $r->gateway . ($r->card_gateway_id ? ':' . $r->card_gateway_id : '');
            $report[$key] ??= [
                'label' => \App\Support\GatewayCatalog::label($r->gateway, $r->card_gateway_id),
                'gateway' => $r->gateway,
                'count' => 0, 'success' => 0, 'failed' => 0, 'pending' => 0,
                'success_amount' => 0.0, 'fees' => 0.0,
            ];
            $row = &$report[$key];
            $row['count'] += $r->cnt;
            if ($r->status === 'success') {
                $row['success'] += $r->cnt;
                $row['success_amount'] += (float) $r->total;
                $row['fees'] += (float) $r->fees;
            } elseif ($r->status === 'initiated') {
                $row['pending'] += $r->cnt;
            } else {
                $row['failed'] += $r->cnt;
            }
            unset($row);
        }
        uasort($report, fn ($a, $b) => $b['success_amount'] <=> $a['success_amount']);

        // ম্যানুয়াল অ্যাকাউন্ট (বিকাশ/নগদ/রকেট/উপায়/ব্যাংক) এ TrxID দিয়ে জমা
        $manual = \App\Models\PaymentRequest::query()->whereBetween('payment_requests.created_at', [$from, $to])
            ->join('payment_methods', 'payment_methods.id', '=', 'payment_requests.payment_method_id')
            ->selectRaw('payment_methods.provider, payment_methods.name, payment_requests.status, COUNT(*) as cnt, COALESCE(SUM(payment_requests.amount),0) as total')
            ->groupBy('payment_methods.provider', 'payment_methods.name', 'payment_requests.status')->get()
            ->groupBy(fn ($r) => $r->provider . '|' . $r->name)
            ->map(fn ($g) => [
                'provider' => $g->first()->provider,
                'name' => $g->first()->name,
                'count' => $g->sum('cnt'),
                'approved' => (int) $g->where('status', 'approved')->sum('cnt'),
                'pending' => (int) $g->where('status', 'pending')->sum('cnt'),
                'rejected' => (int) $g->where('status', 'rejected')->sum('cnt'),
                'approved_amount' => (float) $g->where('status', 'approved')->sum('total'),
            ])->values();

        $totals = [
            'count' => array_sum(array_column($report, 'count')),
            'success' => array_sum(array_column($report, 'success')),
            'failed' => array_sum(array_column($report, 'failed')),
            'amount' => array_sum(array_column($report, 'success_amount')),
            'fees' => array_sum(array_column($report, 'fees')),
        ];

        return view('admin.payments.gateway-report', compact('report', 'manual', 'totals', 'from', 'to'));
    }

    /** ভুল ক্যাশ এন্ট্রির রিভার্সাল অনুরোধ (সুপার অ্যাডমিন অ্যাপ্রুভ/বাতিল করেন) */
    public function reversals()
    {
        $payments = \App\Models\Payment::with('user.profile', 'plan.order', 'collector', 'reversalRequester', 'shop')
            ->whereNotNull('reversal_status')->orderByRaw("reversal_status = 'requested' desc")->latest('updated_at')->paginate(30);

        return view('admin.payments.reversals', compact('payments'));
    }
}
