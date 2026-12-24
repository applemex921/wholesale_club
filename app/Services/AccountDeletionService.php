<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\CreditAccount;
use App\Models\Order;
use App\Models\OtpCode;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * v6.1 দোকানদার/কাস্টমারের অ্যাকাউন্ট পুরোপুরি ডিলিট (সুপার অ্যাডমিন → দোকানদারের পেজ → "অ্যাকাউন্ট ডিলিট")।
 *
 *  • কোনো লেনদেন/অর্ডার না থাকলে: ডাটাবেজ থেকে একদম মুছে যায় (প্রোফাইল, কার্ট, OTP সহ)।
 *  • আগের অর্ডার/পেমেন্ট থাকলে: হিসাবের খাতা (অর্ডার, ইনভয়েস, পেমেন্ট, রিপোর্ট) ঠিক রাখতে সেগুলো থাকে,
 *    কিন্তু অ্যাকাউন্টটা মুছে যায়: লগইন বন্ধ, মোবাইল নম্বর খালি হয়ে যায়, অ্যাডমিনের তালিকায় আর দেখায় না।
 *  দুই ক্ষেত্রেই একই মোবাইল নম্বরে আবার নতুন করে রেজিস্ট্রেশন করা যায়।
 *
 *  বাধা: ক্রেডিটের বকেয়া বা চলমান অর্ডার থাকলে ডিলিট হবে না (আগে আদায়/বাতিল করতে হবে)।
 *  মেইন/রিওয়ার্ড ব্যালেন্স থাকলে অ্যাডমিনকে আলাদা করে নিশ্চিত করতে হয় (ওই টাকা আর ফেরত দেওয়া যাবে না)।
 */
class AccountDeletionService
{
    public const RUNNING = ['awaiting_payment', 'pending', 'confirmed', 'processing', 'shipped'];

    /** ডিলিট আটকানোর কারণ (ফাঁকা = ডিলিট করা যাবে) */
    public function blockers(User $user): array
    {
        $out = [];
        if (! $user->isShopkeeper()) {
            $out[] = __('শুধু দোকানদার/কাস্টমারের অ্যাকাউন্ট এখান থেকে ডিলিট করা যায়।');
        }
        $used = (float) (CreditAccount::where('user_id', $user->id)->value('credit_used') ?? 0);
        if ($used > 0) {
            $out[] = __('ক্রেডিটের বকেয়া আছে :amount — আগে আদায় করুন।', ['amount' => Money::format($used)]);
        }
        $running = Order::where('shopkeeper_id', $user->id)->whereIn('status', self::RUNNING)->count();
        if ($running) {
            $out[] = __(':n টা অর্ডার এখনো চলছে — আগে ডেলিভারি বা বাতিল করুন।', ['n' => $running]);
        }

        return $out;
    }

    /** ডিলিট করলে যে টাকা হারাবে (অ্যাডমিনকে দেখানো ও নিশ্চিত করানোর জন্য) */
    public function balances(User $user): array
    {
        return array_filter([
            'wallet' => (float) $user->wallet_balance,
            'reward' => (float) ($user->reward_balance ?? 0),
        ], fn ($v) => $v > 0);
    }

    /** @return string 'erased' (একদম মুছে গেছে) বা 'closed' (হিসাব রেখে অ্যাকাউন্ট বন্ধ) */
    public function delete(User $user, ?User $by = null, bool $forfeitBalance = false): string
    {
        if ($reasons = $this->blockers($user)) {
            throw new BusinessException(implode(' ', $reasons));
        }
        if ($this->balances($user) && ! $forfeitBalance) {
            throw new BusinessException(__('এই অ্যাকাউন্টে ব্যালেন্স আছে। ডিলিট করতে "ব্যালেন্স বাতিল হবে" টিক দিন।'));
        }
        $phone = $user->phone;
        $result = $this->erase($user) ? 'erased' : $this->close($user);
        OtpCode::where('phone', $phone)->delete();
        ActivityLogService::log('shopkeeper.deleted', null, [], ['user_id' => $user->id, 'name' => $user->name, 'phone' => $phone, 'mode' => $result, 'by' => $by?->id]);

        return $result;
    }

    /** কোনো হিসাব না থাকলে একদম মুছে দেয়; বাধা পেলে (আগের লেনদেন আছে) কিছুই না বদলে false */
    private function erase(User $user): bool
    {
        try {
            DB::transaction(function () use ($user) {
                $id = $user->id;
                CreditAccount::where('user_id', $id)->where('credit_used', 0)->delete();
                DB::table('sessions')->where('user_id', $id)->delete();
                foreach (['notifications' => ['notifiable_id', 'notifiable_type', User::class]] as $t => [$col, $typeCol, $type]) {
                    if (DB::getSchemaBuilder()->hasTable($t)) {
                        DB::table($t)->where($col, $id)->where($typeCol, $type)->delete();
                    }
                }
                DB::table('visits')->where('user_id', $id)->update(['user_id' => null]);
                $user->forceDelete(); // প্রোফাইল, কার্ট ইত্যাদি cascade; অর্ডার/লেনদেন থাকলে ডাটাবেজ আটকে দেয় → নিচে close()
            });

            return true;
        } catch (QueryException $e) {
            return false;
        }
    }

    /** হিসাব রেখে অ্যাকাউন্ট বন্ধ: নম্বর খালি, লগইন বন্ধ, তালিকা থেকে বাদ (soft delete) */
    private function close(User $user): string
    {
        $user = User::findOrFail($user->id); // নতুন কপি: ব্যর্থ forceDelete এর পর পুরনোটায় "force" চিহ্ন থেকে যায়
        DB::transaction(function () use ($user) {
            $user->forceFill([
                'phone' => 'x' . $user->id . '.' . base_convert((string) now()->timestamp, 10, 36),
                'email' => null,
                'status' => 'blocked',
                'password' => Str::random(40),
                'remember_token' => null,
            ])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete(); // soft delete: অ্যাডমিনের সব তালিকা থেকে বাদ, পুরনো অর্ডারে নাম থাকে
        });

        return 'closed';
    }

    /**
     * আগের ভার্সনের অসম্পূর্ণ রেজিস্ট্রেশন (OTP কখনো বসায়নি, কখনো লগইন করেনি, কোনো লেনদেন নেই) মুছে দেয়।
     * নতুন রেজিস্ট্রেশনে এখন আর OTP এর আগে অ্যাকাউন্ট তৈরি হয় না; এটা শুধু পুরনোগুলো পরিষ্কার করে।
     */
    public function purgeUnverified(?string $phone = null, int $olderThanMinutes = 0): int
    {
        $n = 0;
        User::query()->where('role', User::ROLE_SHOPKEEPER)->whereNull('phone_verified_at')->whereNull('last_login_at')
            ->when($phone, fn ($q) => $q->where('phone', $phone))
            ->when($olderThanMinutes, fn ($q) => $q->where('created_at', '<', now()->subMinutes($olderThanMinutes)))
            ->whereDoesntHave('orders')
            ->each(function (User $u) use (&$n) {
                if ((float) $u->wallet_balance <= 0 && (float) ($u->reward_balance ?? 0) <= 0 && $this->erase($u)) {
                    $n++;
                }
            });

        return $n;
    }
}
