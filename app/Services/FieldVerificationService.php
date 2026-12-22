<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\FieldVerification;
use App\Models\FieldVisit;
use App\Models\Setting;
use App\Models\User;
use App\Support\Money;
use App\Support\SmsText;
use Illuminate\Support\Facades\DB;

/**
 * ফিল্ড অফিসারের মাধ্যমে ক্রেডিট যাচাই — পুরো ধাপ:
 *
 *   ১. request()  দোকানদার নিজে "ক্রেডিট আবেদন" করে, অথবা অ্যাডমিন/ফিল্ড ম্যানেজার যাচাই খোলে  → requested
 *   ২. assign()   অ্যাডমিন/ফিল্ড ম্যানেজার একজন ফিল্ড অফিসারকে দেয় (তারিখসহ)              → assigned
 *   ৩. submitVisit() অফিসার দোকানে গিয়ে GPS, ছবি, চেকলিস্ট, ব্যবসার তথ্য ও লিমিট সুপারিশ দেয় → submitted
 *                  ("আবার ভিজিট" দিলে assigned থাকে)
 *   ৪. forward()  ফিল্ড ম্যানেজার রিপোর্ট দেখে অ্যাডমিনকে পাঠায়                         → reviewed
 *      sendBack() ঠিক না থাকলে অফিসারকে আবার ভিজিটে পাঠায়                              → returned
 *   ৫. approve()  অ্যাডমিন চূড়ান্ত লিমিট দিয়ে অনুমোদন → ক্রেডিট চালু                     → approved
 *      reject()   অ্যাডমিন বাতিল                                                        → rejected
 *
 * গুরুত্বপূর্ণ নিয়ম: approve() না হওয়া পর্যন্ত shopkeeper_profiles.credit_verified_at = null,
 * আর CreditService::assertCanUse() তখন ক্রেডিটে কেনা আটকে দেয়।
 */
class FieldVerificationService
{
    public function __construct(private CreditService $credit, private SmsService $sms, private SequenceService $sequence)
    {
    }

    /** সুপারিশ করার জন্য লিমিটের অপশন (সেটিং credit_limit_options) */
    public static function limitOptions(): array
    {
        return collect(explode(',', (string) \App\Support\Buyer::setting('credit_limit_options', ''))) // v6.0: কাস্টমারের আলাদা অপশন
            ->map(fn ($v) => (int) trim($v))->filter(fn ($v) => $v > 0)->unique()->sort()->values()->all();
    }

    public function openFor(User $shopkeeper): ?FieldVerification
    {
        return FieldVerification::where('shopkeeper_id', $shopkeeper->id)->whereIn('status', FieldVerification::OPEN)->latest('id')->first();
    }

