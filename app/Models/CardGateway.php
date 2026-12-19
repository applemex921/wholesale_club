<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * ব্যাংকের কার্ড পেমেন্ট গেটওয়ে (Mastercard Payment Gateway Services — MPGS / Hosted Checkout)।
 * বাংলাদেশের অনেক ব্যাংক (যেমন EBL, City, BRAC, Prime, MTB) মার্চেন্টকে এই গেটওয়ের
 * Merchant ID + API Password + Gateway URL দেয়। সুপার অ্যাডমিন যত খুশি ব্যাংক যোগ করতে পারেন।
 */
class CardGateway extends Model
{
    protected $fillable = ['bank_name', 'display_name', 'provider', 'base_url', 'merchant_id', 'api_password', 'api_version', 'operation', 'merchant_name', 'logo_path', 'is_active', 'sort', 'fee_percent', 'fee_fixed', 'min_amount', 'max_amount'];

    protected $casts = ['api_password' => \App\Casts\SafeEncrypted::class, 'is_active' => 'boolean'];

    protected $hidden = ['api_password'];

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    public function label(): string
    {
        return $this->display_name ?: __('কার্ড') . ' (' . $this->bank_name . ')';
    }

    public function logoUrl(): string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : asset('images/pay/card.svg');
    }

    /** গেটওয়ে URL থেকে API base (শেষের / বাদ) */
    public function apiBase(): string
    {
        return rtrim($this->base_url, '/') . '/api/rest/version/' . (int) $this->api_version . '/merchant/' . rawurlencode($this->merchant_id);
    }
}
