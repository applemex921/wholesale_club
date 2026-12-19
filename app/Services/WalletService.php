<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * ওয়ালেটের সব জমা/খরচ শুধু এখান দিয়ে হবে (Controller থেকে সরাসরি ব্যালেন্স বদলানো নিষেধ)।
 *   credit() → ওয়ালেটে টাকা জমা (topup / refund / admin_adjust)
 *   debit()  → ওয়ালেট থেকে টাকা কাটা (order / admin_adjust)
 * প্রতিটি কাজ DB::transaction + lockForUpdate দিয়ে হয়, তাই একসাথে দুটো
 * রিকোয়েস্ট এলেও ব্যালেন্স ভুল হবে না এবং কখনো নেগেটিভ হবে না।
 */
class WalletService
{
    public function credit(User $user, $amount, string $reason, ?Model $reference = null, ?string $note = null): WalletTransaction
    {
        return $this->move($user, 'credit', $amount, $reason, $reference, $note);
    }

    public function debit(User $user, $amount, string $reason, ?Model $reference = null, ?string $note = null): WalletTransaction
    {
        return $this->move($user, 'debit', $amount, $reason, $reference, $note);
    }

    private function move(User $user, string $type, $amount, string $reason, ?Model $reference, ?string $note): WalletTransaction
    {
        $paisa = Money::toPaisa($amount);
        if ($paisa <= 0) {
            throw new BusinessException(__('টাকার পরিমাণ ০ এর বেশি হতে হবে।'));
        }

        return DB::transaction(function () use ($user, $type, $paisa, $reason, $reference, $note) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $balance = Money::toPaisa($locked->wallet_balance);
            $newBalance = $type === 'credit' ? $balance + $paisa : $balance - $paisa;

            if ($newBalance < 0) {
                throw new BusinessException(__('ওয়ালেটে যথেষ্ট ব্যালেন্স নেই। বর্তমান ব্যালেন্স: :amount', ['amount' => Money::format($locked->wallet_balance)]));
            }

            $locked->forceFill(['wallet_balance' => Money::fromPaisa($newBalance)])->save();
            $user->wallet_balance = $locked->wallet_balance;

            return WalletTransaction::create([
                'user_id' => $user->id,
                'type' => $type,
                'amount' => Money::fromPaisa($paisa),
                'balance_after' => Money::fromPaisa($newBalance),
                'reason' => $reason,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
                'created_by' => auth()->id(),
            ]);
        });
    }
}