    public function request(User $shopkeeper, string $source, $requestedLimit = null, ?string $instructions = null): FieldVerification
    {
        if (! $shopkeeper->isShopkeeper()) {
            throw new BusinessException(__('শুধু দোকানদারের ক্রেডিট যাচাই করা যায়।'));
        }
        if ($this->openFor($shopkeeper)) {
            throw new BusinessException(__('এই দোকানদারের একটি যাচাই আগেই চলছে।'));
        }
        $fv = FieldVerification::create([
            'ref_no' => $this->sequence->next('field'),
            'shopkeeper_id' => $shopkeeper->id,
            'status' => 'requested',
            'source' => $source,
            'requested_limit' => $requestedLimit ? Money::fromPaisa(Money::toPaisa($requestedLimit)) : null,
            'instructions' => $instructions,
        ]);
        ActivityLogService::log('field.requested', $fv, [], ['shopkeeper' => $shopkeeper->phone, 'source' => $source, 'limit' => $fv->requested_limit]);

        // v5.0: প্রতিটি থানায় একজন ফিল্ড অফিসার — দোকানদারের থানার অফিসারকে অটো দায়িত্ব
        $upazilaId = \App\Models\ShopkeeperProfile::where('user_id', $shopkeeper->id)->value('upazila_id'); // relation লোড না করে (পরে পুরোনো profile ক্যাশ না থাকে)
        $officer = $upazilaId ? User::where('role', User::ROLE_FIELD_OFFICER)->where('status', 'active')->where('upazila_id', $upazilaId)->orderBy('id')->first() : null;
        if ($officer) {
            $by = User::where('role', User::ROLE_SUPER_ADMIN)->orderBy('id')->first() ?? $officer;
            try {
                $fv = $this->assign($fv, $officer, $by, today()->addDays(2)->toDateString(), __('থানাভিত্তিক অটো দায়িত্ব'));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $fv;
    }

    public function assign(FieldVerification $fv, User $officer, User $by, ?string $dueDate = null, ?string $instructions = null): FieldVerification
    {
        if (! in_array($fv->status, ['requested', 'assigned', 'returned'], true)) {
            throw new BusinessException(__('এই যাচাই এখন আর অ্যাসাইন করা যাবে না।'));
        }
        if (! $officer->isFieldOfficer() || $officer->status !== 'active') {
            throw new BusinessException(__('সক্রিয় ফিল্ড অফিসার বাছাই করুন।'));
        }
        if ($by->isFieldManager() && $officer->supervisor_id !== $by->id) {
            throw new BusinessException(__('শুধু নিজের টিমের অফিসারকে দিতে পারবেন।'));
        }
        $old = $fv->only('status', 'officer_id');
        $fv->update([
            'officer_id' => $officer->id,
            'assigned_by' => $by->id,
            'status' => $fv->status === 'returned' ? 'returned' : 'assigned',
            'assigned_at' => now(),
            'due_date' => $dueDate ?: now()->addDays(2)->toDateString(),
            'instructions' => $instructions ?? $fv->instructions,
        ]);
        ActivityLogService::log('field.assigned', $fv, $old, ['officer' => $officer->name, 'due' => $fv->due_date?->toDateString()]);
        $this->sms->send($fv->shopkeeper->phone, SmsText::get('field_visit', ['name' => $officer->name, 'phone' => $officer->phone]), 'field_visit', $fv->shopkeeper_id);

        return $fv->fresh();
    }

    /** @param array $data ভ্যালিডেটেড ফর্ম ডাটা; $photos = private স্টোরেজে রাখা ছবির পাথ */
    public function submitVisit(FieldVerification $fv, User $officer, array $data, array $photos): FieldVisit
    {
        return DB::transaction(function () use ($fv, $officer, $data, $photos) {
            $fv = FieldVerification::whereKey($fv->id)->lockForUpdate()->firstOrFail();
            if ($fv->officer_id !== $officer->id || ! in_array($fv->status, ['assigned', 'returned'], true)) {
                throw new BusinessException(__('এই যাচাইয়ের রিপোর্ট এখন জমা দেওয়া যাবে না।'));
            }
            if (Setting::enabled('field_require_gps') && (empty($data['lat']) || empty($data['lng']))) {
                throw new BusinessException(__('দোকানের GPS লোকেশন নিন (লোকেশন পারমিশন চালু করুন)।'));
            }
            if (Setting::enabled('field_require_photo') && ! $photos) {
                throw new BusinessException(__('কমপক্ষে একটি দোকানের ছবি দিন।'));
            }
            $visit = FieldVisit::create([
                'field_verification_id' => $fv->id,
                'officer_id' => $officer->id,
                'visited_at' => now(),
                'lat' => $data['lat'] ?? null,
                'lng' => $data['lng'] ?? null,
                'gps_accuracy' => isset($data['gps_accuracy']) ? (int) $data['gps_accuracy'] : null,
                'shop_exists' => ! empty($data['shop_exists']),
                'owner_present' => ! empty($data['owner_present']),
                'nid_matched' => ! empty($data['nid_matched']),
                'trade_license_seen' => ! empty($data['trade_license_seen']),
                'business_type' => $data['business_type'] ?? null,
                'shop_ownership' => $data['shop_ownership'] ?? null,
                'years_in_business' => $data['years_in_business'] ?? null,
                'employees' => $data['employees'] ?? null,
                'monthly_sales' => $data['monthly_sales'] ?? null,
                'stock_value' => $data['stock_value'] ?? null,
                'neighbor_reference' => $data['neighbor_reference'] ?? null,
                'rating' => $data['rating'] ?? null,
                'recommended_limit' => $data['result'] === 'recommend' ? $data['recommended_limit'] : null,
                'result' => $data['result'],
                'notes' => $data['notes'] ?? null,
                'photos' => $photos,
            ]);
            if ($data['result'] !== 'revisit') {
                $fv->update([
                    'status' => 'submitted',
                    'submitted_at' => now(),
                    'recommended_limit' => $data['result'] === 'recommend' ? $data['recommended_limit'] : 0,
                    'return_note' => null,
                ]);
            }
            // দোকানের লোকেশন প্রোফাইলে না থাকলে ভিজিটের GPS বসে যায়
            $profile = $fv->shopkeeper->profile;
            if ($profile && ! $profile->shop_lat && ! empty($data['lat'])) {
                $profile->update(['shop_lat' => $data['lat'], 'shop_lng' => $data['lng']]);
            }
            ActivityLogService::log('field.visit_submitted', $fv, [], ['result' => $data['result'], 'limit' => $visit->recommended_limit, 'lat' => $visit->lat, 'lng' => $visit->lng]);

            return $visit;
        });
    }

    public function forward(FieldVerification $fv, User $by, ?string $note = null): void
    {
        if ($fv->status !== 'submitted') {
            throw new BusinessException(__('শুধু জমা দেওয়া রিপোর্ট অ্যাডমিনকে পাঠানো যায়।'));
        }
        $fv->update(['status' => 'reviewed', 'reviewed_by' => $by->id, 'reviewed_at' => now(), 'review_note' => $note]);
        ActivityLogService::log('field.reviewed', $fv, [], ['note' => $note]);
    }

    public function sendBack(FieldVerification $fv, User $by, string $note): void
    {
        if (! in_array($fv->status, ['submitted', 'reviewed'], true) || ! $fv->officer_id) {
            throw new BusinessException(__('এই যাচাই অফিসারকে ফেরত পাঠানো যাবে না।'));
        }
        $fv->update(['status' => 'returned', 'return_note' => $note, 'reviewed_by' => $by->id, 'reviewed_at' => now()]);
        ActivityLogService::log('field.returned', $fv, [], ['note' => $note]);
    }

    /** অ্যাডমিনের চূড়ান্ত অনুমোদন → ক্রেডিট লিমিট সেট + ক্রেডিট চালু */
    public function approve(FieldVerification $fv, User $admin, $limit, ?string $note = null): void
    {
        if (! $admin->isAdmin()) {
            throw new BusinessException(__('শুধু অ্যাডমিন অনুমোদন দিতে পারেন।'));
        }
        // ফিল্ড ম্যানেজারের রিভিউ (reviewed) ঐচ্ছিক — অফিসারের রিপোর্ট জমা (submitted) হলেই অ্যাডমিন সিদ্ধান্ত দিতে পারেন
        if (! in_array($fv->status, ['submitted', 'reviewed'], true) || ! $fv->visits()->exists()) {
            throw new BusinessException(__('ফিল্ড অফিসারের ভিজিট রিপোর্ট ছাড়া অনুমোদন দেওয়া যাবে না।'));
        }
        if (Money::toPaisa($limit) <= 0) {
            throw new BusinessException(__('ক্রেডিট লিমিট ০ এর বেশি দিন।'));
        }
        // v6.0: গ্রাহকের জমা দেওয়া NID অফিসার সরেজমিনে মিলিয়েছেন কিনা
        $kyc = app(KycService::class);
        if ($kyc->pendingFor($fv->shopkeeper) && ! $fv->latestVisit?->nid_matched) {
            throw new BusinessException(__('ফিল্ড অফিসার এখনো NID মেলাননি ("NID মিলেছে" টিক নেই)। আবার পরিদর্শনে পাঠান বা বাতিল করুন।'));
        }
        DB::transaction(function () use ($fv, $admin, $limit, $note, $kyc) {
            $user = $fv->shopkeeper;
            $profile = $user->profile;
            if (! $profile->isApproved()) {
                // ফিল্ড যাচাই সফল = দোকানের তথ্যও যাচাই হয়েছে, তাই অ্যাকাউন্টও অনুমোদিত হয়
                $profile->update(['verification_status' => 'approved', 'rejection_reason' => null, 'verified_by' => $admin->id, 'verified_at' => now()]);
                $user->update(['status' => 'active']);
                ActivityLogService::log('shopkeeper.approved', $profile, [], ['via' => 'field_verification']);
            }
            $kyc->completeByField($user, $admin, $limit, $fv->ref_no);
            $profile->refresh();
            \App\Support\Buyer::as($user->account_type, fn () => $this->credit->setLimit($user, $limit, 'ফিল্ড যাচাই ' . $fv->ref_no));
            $profile->update(['credit_verified_at' => now(), 'credit_verified_by' => $admin->id]
                // v6.0: অফিসার সরেজমিনে NID মিলিয়েছেন + NID নম্বর আছে → NID যাচাইও সম্পন্ন
                + ($profile->nid_no && ! $profile->nid_verified_at ? ['nid_verified_at' => now()] : []));
            $fv->update(['status' => 'approved', 'approved_limit' => Money::fromPaisa(Money::toPaisa($limit)), 'decided_by' => $admin->id, 'decided_at' => now(), 'decision_note' => $note]);
            ActivityLogService::log('field.approved', $fv, [], ['limit' => $fv->approved_limit, 'note' => $note]);
        });
        $this->sms->send($fv->shopkeeper->phone, SmsText::get('credit_approved', ['amount' => SmsText::tk($limit)]), 'credit_approved', $fv->shopkeeper_id);
    }

    public function reject(FieldVerification $fv, User $admin, string $note): void
    {
        if (! $admin->isAdmin() || ! $fv->isOpen()) {
            throw new BusinessException(__('এই যাচাই বাতিল করা যাবে না।'));
        }
        $fv->update(['status' => 'rejected', 'decided_by' => $admin->id, 'decided_at' => now(), 'decision_note' => $note]);
        app(KycService::class)->rejectByField($fv->shopkeeper, $admin, $note);
        ActivityLogService::log('field.rejected', $fv, [], ['note' => $note]);
        $this->sms->send($fv->shopkeeper->phone, SmsText::get('credit_rejected', ['reason' => $note]), 'credit_rejected', $fv->shopkeeper_id);
    }

    /** অ্যাডমিন ক্রেডিট যাচাই তুলে নিলে → আবার ফিল্ড যাচাই না হওয়া পর্যন্ত ক্রেডিটে কেনা বন্ধ */
    public function revoke(User $shopkeeper, string $reason): void
    {
        $shopkeeper->profile?->update(['credit_verified_at' => null, 'credit_verified_by' => null]);
        ActivityLogService::log('field.revoked', $shopkeeper->profile, [], ['reason' => $reason]);
    }

    /**
     * অফিসারদের পারফরম্যান্স (অ্যাডমিন ড্যাশবোর্ড ও ফিল্ড রিপোর্ট)।
     * @return \Illuminate\Support\Collection<int, array>
     */
    public function performance(?User $manager = null, ?\Illuminate\Support\Carbon $from = null)
    {
        $officers = User::where('role', User::ROLE_FIELD_OFFICER)->when($manager, fn ($q) => $q->where('supervisor_id', $manager->id))->with('supervisor:id,name')->orderBy('name')->get();
        $from ??= now()->startOfMonth();

        return $officers->map(function (User $o) use ($from) {
            $all = FieldVerification::where('officer_id', $o->id);
            $approved = (clone $all)->where('status', 'approved')->count();
            $rejected = (clone $all)->where('status', 'rejected')->count();
            $decided = $approved + $rejected;
            $turn = FieldVerification::where('officer_id', $o->id)->whereNotNull('submitted_at')->whereNotNull('assigned_at')->get(['assigned_at', 'submitted_at'])
                ->avg(fn ($f) => $f->assigned_at->diffInHours($f->submitted_at));

            return [
                'officer' => $o,
                'assigned' => (clone $all)->count(),
                'pending' => (clone $all)->whereIn('status', ['assigned', 'returned'])->count(),
                'overdue' => (clone $all)->whereIn('status', ['assigned', 'returned'])->whereDate('due_date', '<', today())->count(),
                'visits_period' => FieldVisit::where('officer_id', $o->id)->where('visited_at', '>=', $from)->count(),
                'submitted' => (clone $all)->whereNotNull('submitted_at')->count(),
                'approved' => $approved,
                'rejected' => $rejected,
                'approval_rate' => $decided ? round($approved * 100 / $decided) : null,
                'avg_hours' => $turn !== null ? round($turn, 1) : null,
                'credit_issued' => (string) FieldVerification::where('officer_id', $o->id)->where('status', 'approved')->sum('approved_limit'),
            ];
        });
    }
}
