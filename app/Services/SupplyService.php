<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\SupplierAccount;
use App\Models\SupplierPayout;
use App\Models\SupplyOrder;
use App\Models\User;
use App\Support\Money;
use App\Support\SmsText;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * সাপ্লায়ার ফ্লো (v5.0):
 *   ১. অ্যাডমিন প্রোডাক্টে সাপ্লায়ার + সাপ্লায়ারের দাম (supplier_price) সেট করে।
 *   ২. কাস্টমার অর্ডার করলে (পেমেন্ট ঠিক থাকলে) createFor() → প্রতিটি সাপ্লায়ারের জন্য আলাদা সাপ্লাই অর্ডার (SMS যায়)।
 *   ৩. সাপ্লায়ার প্যানেলে গ্রহণ → মাল প্রস্তুত; ডেলিভারি ম্যান মাল নিলে (shipped) handed_over।
 *   ৪. ডেলিভারি সম্পন্ন হলে onDelivered() → delivered; টাকা সাপ্লায়ারের "হিসাবে আসছে" (unsettled)।
 *   ৫. প্রতিদিন রাতে settle() (supplier:settle) → unsettled টাকা একটা "ট্রান্সফার পেন্ডিং" পেআউট হয়।
 *      সাপ্লায়ার চাইলে আগেই requestWithdraw() করতে পারে।
 *   ৬. অ্যাডমিন ম্যানুয়ালি ব্যাংক/বিকাশ/নগদে টাকা পাঠিয়ে markPaid() (TrxID) → কমপ্লিট। reject() করলে
 *      সাপ্লাই অর্ডারগুলো আবার unsettled হয়ে পরের দিনের হিসাবে আসে।
 *   অর্ডার বাতিল হলে cancelFor() → ডেলিভারি না হওয়া সাপ্লাই অর্ডার বাতিল।
 */
class SupplyService
{
    public function __construct(private SequenceService $seq, private SmsService $sms)
    {
    }

    /** একই অর্ডারে দুবার ডাকলেও ডাবল হয় না (order_id + supplier_id ইউনিক) */
    public function createFor(Order $order): int
    {
        if (in_array($order->status, ['awaiting_payment', 'cancelled'], true)) {
            return 0;
        }
        $order->loadMissing('items.product.supplier');
        $groups = $order->items->filter(fn ($i) => $i->product?->supplier_id && $i->product->supplier?->isActive())
            ->groupBy(fn ($i) => $i->product->supplier_id);
        $n = 0;
        foreach ($groups as $supplierId => $items) {
            if (SupplyOrder::where('order_id', $order->id)->where('supplier_id', $supplierId)->exists()) {
                continue;
            }
            $supply = DB::transaction(function () use ($order, $supplierId, $items) {
                $total = 0;
                $rows = [];
                foreach ($items as $it) {
                    $unit = $it->product->supplierUnitPrice();
                    $line = Money::toPaisa($unit) * (int) $it->qty;
                    $total += $line;
                    $rows[] = ['product_id' => $it->product_id, 'product_name' => $it->product_name_snapshot, 'qty' => $it->qty, 'unit_price' => $unit, 'line_total' => Money::fromPaisa($line)];
                }
                $supply = SupplyOrder::create([
                    'supply_no' => $this->seq->next('supply'),
                    'order_id' => $order->id,
                    'supplier_id' => $supplierId,
                    'status' => 'new',
                    'amount' => Money::fromPaisa($total),
                ]);
                $supply->items()->createMany($rows);

                return $supply;
            });
            $n++;
            $supplier = $supply->supplier()->with('user')->first();
            if ($supplier?->user?->phone) {
                $this->sms->send($supplier->user->phone, SmsText::get('supply_order', ['order' => $supply->supply_no, 'amount' => $supply->amount]), 'supply_order', $supplier->user_id);
            }
        }
        // অর্ডার ইতিমধ্যে পাঠানো/ডেলিভারি হয়ে থাকলে স্ট্যাটাস মিলিয়ে নেওয়া
        if ($n && $order->status === 'shipped') {
            $this->onShipped($order);
        }
        if ($n && $order->status === 'delivered') {
            $this->onDelivered($order);
        }

        return $n;
    }

