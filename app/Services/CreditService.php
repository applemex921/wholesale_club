<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\CreditAccount;
use App\Models\CreditTransaction;
use App\Models\Installment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * ক্রেডিট লিমিট ও ক্রেডিট ব্যবহারের সব লজিক।
 *   setLimit()        → অ্যাডমিন লিমিট সেট করে
 *   assertCanUse()    → ক্রেডিট অর্ডারের আগে সব রুল চেক (approved, active, available)
 *   reserve()         → অর্ডার প্লেস হলে credit_used += total
 *   release()         → অর্ডার ক্যানসেল হলে ক্রেডিট ফেরত
 *   repay()           → কিস্তি পেমেন্টে আসল অংশ অনুযায়ী credit_used কমে
 *   block()/unblock() → overdue বা অ্যাডমিন সিদ্ধান্তে ক্রেডিট বন্ধ/চালু
 *   refreshOverdueBlock() → overdue দিন গুনে অটো ব্লক/আনব্লক
 */
class CreditService
{
    public function account(User $user): CreditAccount
    {
        return CreditAccount::firstOrCreate(['user_id' => $user->id], [
            'credit_limit' => $user->profile?->credit_limit ?? 0,
            'credit_used' => 0,
            'status' => 'active',
        ]);
    }

    public function setLimit(User $user, $limit, ?string $note = null): CreditAccount
    {
        return DB::transaction(function () use ($user, $limit, $note) {
            $this->account($user);
            $account = CreditAccount::where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            if (Money::cmp($limit, $account->credit_used) < 0) {
                throw new BusinessException(__('লিমিট বর্তমান ব্যবহৃত ক্রেডিটের (:amount) চেয়ে কম হতে পারে না।', ['amount' => Money::format($account->credit_used)]));
            }

            $old = $account->credit_limit;
            $account->update(['credit_limit' => Money::fromPaisa(Money::toPaisa($limit))]);
            $user->profile?->update(['credit_limit' => $account->credit_limit]);

            CreditTransaction::create([
                'user_id' => $user->id,
                'type' => 'adjust',
                'amount' => $account->credit_limit,
                'used_after' => $account->credit_used,
                'note' => trim("লিমিট {$old} → {$account->credit_limit}. " . ($note ?? '')),
                'created_by' => auth()->id(),
            ]);
            ActivityLogService::log('credit_limit.updated', $account, ['credit_limit' => $old], ['credit_limit' => $account->credit_limit, 'note' => $note]);

            return $account;
        });
    }

    /** ফিল্ড অফিসারের যাচাই + অ্যাডমিন অনুমোদন হয়েছে কিনা (সেটিং বন্ধ থাকলে সবসময় true) */
    public function isFieldVerified(User $user): bool
    {
        // v6.0: দোকানদার ও সাধারণ কাস্টমার — দুজনেরই ফিল্ড অফিসারের পরিদর্শন + অ্যাডমিন অনুমোদন
        return ! Setting::enabled('credit_requires_field_verification') || $user->profile?->credit_verified_at !== null;
    }

