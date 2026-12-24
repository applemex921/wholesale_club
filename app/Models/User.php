<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * সব ইউজার (অ্যাডমিন, শপ ম্যানেজার, দোকানদার)।
 * role কলাম দেখে বোঝা যায় কে কোন ধরনের ইউজার।
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_SHOP_MANAGER = 'shop_manager';
    public const ROLE_SHOPKEEPER = 'shopkeeper';
    public const ROLE_ADMIN = 'admin';                 // সুপার অ্যাডমিনের সহকারী: সব কাজ, কিন্তু ফাইন্যান্স/গেটওয়ে সেটিংস নয়
    public const ROLE_FIELD_MANAGER = 'field_manager'; // ফিল্ড অফিসারদের টিম লিডার
    public const ROLE_FIELD_OFFICER = 'field_officer'; // দোকানে গিয়ে ক্রেডিট যাচাই করে (প্রতিটি থানায় একজন: users.upazila_id)
    public const ROLE_ZONAL_MANAGER = 'zonal_manager'; // একটা জেলার প্যানেল চালায় (users.district_id)
    public const ROLE_DELIVERY_MAN = 'delivery_man';   // সাপ্লায়ার থেকে মাল নিয়ে দোকানদারকে পৌঁছে দেয়
    public const ROLE_SUPPLIER = 'supplier';           // মাল সরবরাহকারী (আমাদের নিজস্ব দোকান), নিজের প্যানেল

    /** স্টাফ প্যানেলে (/admin) লগইন করতে পারে এমন রোল */
    public const STAFF_ROLES = ['super_admin', 'admin', 'shop_manager', 'field_manager', 'field_officer', 'zonal_manager', 'delivery_man', 'supplier'];

    /** Phase 1: সব ডাটা বাংলাদেশের (countries.id = 1) */
    protected $attributes = ['country_id' => 1];

    protected $fillable = [
        'country_id', 'role', 'supervisor_id', 'field_area', 'district_id', 'upazila_id', 'name', 'phone', 'email', 'password', 'status', 'locale', 'phone_verified_at', 'last_login_at', 'failed_login_count', 'locked_until', 'account_type',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'app_seen_at' => 'datetime',
            'locked_until' => 'datetime',
            'password' => 'hashed',
            'wallet_balance' => 'decimal:2',
            'commission_rate' => 'decimal:3',
            'reward_balance' => 'decimal:2',
        ];
    }

    // ---------- রোল চেক ----------
    /** শুধু মালিক (সুপার অ্যাডমিন): ফাইন্যান্সিয়াল সেটিংস, পেমেন্ট গেটওয়ে, অ্যাডমিন তৈরি */
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    /** সুপার অ্যাডমিন বা অ্যাডমিন: সব শপের ডাটা দেখা ও দৈনন্দিন সব কাজ */
    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN], true);
    }

    public function isFieldManager(): bool
    {
        return $this->role === self::ROLE_FIELD_MANAGER;
    }

    public function isFieldOfficer(): bool
    {
        return $this->role === self::ROLE_FIELD_OFFICER;
    }

    public function isFieldStaff(): bool
    {
        return $this->isFieldManager() || $this->isFieldOfficer();
    }

    /** রোলের দেখানোর নাম */
    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => __('সুপার অ্যাডমিন'),
            self::ROLE_ADMIN => __('অ্যাডমিন'),
            self::ROLE_SHOP_MANAGER => __('শপ ম্যানেজার'),
            self::ROLE_FIELD_MANAGER => __('ফিল্ড ম্যানেজার'),
            self::ROLE_FIELD_OFFICER => __('ফিল্ড অফিসার'),
            self::ROLE_ZONAL_MANAGER => __('জোনাল ম্যানেজার'),
            self::ROLE_DELIVERY_MAN => __('ডেলিভারি ম্যান'),
            self::ROLE_SUPPLIER => __('সাপ্লায়ার'),
            default => __('দোকানদার'),
        };
    }

    public function isShopManager(): bool
    {
        return $this->role === self::ROLE_SHOP_MANAGER;
    }

    public function isShopkeeper(): bool
    {
        return $this->role === self::ROLE_SHOPKEEPER;
    }

    /** v6.0: সাধারণ কাস্টমার (role = shopkeeper, account_type = customer) — দোকানদারের মতোই কেনে, দাম/প্রোডাক্ট/ক্রেডিট সেটিং আলাদা */
    public function isCustomer(): bool
    {
        return $this->isShopkeeper() && $this->account_type === \App\Support\Buyer::CUSTOMER;
    }

    /** "দোকানদার" / "সাধারণ কাস্টমার" */
    public function accountTypeLabel(): string
    {
        return \App\Support\Buyer::label($this->account_type);
    }

    public function kycRequests()
    {
        return $this->hasMany(KycRequest::class);
    }

    public function isZonalManager(): bool
    {
        return $this->role === self::ROLE_ZONAL_MANAGER;
    }

    public function isDeliveryMan(): bool
    {
        return $this->role === self::ROLE_DELIVERY_MAN;
    }

    public function isSupplier(): bool
    {
        return $this->role === self::ROLE_SUPPLIER;
    }

    /** লগইনের পর কোন ড্যাশবোর্ডে যাবে */
    public function homeRoute(): string
    {
        return match (true) {
            $this->isShopkeeper() => 'dashboard',
            $this->isFieldStaff() => 'admin.field.dashboard',
            $this->isZonalManager() => 'admin.zone.dashboard',
            $this->isDeliveryMan() => 'admin.delivery.dashboard',
            $this->isSupplier() => 'admin.supplier.dashboard',
            default => 'admin.dashboard',
        };
    }

    /** ডেলিভারি ম্যান হলে তার দায়িত্বের অর্ডার */
    public function deliveries()
    {
        return $this->hasMany(Order::class, 'delivery_man_id');
    }

    /** সাপ্লায়ার হলে তার সাপ্লায়ার প্রোফাইল */
    public function supplier()
    {
        return $this->hasOne(Supplier::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function upazila()
    {
        return $this->belongsTo(Upazila::class);
    }

    public function rewardTransactions()
    {
        return $this->hasMany(RewardTransaction::class);
    }

    // ---------- রিলেশন ----------
    /** ফিল্ড অফিসারের ফিল্ড ম্যানেজার */
    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    /** ফিল্ড অফিসারকে দেওয়া যাচাইগুলো */
    public function assignedVerifications()
    {
        return $this->hasMany(FieldVerification::class, 'officer_id');
    }

    /** দোকানদারের ক্রেডিট যাচাইগুলো */
    public function fieldVerifications()
    {
        return $this->hasMany(FieldVerification::class, 'shopkeeper_id');
    }

    /** ফিল্ড ম্যানেজারের অধীনের অফিসাররা */
    public function officers()
    {
        return $this->hasMany(User::class, 'supervisor_id')->where('role', self::ROLE_FIELD_OFFICER);
    }

    public function profile()
    {
        return $this->hasOne(ShopkeeperProfile::class);
    }

    /** শপ ম্যানেজার হলে তার শপ */
    public function managedShop()
    {
        return $this->hasOne(Shop::class, 'manager_user_id');
    }

    public function creditAccount()
    {
        return $this->hasOne(CreditAccount::class);
    }

    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function creditTransactions()
    {
        return $this->hasMany(CreditTransaction::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'shopkeeper_id');
    }

    public function installmentPlans()
    {
        return $this->hasMany(InstallmentPlan::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    /** শপ ম্যানেজার হলে তার শপের id, নাহলে null */
    public function managedShopId(): ?int
    {
        return $this->isShopManager() ? $this->managedShop?->id : null;
    }

    public function paymentRequests()
    {
        return $this->hasMany(PaymentRequest::class);
    }
}