    public function accept(SupplyOrder $s): void
    {
        $this->assertStatus($s, ['new']);
        $s->update(['status' => 'accepted', 'accepted_at' => now()]);
    }

    public function ready(SupplyOrder $s): void
    {
        $this->assertStatus($s, ['new', 'accepted']);
        $s->update(['status' => 'ready', 'ready_at' => now(), 'accepted_at' => $s->accepted_at ?? now()]);
    }

    /** ডেলিভারি ম্যান মাল বুঝে নিয়েছে (অর্ডার shipped) */
    public function onShipped(Order $order): void
    {
        SupplyOrder::where('order_id', $order->id)->whereIn('status', ['new', 'accepted', 'ready'])
            ->update(['status' => 'handed_over', 'handed_at' => now()]);
    }

    /** ডেলিভারি সম্পন্ন → সাপ্লায়ারের টাকা "আসছে" (পরের দৈনিক হিসাবে পেন্ডিং ট্রান্সফার) */
    public function onDelivered(Order $order): void
    {
        SupplyOrder::where('order_id', $order->id)->whereNotIn('status', ['delivered', 'cancelled'])
            ->update(['status' => 'delivered', 'delivered_at' => now(), 'handed_at' => DB::raw('COALESCE(handed_at, CURRENT_TIMESTAMP)')]);
    }

    public function cancelFor(Order $order): void
    {
        SupplyOrder::where('order_id', $order->id)->where('status', '!=', 'delivered')->update(['status' => 'cancelled']);
    }

    /**
     * দৈনিক হিসাব: প্রতিটি সাপ্লায়ারের ডেলিভারি হওয়া কিন্তু হিসাবে না আসা টাকা → একটা পেন্ডিং পেআউট।
     * একই দিনের জন্য দুবার চললেও একটা সাপ্লায়ারের একটাই দৈনিক পেআউট।
     *
     * @return int কতগুলো পেআউট তৈরি হলো
     */
    public function settle(?Carbon $asOf = null): int
    {
        $asOf ??= now();
        $date = $asOf->toDateString();
        $n = 0;
        $supplierIds = SupplyOrder::where('status', 'delivered')->whereNull('payout_id')->where('delivered_at', '<=', $asOf)
            ->distinct()->pluck('supplier_id');
        foreach ($supplierIds as $sid) {
            if (SupplierPayout::where('supplier_id', $sid)->where('source', 'daily')->whereDate('period_date', $date)->exists()) {
                continue;
            }
            $payout = $this->sweep(Supplier::find($sid), 'daily', $asOf, null, $date);
            if ($payout) {
                $n++;
            }
        }

        return $n;
    }

    /** সাপ্লায়ার নিজে উইথড্র চাইলে: এখন পর্যন্ত ডেলিভারি হওয়া পুরো টাকা একটা পেআউটে */
    public function requestWithdraw(Supplier $supplier, ?int $accountId = null): SupplierPayout
    {
        $unsettled = $supplier->unsettled();
        $min = (string) Setting::get('supplier_min_withdraw', 0);
        if (Money::toPaisa($unsettled) <= 0) {
            throw new BusinessException(__('উইথড্র করার মতো টাকা নেই।'));
        }
        if (Money::cmp($unsettled, $min) < 0) {
            throw new BusinessException(__('কমপক্ষে :amount হলে উইথড্র করা যাবে।', ['amount' => Money::format($min)]));
        }
        if (! $supplier->accounts()->exists()) {
            throw new BusinessException(__('আগে একটা ব্যাংক / বিকাশ / নগদ অ্যাকাউন্ট যোগ করুন।'));
        }

        return $this->sweep($supplier, 'request', now(), $accountId, today()->toDateString())
            ?? throw new BusinessException(__('উইথড্র করার মতো টাকা নেই।'));
    }

