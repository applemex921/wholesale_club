<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** অর্ডার। স্ট্যাটাস বদলানো/ক্যানসেল শুধু OrderService দিয়ে। */
class Order extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];

    /** কোন স্ট্যাটাস থেকে কোন স্ট্যাটাসে যাওয়া যাবে */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'delivered', 'cancelled'],
        'shipped' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    /** Phase 1: সব ডাটা বাংলাদেশের (countries.id = 1) */
    protected $attributes = ['country_id' => 1];

    protected $fillable = [
        'order_no', 'country_id', 'shopkeeper_id', 'shop_id', 'payment_type', 'payment_status', 'subtotal',
        'service_charge', 'total', 'status', 'address_snapshot', 'photo_path', 'signature_path', 'terms_accepted_at',
        'placed_at', 'confirmed_at', 'processing_at', 'delivered_at', 'cancelled_at', 'cancel_reason',
        'discount', 'coupon_id', 'coupon_code', 'down_payment', 'note', 'payment_expires_at', 'cancelled_by', 'placed_by',
        'consent_at', 'consent_ip', 'consent_user_agent', 'terms_version', 'photo_hash', 'signature_hash',
        'delivery_otp_hash', 'delivery_otp_sent_at', 'delivery_otp_verified_at', 'delivery_override_reason',
        'delivery_charge', 'cashback_amount', 'expected_delivery_at', 'shipped_at', 'courier_name', 'tracking_no', 'client_key',
        'delivery_man_id', 'assigned_at', 'picked_up_at', 'delivery_note',
        'is_fake', 'fake_reason', 'fake_marked_by', 'fake_marked_at', // v6.1
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'service_charge' => 'decimal:2',
        'total' => 'decimal:2',
        'discount' => 'decimal:2',
        'down_payment' => 'decimal:2',
        'payment_expires_at' => 'datetime',
        'consent_at' => 'datetime',
        'delivery_otp_sent_at' => 'datetime',
        'delivery_otp_verified_at' => 'datetime',
        'is_fake' => 'boolean',
        'fake_marked_at' => 'datetime',
        'address_snapshot' => 'array',
        'terms_accepted_at' => 'datetime',
        'placed_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'processing_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'shipped_at' => 'datetime',
        'expected_delivery_at' => 'datetime',
        'delivery_charge' => 'decimal:2',
        'cashback_amount' => 'decimal:2',
        'assigned_at' => 'datetime',
        'picked_up_at' => 'datetime',
    ];

    public function shopkeeper()
    {
        return $this->belongsTo(User::class, 'shopkeeper_id')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function plan()
    {
        return $this->hasOne(InstallmentPlan::class);
    }

    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    /** বর্তমান ইনভয়েস (সব অর্ডারের) */
    public function currentVoucher()
    {
        return $this->hasOne(Voucher::class)->where('is_current', true)->where('kind', 'invoice');
    }

    /** বর্তমান ক্রেডিট এগ্রিমেন্ট (শুধু ক্রেডিট অর্ডারের; সেলফি + সিগনেচার) */
    public function currentAgreement()
    {
        return $this->hasOne(Voucher::class)->where('is_current', true)->where('kind', 'agreement');
    }

    /** ডেলিভারি ম্যান */
    public function deliveryMan()
    {
        return $this->belongsTo(User::class, 'delivery_man_id')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    /** এই অর্ডারের জন্য সাপ্লায়ারদের কাছে যাওয়া সাপ্লাই অর্ডার */
    public function supplyOrders()
    {
        return $this->hasMany(SupplyOrder::class);
    }

    public function histories()
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function paymentRequests()
    {
        return $this->hasMany(PaymentRequest::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function cashbackAward()
    {
        return $this->hasOne(CashbackAward::class);
    }

    /** v6.1: ডেলিভারির পূর্ণ ঠিকানা এক লাইনে — বাসা নং, এলাকা/পাড়া, উপজেলা, জেলা (পুরনো অর্ডারে যা আছে তাই) */
    public function deliveryAddress(): string
    {
        $a = (array) $this->address_snapshot;
        $parts = [$a['house_no'] ?? null, $a['address'] ?? null, $a['upazila'] ?? null, $a['district'] ?? null];

        return implode(', ', array_filter(array_map(fn ($v) => trim((string) $v), $parts), fn ($v) => $v !== ''));
    }

    public function addressNote(): ?string
    {
        return ((array) $this->address_snapshot)['address_note'] ?? null ?: null;
    }

    /**
     * দোকানদারকে মোট কত দিতে হবে।
     * ক্যাশ/ওয়ালেট/অনলাইন: total (ছাড়ের পরে + সার্ভিস চার্জ + ডেলিভারি চার্জ)
     * ক্রেডিট: total + কিস্তি প্ল্যানের সার্ভিস চার্জ
     */
    public function payable(): string
    {
        return $this->payment_type === 'credit'
            ? \App\Support\Money::add($this->total, $this->service_charge)
            : (string) $this->total;
    }

    /** পেমেন্ট মেথডের দেখানোর নাম */
    public function paymentMethodLabel(): string
    {
        $gw = $this->payments->firstWhere('status', 'success');

        return match ($this->payment_type) {
            'wallet' => __('মেইন ব্যালেন্স (ওয়ালেট)'),
            'reward' => __('রিওয়ার্ড ব্যালেন্স'),
            'credit' => __('ক্রেডিট (কিস্তি)'),
            'manual' => __('ম্যানুয়াল পেমেন্ট (TrxID)'),
            default => __('অনলাইন পেমেন্ট') . ($gw ? ' · ' . \App\Support\GatewayCatalog::label($gw->gateway, $gw->card_gateway_id) : ''),
        };
    }

    /** ডেলিভারি স্ট্যাটাস (ভাউচারের জন্য) */
    public function deliveryStatus(): string
    {
        return match ($this->status) {
            'delivered' => __('ডেলিভারি হয়েছে'),
            'shipped' => __('পথে আছে (Shipped)'),
            'cancelled' => __('বাতিল'),
            default => __('ডেলিভারি বাকি'),
        };
    }

    public function placedBy()
    {
        return $this->belongsTo(User::class, 'placed_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, ['awaiting_payment', 'pending', 'confirmed', 'processing'], true);
    }
}
