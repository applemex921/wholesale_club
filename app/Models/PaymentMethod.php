<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ম্যানুয়াল পেমেন্টের অ্যাকাউন্ট (সুপার অ্যাডমিন যত খুশি যোগ করেন):
 *   kind=mobile → বিকাশ / নগদ / রকেট / উপায় নম্বর (Send Money / Payment)
 *   kind=bank   → ব্যাংক অ্যাকাউন্ট / কার্ড (ডাচ-বাংলা, সিটি ইত্যাদি)
 * দোকানদার টাকা পাঠিয়ে TrxID (আর দরকার হলে স্ক্রিনশট/PDF) জমা দেয়, অ্যাডমিন যাচাই করে অ্যাপ্রুভ করেন।
 */
class PaymentMethod extends Model
{
    public const PROVIDERS = [
        'bkash' => ['বিকাশ', '#e2136e'],
        'nagad' => ['নগদ', '#f7941d'],
        'rocket' => ['রকেট', '#8c3494'],
        'upay' => ['উপায়', '#0a4ea2'],
        'bank' => ['ব্যাংক ট্রান্সফার', '#0f766e'],
        'card' => ['কার্ড', '#1d4ed8'],
        'other' => ['অন্যান্য', '#475569'],
    ];

    protected $fillable = ['kind', 'provider', 'name', 'account_name', 'account_number', 'account_type', 'bank_name', 'branch', 'routing_no',
        'logo_path', 'image_path', 'instructions', 'require_proof', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'require_proof' => 'boolean'];

    public function requests()
    {
        return $this->hasMany(PaymentRequest::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    public function providerLabel(): string
    {
        return self::PROVIDERS[$this->provider][0] ?? $this->provider;
    }

    public function color(): string
    {
        return self::PROVIDERS[$this->provider][1] ?? '#475569';
    }

    public function logoUrl(): ?string
    {
        if ($this->logo_path) {
            return asset('storage/' . $this->logo_path);
        }
        $file = 'images/pay/' . $this->provider . '.svg';

        return file_exists(public_path($file)) ? asset($file) : null;
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }
}
