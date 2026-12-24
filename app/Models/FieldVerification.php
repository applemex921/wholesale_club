<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * দোকানদারের ক্রেডিট যাচাই (ফিল্ড অফিসার দোকানে গিয়ে দেখে)।
 * ধাপ: requested → assigned → submitted → reviewed (ফিল্ড ম্যানেজার) → approved / rejected (অ্যাডমিন)
 * returned = অফিসারকে আবার ভিজিটে পাঠানো হয়েছে।
 * সব ধাপ বদলানো শুধু App\Services\FieldVerificationService দিয়ে।
 */
class FieldVerification extends Model
{
    public const STATUSES = ['requested', 'assigned', 'returned', 'submitted', 'reviewed', 'approved', 'rejected'];

    /** এখনো চলমান (নতুন আবেদন নেওয়া যাবে না) */
    public const OPEN = ['requested', 'assigned', 'returned', 'submitted', 'reviewed'];

    protected $fillable = [
        'ref_no', 'shopkeeper_id', 'officer_id', 'assigned_by', 'status', 'source', 'requested_limit', 'recommended_limit',
        'approved_limit', 'due_date', 'instructions', 'return_note', 'reviewed_by', 'reviewed_at', 'review_note',
        'decided_by', 'decided_at', 'decision_note', 'assigned_at', 'submitted_at',
    ];

    protected $casts = [
        'requested_limit' => 'decimal:2',
        'recommended_limit' => 'decimal:2',
        'approved_limit' => 'decimal:2',
        'due_date' => 'date',
        'reviewed_at' => 'datetime',
        'decided_at' => 'datetime',
        'assigned_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function shopkeeper()
    {
        return $this->belongsTo(User::class, 'shopkeeper_id')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function officer()
    {
        return $this->belongsTo(User::class, 'officer_id')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function visits()
    {
        return $this->hasMany(FieldVisit::class)->latest('visited_at');
    }

    public function latestVisit()
    {
        return $this->hasOne(FieldVisit::class)->latestOfMany('visited_at');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    /** এই ইউজার কোন যাচাইগুলো দেখতে পারবে (অফিসার: নিজের, ফিল্ড ম্যানেজার: নিজের টিমের, অ্যাডমিন: সব) */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isFieldOfficer()) {
            return $query->where('officer_id', $user->id);
        }
        if ($user->isFieldManager()) {
            $ids = $user->officers()->pluck('id');

            return $query->where(fn ($q) => $q->whereIn('officer_id', $ids)->orWhereNull('officer_id')->orWhere('assigned_by', $user->id));
        }
        if ($user->isShopManager()) {
            return $query->whereHas('shopkeeper.profile', fn ($q) => $q->where('shop_id', $user->managedShopId()));
        }

        return $query;
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'approved' => 'green',
            'rejected' => 'red',
            'submitted', 'reviewed' => 'violet',
            'returned' => 'amber',
            'assigned' => 'blue',
            default => 'slate',
        };
    }
}
