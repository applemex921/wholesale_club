<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\KycRequest;
use App\Models\Setting;
use App\Models\ShopkeeperProfile;
use App\Models\User;
use App\Support\Buyer;
use App\Support\Money;
use App\Support\PrivateImage;
use App\Support\SmsText;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * v6.0: ক্রেডিট/কিস্তির আগে NID যাচাই (দোকানদার ও সাধারণ কাস্টমার দুজনেরই)।
 *   submit()  → NID নম্বর + সামনের/পেছনের ছবি (+ সেলফি ঐচ্ছিক) জমা, SMS "জমা হয়েছে"
 *   approve() → অ্যাডমিন অনুমোদন: profile.nid_verified_at, অ্যাকাউন্ট approved।
 *               সাধারণ কাস্টমার (বা ফিল্ড যাচাই বন্ধ থাকলে দোকানদার): সাথে সাথে ক্রেডিট লিমিট সেট → ক্রেডিট/কিস্তি চালু।
 *               দোকানদার + ফিল্ড যাচাই চালু: এরপর ফিল্ড অফিসারের যাচাই (আগের নিয়ম) → লিমিট।
 *   reject()  → কারণসহ বাতিল, আবার জমা দিতে পারবে।
 */
class KycService
{
    public function __construct(private CreditService $credit, private SmsService $sms)
    {
    }

    public function required(): bool
    {
        return Setting::enabled('credit_requires_nid');
    }

    public function pendingFor(User $user): ?KycRequest
    {
        return KycRequest::where('user_id', $user->id)->where('status', 'pending')->latest('id')->first();
    }

    /**
     * ফিল্ড অফিসারের যাচাই লাগবে কিনা (দোকানদার ও সাধারণ কাস্টমার দুজনেরই)।
     * v6.0 (Fahim): গ্রাহক NID আপলোড করলেও যাচাই হবে ফিল্ড অফিসার সরেজমিনে পরিদর্শন করে আসল NID মিলিয়ে নেওয়ার পর।
     */
    public function needsField(User $user): bool
    {
        return Setting::enabled('credit_requires_field_verification');
    }

