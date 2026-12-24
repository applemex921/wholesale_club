<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * সাপোর্ট টিকেট। দোকানদার খোলে; তার শপের ম্যানেজার আর সুপার অ্যাডমিন দেখে ও উত্তর দেয়।
 * status: open (নতুন/দোকানদার উত্তর দিয়েছে) → answered (স্টাফ উত্তর দিয়েছে) → closed।
 */
class SupportTicket extends Model
{
    protected $fillable = ['ticket_no', 'user_id', 'shop_id', 'subject', 'category', 'priority', 'status', 'staff_unread', 'user_unread', 'last_reply_at'];

    protected $casts = ['staff_unread' => 'boolean', 'user_unread' => 'boolean', 'last_reply_at' => 'datetime'];

    /** টিকেটের বিষয়ের ধরন (ফর্মের ড্রপডাউন) */
    public const CATEGORIES = [
        'order' => 'অর্ডার',
        'payment' => 'পেমেন্ট',
        'installment' => 'কিস্তি',
        'wallet' => 'ওয়ালেট',
        'product' => 'প্রোডাক্ট',
        'account' => 'অ্যাকাউন্ট',
        'general' => 'অন্যান্য',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function messages()
    {
        return $this->hasMany(SupportMessage::class)->oldest('id');
    }

    /** কোন স্টাফ কোন টিকেট দেখতে পারবে: অ্যাডমিন সব, ম্যানেজার শুধু নিজের শপের */
    public function scopeVisibleTo(Builder $q, User $staff): Builder
    {
        return $staff->isAdmin() ? $q : $q->where('shop_id', $staff->managedShopId() ?? 0);
    }

    public function categoryLabel(): string
    {
        return __(self::CATEGORIES[$this->category] ?? self::CATEGORIES['general']);
    }
}
