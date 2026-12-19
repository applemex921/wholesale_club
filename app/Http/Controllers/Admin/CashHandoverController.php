<?php

namespace App\Http\Controllers\Admin;

use App\Models\CashHandover;
use App\Models\Payment;
use App\Models\Shop;
use App\Services\ActivityLogService;
use App\Support\Money;
use Illuminate\Http\Request;

/**
 * দিনশেষে ক্যাশ জমা (PDF v1.1): শপ ম্যানেজার সেদিনের হাতে নেওয়া ক্যাশ অফিসে জমা দেন।
 * সিস্টেম নিজে হিসাব করে কত জমা হওয়ার কথা (expected); কম/বেশি হলে difference দেখায়।
 * সুপার অ্যাডমিন "বুঝে পেয়েছি" দিলে status = received।
 */
class CashHandoverController extends AdminController
{
    public function index(Request $request)
    {
        $shopId = $this->currentShopFilter();
        $date = $request->date('date') ?? today();

        return view('admin.cash-handovers.index', [
            'rows' => CashHandover::with('shop', 'submitter', 'receiver')->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
                ->latest('handover_date')->paginate(30)->withQueryString(),
            'shops' => Shop::orderBy('name')->get(['id', 'name']),
            'myShopId' => auth()->user()->isShopManager() ? auth()->user()->managedShopId() : null,
            'today' => $date,
            'expected' => auth()->user()->isShopManager() ? $this->expected(auth()->user()->managedShopId(), $date->toDateString()) : null,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'handover_date' => ['required', 'date', 'before_or_equal:today'],
            'submitted_amount' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
            'shop_id' => [$user->isAdmin() ? 'required' : 'nullable', 'exists:shops,id'],
        ]);
        $shopId = $user->isShopManager() ? $user->managedShopId() : (int) $data['shop_id'];
        abort_unless($shopId, 403);
        $expected = $this->expected($shopId, $data['handover_date']);
        $submitted = Money::fromPaisa(Money::toPaisa($data['submitted_amount']));
        $row = CashHandover::where('shop_id', $shopId)->whereDate('handover_date', $data['handover_date'])->first();
        if ($row?->status === 'received') {
            return back()->with('error', __('এই দিনের ক্যাশ আগেই বুঝে নেওয়া হয়েছে।'));
        }
        $row = CashHandover::updateOrCreate(['id' => $row?->id], [
            'shop_id' => $shopId, 'handover_date' => $data['handover_date'], 'expected_amount' => $expected,
            'submitted_amount' => $submitted, 'difference' => Money::sub($submitted, $expected),
            'submitted_by' => $user->id, 'note' => $data['note'] ?? null, 'status' => 'submitted',
        ]);
        ActivityLogService::log('cash.handover_submitted', $row, [], ['expected' => $expected, 'submitted' => $submitted]);

        return back()->with('success', __('ক্যাশ জমার হিসাব পাঠানো হয়েছে।'));
    }

    public function receive(CashHandover $cashHandover)
    {
        $cashHandover->update(['status' => 'received', 'received_by' => auth()->id()]);
        ActivityLogService::log('cash.handover_received', $cashHandover);

        return back()->with('success', __('ক্যাশ বুঝে নেওয়া হয়েছে।'));
    }

    /** ওই দিনে ওই শপে হাতে নেওয়া ক্যাশ (রিভার্স হওয়াগুলো বাদ) */
    private function expected(int $shopId, string $date): string
    {
        $sum = Payment::where('shop_id', $shopId)->where('gateway', 'manual')->whereNull('payment_method_id')
            ->where('status', 'success')->whereDate('paid_at', $date)->where('tran_id', 'like', 'CASH%')->sum('amount');

        return Money::fromPaisa(Money::toPaisa($sum));
    }
}