    private function sweep(?Supplier $supplier, string $source, Carbon $asOf, ?int $accountId, string $date): ?SupplierPayout
    {
        if (! $supplier) {
            return null;
        }

        return DB::transaction(function () use ($supplier, $source, $asOf, $accountId, $date) {
            $rows = SupplyOrder::where('supplier_id', $supplier->id)->where('status', 'delivered')->whereNull('payout_id')
                ->where('delivered_at', '<=', $asOf)->lockForUpdate()->get();
            $total = $rows->sum(fn ($r) => Money::toPaisa($r->amount));
            if ($total <= 0) {
                return null;
            }
            $account = $accountId ? $supplier->accounts()->whereKey($accountId)->first() : null;
            $account ??= $supplier->accounts()->first();
            $payout = SupplierPayout::create([
                'payout_no' => $this->seq->next('payout'),
                'supplier_id' => $supplier->id,
                'amount' => Money::fromPaisa($total),
                'source' => $source,
                'period_date' => $date,
                'status' => 'pending',
                'supplier_account_id' => $account?->id,
                'account_snapshot' => $account?->snapshot(),
            ]);
            SupplyOrder::whereIn('id', $rows->pluck('id'))->update(['payout_id' => $payout->id]);

            return $payout;
        });
    }

    /** পেন্ডিং পেআউটের অ্যাকাউন্ট বদল (সাপ্লায়ার) */
    public function changeAccount(SupplierPayout $payout, SupplierAccount $account): void
    {
        if ($payout->status !== 'pending' || $account->supplier_id !== $payout->supplier_id) {
            throw new BusinessException(__('এই পেমেন্টের অ্যাকাউন্ট বদলানো যাবে না।'));
        }
        $payout->update(['supplier_account_id' => $account->id, 'account_snapshot' => $account->snapshot()]);
    }

    public function markPaid(SupplierPayout $payout, string $trxId, ?string $note, User $by): void
    {
        DB::transaction(function () use ($payout, $trxId, $note, $by) {
            $p = SupplierPayout::whereKey($payout->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'pending') {
                throw new BusinessException(__('এই পেমেন্ট আগেই প্রসেস হয়েছে।'));
            }
            $p->update(['status' => 'paid', 'trx_id' => $trxId, 'admin_note' => $note, 'processed_by' => $by->id, 'processed_at' => now()]);
            ActivityLogService::log('supplier.payout_paid', $p, [], ['amount' => $p->amount, 'trx' => $trxId]);
        });
        $payout->refresh()->load('supplier.user');
        if ($phone = $payout->supplier?->user?->phone) {
            $this->sms->send($phone, SmsText::get('supplier_paid', ['amount' => $payout->amount, 'trx' => $trxId]), 'supplier_paid', $payout->supplier->user_id);
        }
    }

    public function reject(SupplierPayout $payout, string $note, User $by): void
    {
        DB::transaction(function () use ($payout, $note, $by) {
            $p = SupplierPayout::whereKey($payout->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'pending') {
                throw new BusinessException(__('এই পেমেন্ট আগেই প্রসেস হয়েছে।'));
            }
            $p->update(['status' => 'rejected', 'admin_note' => $note, 'processed_by' => $by->id, 'processed_at' => now()]);
            // টাকা আবার সাপ্লায়ারের হিসাবে (পরের দৈনিক হিসাবে আসবে)
            SupplyOrder::where('payout_id', $p->id)->update(['payout_id' => null]);
            ActivityLogService::log('supplier.payout_rejected', $p, [], ['note' => $note]);
        });
    }

    private function assertStatus(SupplyOrder $s, array $allowed): void
    {
        if (! in_array($s->status, $allowed, true)) {
            throw new BusinessException(__('এই অবস্থায় এটা করা যাবে না।'));
        }
    }
}
