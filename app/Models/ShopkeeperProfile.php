<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** দোকানদারের প্রোফাইল ও ভেরিফিকেশন তথ্য। */
class ShopkeeperProfile extends Model
{
    protected $fillable = [
        'user_id', 'business_name', 'owner_name', 'nid_no', 'trade_license_no', 'address',
        'division_id', 'district_id', 'upazila_id', 'shop_id', 'photo_path', 'nid_photo_path',
        'verification_status', 'rejection_reason', 'manager_recommended', 'credit_limit', 'verified_by', 'verified_at',
        'nid_hash', 'alt_phone', 'guarantor_name', 'guarantor_phone', 'guarantor_relation', 'reference_name', 'reference_phone',
        'shop_photo_path', 'shop_lat', 'shop_lng', 'registered_by', 'terms_accepted_at', 'terms_version',
        'credit_verified_at', 'credit_verified_by', 'profit_rate', 'nid_verified_at', 'nid_back_path',
    ];

    protected $casts = [
        'nid_no' => \App\Casts\SafeEncrypted::class,          // NID ডাটাবেসে এনক্রিপ্ট হয়ে থাকে
        'credit_limit' => 'decimal:2',
        'verified_at' => 'datetime',
        'credit_verified_at' => 'datetime',
        'nid_verified_at' => 'datetime',
        'manager_recommended' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function upazila()
    {
        return $this->belongsTo(Upazila::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function isApproved(): bool
    {
        return $this->verification_status === 'approved';
    }

    /** NID এর শুধু শেষ ৪ ডিজিট দেখাও, বাকিটা মাস্ক (ভাউচার/লিস্টে) */
    public function maskedNid(): string
    {
        $nid = (string) $this->nid_no;
        if (strlen($nid) <= 4) {
            return $nid;
        }

        return str_repeat('*', strlen($nid) - 4) . substr($nid, -4);
    }

    /** NID এর HMAC (APP_KEY দিয়ে) — আসল নম্বর না দেখিয়েই ডুপ্লিকেট ধরা যায় */
    public static function nidHash(?string $nid): ?string
    {
        $nid = preg_replace('/\D/', '', (string) $nid);

        return $nid === '' ? null : hash_hmac('sha256', $nid, (string) config('app.key'));
    }
}
