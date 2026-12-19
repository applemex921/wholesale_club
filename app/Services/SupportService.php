<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * সাপোর্ট টিকেটের সব কাজ:
 *   open()  → দোকানদার নতুন টিকেট খোলে; টিকেট তার শপের (profile.shop_id) সাথে যুক্ত হয়,
 *             তাই ওই শপের ম্যানেজার আর সুপার অ্যাডমিন দুজনেই দেখে।
 *   reply() → দোকানদার বা স্টাফ উত্তর দেয়; স্ট্যাটাস আর "না পড়া" ফ্ল্যাগ আপডেট হয়।
 */
class SupportService
{
    public function open(User $shopkeeper, array $data): SupportTicket
    {
        return DB::transaction(function () use ($shopkeeper, $data) {
            $ticket = SupportTicket::create([
                'ticket_no' => 'T-' . now()->format('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)),
                'user_id' => $shopkeeper->id,
                'shop_id' => $shopkeeper->profile?->shop_id,
                'subject' => $data['subject'],
                'category' => $data['category'] ?? 'general',
                'priority' => ($data['priority'] ?? 'normal') === 'urgent' ? 'urgent' : 'normal',
                'status' => 'open',
                'staff_unread' => true,
                'user_unread' => false,
                'last_reply_at' => now(),
            ]);
            $ticket->messages()->create(['user_id' => $shopkeeper->id, 'body' => $data['body']]);
            ActivityLogService::log('support.opened', $ticket);

            return $ticket;
        });
    }

    public function reply(SupportTicket $ticket, User $author, string $body): void
    {
        if ($ticket->status === 'closed' && $author->isShopkeeper()) {
            throw new BusinessException(__('এই টিকেট বন্ধ হয়ে গেছে। নতুন টিকেট খুলুন।'));
        }
        DB::transaction(function () use ($ticket, $author, $body) {
            $ticket->messages()->create(['user_id' => $author->id, 'body' => $body]);
            $staff = ! $author->isShopkeeper();
            $ticket->update([
                'status' => $staff ? 'answered' : 'open',
                'staff_unread' => ! $staff,
                'user_unread' => $staff,
                'last_reply_at' => now(),
            ]);
        });
    }

    public function setStatus(SupportTicket $ticket, string $status): void
    {
        if (! in_array($status, ['open', 'answered', 'closed'], true)) {
            throw new BusinessException(__('ভুল স্ট্যাটাস।'));
        }
        $ticket->update(['status' => $status]);
    }
}