    public function submit(User $user, string $nidNo, UploadedFile $front, ?UploadedFile $back, ?UploadedFile $selfie, $requestedLimit = null): KycRequest
    {
        if ($this->pendingFor($user)) {
            throw new BusinessException(__('আপনার NID যাচাই প্রক্রিয়াধীন আছে। অনুমোদন হলে SMS পাবেন।'));
        }
        // বাংলা অঙ্ক (০-৯) ইংরেজিতে, তারপর শুধু সংখ্যা
        $nid = preg_replace('/\D/', '', strtr($nidNo, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']));
        if (! in_array(strlen($nid), [10, 13, 17], true)) {
            throw new BusinessException(__('NID নম্বর ১০, ১৩ বা ১৭ সংখ্যার হতে হবে।'));
        }
        $hash = ShopkeeperProfile::nidHash($nid);
        // v6.1: একই NID দুইবার নেওয়া হয় না (অন্য অ্যাকাউন্টে আগে জমা বা যাচাই হয়ে থাকলে)। মুছে ফেলা অ্যাকাউন্টের NID আবার ব্যবহার করা যায়।
        $live = fn ($q) => $q->whereIn('user_id', User::query()->select('id'));
        $used = ShopkeeperProfile::where('nid_hash', $hash)->where('user_id', '!=', $user->id)->where($live)->exists()
            || KycRequest::where('nid_hash', $hash)->where('user_id', '!=', $user->id)->whereIn('status', ['pending', 'approved'])->where($live)->exists();
        if ($used) {
            throw new BusinessException(__('এই NID কার্ড আগেই অন্য একটি অ্যাকাউন্টে দেওয়া হয়েছে। একই NID দুইবার দেওয়া যায় না।'));
        }

        $paths = [PrivateImage::fromUploadImage($front, 'kyc/nid')];
        try {
            $paths[] = $back ? PrivateImage::fromUploadImage($back, 'kyc/nid') : null;
            $paths[] = $selfie ? PrivateImage::fromUploadImage($selfie, 'kyc/selfie') : null;
            $kyc = KycRequest::create([
                'user_id' => $user->id, 'nid_no' => $nid, 'nid_hash' => $hash,
                'nid_front_path' => $paths[0], 'nid_back_path' => $paths[1], 'selfie_path' => $paths[2],
                'requested_limit' => $requestedLimit ? Money::fromPaisa(Money::toPaisa($requestedLimit)) : null,
                'status' => 'pending',
            ]);
        } catch (\Throwable $e) {
            PrivateImage::delete(...$paths);
            throw $e;
        }
        ActivityLogService::log('kyc.submitted', $kyc);

        // v6.0: NID জমা = ক্রেডিট ব্যালেন্সের আবেদন → থানার ফিল্ড অফিসারের কাছে পরিদর্শন (অটো দায়িত্ব)
        if ($this->needsField($user)) {
            $field = app(FieldVerificationService::class);
            if (! $field->openFor($user)) {
                $field->request($user, 'kyc', $requestedLimit, __('NID যাচাই: আসল NID কার্ড দেখে জমা দেওয়া ছবি ও নম্বর মিলিয়ে নিন।'));
            }
        }
        $this->sms->send($user->phone, SmsText::get($this->needsField($user) ? 'kyc_submitted_field' : 'kyc_submitted'), 'kyc_submitted', $user->id);

        return $kyc;
    }

    /**
     * ফিল্ড যাচাইয়ে অ্যাডমিন অনুমোদন দিলে (FieldVerificationService::approve, একই ট্রানজ্যাকশনে) —
     * অপেক্ষমাণ NID আবেদনটা "যাচাইকৃত" হয়, NID প্রোফাইলে বসে।
     */
    public function completeByField(User $user, User $admin, $limit, string $ref): void
    {
        $kyc = $this->pendingFor($user);
        if (! $kyc) {
            return;
        }
        $profile = $user->profile;
        $profile->update(array_filter([
            'nid_no' => $kyc->nid_no, 'nid_hash' => $kyc->nid_hash,
            'nid_photo_path' => $kyc->nid_front_path, 'nid_back_path' => $kyc->nid_back_path,
            'photo_path' => $profile->photo_path ?: $kyc->selfie_path,
        ]) + ['nid_verified_at' => now()]);
        $kyc->update(['status' => 'approved', 'approved_limit' => Money::fromPaisa(Money::toPaisa($limit)), 'decided_by' => $admin->id, 'decided_at' => now(), 'note' => __('ফিল্ড যাচাই :ref', ['ref' => $ref])]);
        ActivityLogService::log('kyc.approved', $kyc, [], ['limit' => $kyc->approved_limit, 'via' => 'field']);
    }

    /** ফিল্ড যাচাই বাতিল হলে অপেক্ষমাণ NID আবেদনও বাতিল (SMS ফিল্ড যাচাই থেকেই যায়) */
    public function rejectByField(User $user, User $admin, string $reason): void
    {
        $kyc = $this->pendingFor($user);
        if ($kyc) {
            $kyc->update(['status' => 'rejected', 'decided_by' => $admin->id, 'decided_at' => now(), 'note' => $reason]);
            ActivityLogService::log('kyc.rejected', $kyc, [], ['reason' => $reason, 'via' => 'field']);
        }
    }

    public function approve(KycRequest $kyc, User $admin, $limit = null, ?string $note = null): void
    {
        if (! $admin->isAdmin()) {
            throw new BusinessException(__('শুধু অ্যাডমিন অনুমোদন দিতে পারেন।'));
        }
        if (! $kyc->isPending()) {
            throw new BusinessException(__('এই আবেদনের সিদ্ধান্ত আগেই নেওয়া হয়েছে।'));
        }
        $user = $kyc->user;
        $field = $this->needsField($user);
        if ($field) {
            // v6.0: ফিল্ড যাচাই চালু থাকলে NID যাচাই করেন ফিল্ড অফিসার (পরিদর্শনে); অ্যাডমিন অনুমোদন দেন ফিল্ড যাচাই পেজ থেকে
            throw new BusinessException(__('এই NID ফিল্ড অফিসার পরিদর্শনে গিয়ে যাচাই করবেন। ফিল্ড যাচাই পেজ থেকে রিপোর্ট দেখে অনুমোদন দিন।'));
        }
        if (Money::toPaisa($limit ?? 0) <= 0) {
            throw new BusinessException(__('ক্রেডিট লিমিট ০ এর বেশি দিন।'));
        }
        DB::transaction(function () use ($kyc, $admin, $limit, $note, $user, $field) {
            $profile = $user->profile;
            $profile->update(array_filter([
                'nid_no' => $kyc->nid_no, 'nid_hash' => $kyc->nid_hash,
                'nid_photo_path' => $kyc->nid_front_path, 'nid_back_path' => $kyc->nid_back_path,
                'photo_path' => $profile->photo_path ?: $kyc->selfie_path,
            ]) + ['nid_verified_at' => now()]);
            if (! $profile->isApproved()) {
                $profile->update(['verification_status' => 'approved', 'rejection_reason' => null, 'verified_by' => $admin->id, 'verified_at' => now()]);
                ActivityLogService::log('shopkeeper.approved', $profile, [], ['via' => 'kyc']);
            }
            if ($user->status !== 'active') {
                $user->update(['status' => 'active']);
            }
            if (! $field) {
                Buyer::as($user->account_type, fn () => $this->credit->setLimit($user, $limit, 'NID যাচাই #' . $kyc->id));
                if (! Setting::enabled('credit_requires_field_verification') || $user->isCustomer()) {
                    $profile->update(['credit_verified_at' => now(), 'credit_verified_by' => $admin->id]);
                }
            }
            $kyc->update(['status' => 'approved', 'approved_limit' => $field ? null : Money::fromPaisa(Money::toPaisa($limit)), 'decided_by' => $admin->id, 'decided_at' => now(), 'note' => $note]);
            ActivityLogService::log('kyc.approved', $kyc, [], ['limit' => $kyc->approved_limit]);
        });
        $this->sms->send($user->phone, $field ? SmsText::get('kyc_approved_field') : SmsText::get('kyc_approved', ['amount' => SmsText::tk($limit)]), 'kyc_approved', $user->id);
    }

    public function reject(KycRequest $kyc, User $admin, string $reason): void
    {
        if (! $admin->isAdmin() || ! $kyc->isPending()) {
            throw new BusinessException(__('এই আবেদন বাতিল করা যাবে না।'));
        }
        $kyc->update(['status' => 'rejected', 'decided_by' => $admin->id, 'decided_at' => now(), 'note' => $reason]);
        // NID থেকে খোলা ফিল্ড পরিদর্শনও বন্ধ (নতুন NID দিলে আবার খুলবে)
        \App\Models\FieldVerification::where('shopkeeper_id', $kyc->user_id)->where('source', 'kyc')->whereIn('status', \App\Models\FieldVerification::OPEN)
            ->update(['status' => 'rejected', 'decided_by' => $admin->id, 'decided_at' => now(), 'decision_note' => 'NID: ' . $reason]);
        ActivityLogService::log('kyc.rejected', $kyc, [], ['reason' => $reason]);
        $this->sms->send($kyc->user->phone, SmsText::get('kyc_rejected', ['reason' => $reason]), 'kyc_rejected', $kyc->user_id);
    }
}
