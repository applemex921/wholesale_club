<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * v6.0: ক্রেডিট/কিস্তি চালুর আগে NID যাচাই। দোকানদার/সাধারণ কাস্টমার NID নম্বর + ছবি জমা দেয় → অ্যাডমিন অনুমোদন দেয়।
 * status: pending → approved / rejected। সার্ভিস: App\Services\KycService
 */
class KycRequest extends Model
{
    protected $fillable = ['user_id', 'nid_no', 'nid_hash', 'nid_front_path', 'nid_back_path', 'selfie_path', 'requested_limit', 'status', 'approved_limit', 'decided_by', 'decided_at', 'note'];

    protected $casts = ['nid_no' => \App\Casts\SafeEncrypted::class, 'requested_limit' => 'decimal:2', 'approved_limit' => 'decimal:2', 'decided_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