    /** এখনো পুরো শোধ না হওয়া ক্রেডিট কেনাকাটা (কিস্তি প্ল্যান active/defaulted) */
    public function openPlan(User $user): ?\App\Models\InstallmentPlan
    {
        return \App\Models\InstallmentPlan::where('user_id', $user->id)->whereIn('status', ['active', 'defaulted'])
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))->with('order:id,order_no')->latest('id')->first();
    }

    /**
     * ক্রেডিটে এখন কেনা যাবে কিনা — দোকানদারের ক্রেডিট পেজ/চেকআউটে কারণসহ দেখাতে।
     * @return array{ok:bool, reason:?string, code:?string}
     */
    public function eligibility(User $user): array
    {
        $fail = fn (string $code, string $reason) => ['ok' => false, 'reason' => $reason, 'code' => $code];
        // v6.0: সাধারণ কাস্টমারের ক্রেডিট/কিস্তি অ্যাডমিন বন্ধ রাখতে পারেন
        if ($user->isCustomer() && ! Setting::enabled('customer_credit_enabled')) {
            return $fail('disabled', __('সাধারণ কাস্টমারের জন্য ক্রেডিট/কিস্তি এখন বন্ধ আছে।'));
        }
        // v6.0: NID জমা + অ্যাডমিন অনুমোদন ছাড়া ক্রেডিট/কিস্তি নয় (দোকানদার ও সাধারণ কাস্টমার দুজনেরই)
        if (Setting::enabled('credit_requires_nid') && ! $user->profile?->nid_verified_at) {
            if (\App\Models\KycRequest::where('user_id', $user->id)->where('status', 'pending')->exists()) {
                return $fail('nid', Setting::enabled('credit_requires_field_verification')
                    ? __('আপনার NID জমা হয়েছে। ফিল্ড অফিসার পরিদর্শনে এসে যাচাই করলে ক্রেডিট ব্যালেন্স চালু হবে।')
                    : __('আপনার NID জমা হয়েছে। অ্যাডমিন যাচাই করলে ক্রেডিট ব্যালেন্স চালু হবে।'));
            }

            return $fail('nid', __('ক্রেডিট ব্যালেন্স চালু করতে আপনার NID জমা দিন। ফিল্ড অফিসার যাচাই করলেই চালু হবে।'));
        }
        if ($user->status !== 'active' || ! $user->profile?->isApproved()) {
            return $fail('account', __('ক্রেডিটে কিনতে অ্যাকাউন্ট অনুমোদিত (approved) হতে হবে।'));
        }
        if (! $this->isFieldVerified($user)) {
            return $fail('field', __('ফিল্ড অফিসারের যাচাই ও অ্যাডমিনের অনুমোদন না পাওয়া পর্যন্ত ক্রেডিটে কেনা যাবে না।'));
        }
        $account = $this->account($user);
        if (Money::toPaisa($account->credit_limit) <= 0) {
            return $fail('limit', __('আপনার ক্রেডিট লিমিট এখনো সেট হয়নি।'));
        }
        if ($account->status !== 'active') {
            return $fail('blocked', __('আপনার ক্রেডিট অ্যাকাউন্ট বন্ধ আছে (বকেয়া কিস্তি পরিশোধ করুন)।'));
        }
        // v6.1 (Fahim): লিমিট যতক্ষণ বাকি, ততবার ক্রেডিটে কেনা যায়; পুরো লিমিট শেষ হলে অ্যাডমিন আরো না দেওয়া পর্যন্ত বন্ধ
        if (Money::toPaisa($account->available()) <= 0) {
            return $fail('used_up', __('আপনার :limit টাকার ক্রেডিট পুরোটা ব্যবহার হয়ে গেছে। অ্যাডমিন আরো ক্রেডিট দিলে (বা কিস্তি শোধ করলে) আবার কিনতে পারবেন।', ['limit' => Money::format($account->credit_limit)]));
        }
        if (Setting::enabled('credit_single_open_purchase') && ($plan = $this->openPlan($user))) {
            return $fail('open', __('আগের ক্রেডিট কেনাকাটার (অর্ডার #:order) বকেয়া :amount টাকা সম্পূর্ণ পরিশোধ না হওয়া পর্যন্ত নতুন ক্রেডিট কেনা বন্ধ থাকবে।', ['order' => $plan->order?->order_no, 'amount' => Money::format($plan->remaining())]));
        }

        return ['ok' => true, 'reason' => null, 'code' => null];
    }

    /** ক্রেডিটে কেনার আগে সব বিজনেস রুল (Section 9: rule 1, 2, 9 + v4: ফিল্ড যাচাই, একসাথে একটাই বকেয়া ক্রেডিট) */
    public function assertCanUse(User $user, $amount): void
    {
        $e = $this->eligibility($user);
        if (! $e['ok']) {
            throw new BusinessException($e['reason']);
        }
        $account = $this->account($user);
        if ($account->status !== 'active') {
            throw new BusinessException(__('আপনার ক্রেডিট অ্যাকাউন্ট বন্ধ আছে (বকেয়া কিস্তি পরিশোধ করুন)।'));
        }
        if (Money::cmp($amount, $account->available()) > 0) {
            throw new BusinessException(__('অর্ডারের টাকা আপনার ব্যবহারযোগ্য ক্রেডিটের (:amount) চেয়ে বেশি।', ['amount' => Money::format($account->available())]));
        }
    }

    public function reserve(User $user, $amount, Model $reference): CreditTransaction
    {
        return DB::transaction(function () use ($user, $amount, $reference) {
            $this->account($user);
            $account = CreditAccount::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            if ($account->status !== 'active') {
                throw new BusinessException(__('ক্রেডিট অ্যাকাউন্ট বন্ধ।'));
            }
            $newUsed = Money::toPaisa($account->credit_used) + Money::toPaisa($amount);
            if ($newUsed > Money::toPaisa($account->credit_limit)) {
                throw new BusinessException(__('ক্রেডিট লিমিট পার হয়ে যাচ্ছে।'));
            }

            return $this->write($account, 'reserve', $amount, $newUsed, $reference, null);
        });
    }

    /** ক্যানসেলে ফেরত (type=release) বা কিস্তি পরিশোধে কমানো (type=repay) */
    public function release(User $user, $amount, ?Model $reference, string $type = 'release', ?string $note = null): ?CreditTransaction
    {
        if (Money::toPaisa($amount) <= 0) {
            return null;
        }

        return DB::transaction(function () use ($user, $amount, $reference, $type, $note) {
            $this->account($user);
            $account = CreditAccount::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            // credit_used কখনো নেগেটিভ হবে না
            $newUsed = max(0, Money::toPaisa($account->credit_used) - Money::toPaisa($amount));

            return $this->write($account, $type, $amount, $newUsed, $reference, $note);
        });
    }

    /** রিভার্সালে আবার ক্রেডিট ব্যবহারে যোগ (লিমিট চেক ছাড়া, type=adjust) */
    public function reuse(User $user, $amount, ?Model $reference, ?string $note = null): ?CreditTransaction
    {
        if (Money::toPaisa($amount) <= 0) {
            return null;
        }

        return DB::transaction(function () use ($user, $amount, $reference, $note) {
            $this->account($user);
            $account = CreditAccount::where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            return $this->write($account, 'adjust', $amount, Money::toPaisa($account->credit_used) + Money::toPaisa($amount), $reference, $note);
        });
    }

    public function repay(User $user, $amount, ?Model $reference): ?CreditTransaction
    {
        return $this->release($user, $amount, $reference, 'repay');
    }

    /**
     * v5.0 ক্রেডিট ব্যালেন্স লেনদেনের উপর বাড়ে: সময়মতো শোধ করা লোন বা মেইন ব্যালেন্সে কেনাকাটার
     * credit_grow_percent % লিমিটে যোগ হয় (credit_grow_cap পর্যন্ত)। শুধু ফিল্ড-যাচাই হওয়া, অনুমোদিত দোকানদার।
     */
    public function growFrom(User $user, $basis, ?Model $reference = null, ?string $note = null): ?CreditTransaction
    {
        if (! Setting::enabled('credit_grow_enabled') || ! $user->profile?->isApproved() || ! $this->isFieldVerified($user)
            || ($user->profile?->credit_verified_at === null && Setting::enabled('credit_requires_field_verification'))) {
            return null;
        }
        $add = (int) floor(Money::toPaisa($basis) * (float) Setting::get('credit_grow_percent', 0) / 100);
        $cap = Money::toPaisa(Setting::get('credit_grow_cap', 0));
        if ($add <= 0) {
            return null;
        }

        return DB::transaction(function () use ($user, $add, $cap, $reference, $note) {
            $this->account($user);
            $account = CreditAccount::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            if (Money::toPaisa($account->credit_limit) <= 0) {
                return null; // অ্যাডমিন প্রথম লিমিট সেট না করা পর্যন্ত অটো বাড়ে না
            }
            $old = Money::toPaisa($account->credit_limit);
            $new = $cap > 0 ? min($cap, $old + $add) : $old + $add;
            if ($new <= $old) {
                return null;
            }
            $account->update(['credit_limit' => Money::fromPaisa($new)]);
            $user->profile?->update(['credit_limit' => $account->credit_limit]);

            return CreditTransaction::create([
                'user_id' => $user->id,
                'type' => 'adjust',
                'amount' => Money::fromPaisa($new - $old),
                'used_after' => $account->credit_used,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => trim('লেনদেনের উপর ক্রেডিট বৃদ্ধি +' . Money::fromPaisa($new - $old) . '. ' . ($note ?? '')),
            ]);
        });
    }

    public function block(User $user, string $reason = 'admin'): void
    {
        $account = $this->account($user);
        $account->update(['status' => 'blocked', 'blocked_reason' => $reason]);
        if ($reason === 'admin') {
            ActivityLogService::log('credit.blocked', $account);
        }
    }

    public function unblock(User $user, bool $byAdmin = false): void
    {
        $account = $this->account($user);
        $account->update(['status' => 'active', 'blocked_reason' => null]);
        if ($byAdmin) {
            ActivityLogService::log('credit.unblocked', $account);
        }
    }

    /** দোকানদারের সবচেয়ে পুরনো বকেয়া কিস্তি কত দিন আগের */
    public function overdueDays(User $user): int
    {
        $oldest = Installment::whereHas('plan', fn ($q) => $q->where('user_id', $user->id)->whereIn('status', ['active', 'defaulted']))
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->whereDate('due_date', '<', today())
            ->started()
            ->min('due_date');

        return $oldest ? (int) \Carbon\Carbon::parse($oldest)->diffInDays(today()) : 0;
    }

    /** overdue দিন > overdue_block_days হলে ব্লক; পরিশোধ করলে (অটো-ব্লক হলে) আবার চালু */
    public function refreshOverdueBlock(User $user): void
    {
        $account = $this->account($user);
        $days = $this->overdueDays($user);
        $limit = (int) Setting::get('overdue_block_days', 3);

        if ($days > $limit && $account->status === 'active') {
            $this->block($user, 'overdue');
            app(SmsService::class)->send($user->phone, \App\Support\SmsText::get('credit_blocked'), 'credit_blocked', $user->id);
        } elseif ($days <= $limit && $account->status === 'blocked' && $account->blocked_reason === 'overdue') {
            $this->unblock($user);
            app(SmsService::class)->send($user->phone, \App\Support\SmsText::get('credit_unblocked'), 'credit_unblocked', $user->id);
        }
    }

    private function write(CreditAccount $account, string $type, $amount, int $newUsedPaisa, ?Model $reference, ?string $note): CreditTransaction
    {
        $account->update(['credit_used' => Money::fromPaisa($newUsedPaisa)]);

        return CreditTransaction::create([
            'user_id' => $account->user_id,
            'type' => $type,
            'amount' => Money::fromPaisa(Money::toPaisa($amount)),
            'used_after' => Money::fromPaisa($newUsedPaisa),
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'note' => $note,
            'created_by' => auth()->id(),
        ]);
    }
}
