<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

/**
 * সাপ্লায়ার (v5.0) — থানা/জেলা পর্যায়ে আমাদের নিজস্ব দোকান বা পার্টনার।
 * লগইন: users.role = supplier, suppliers.user_id দিয়ে যুক্ত।
 *
 * টাকার হিসাব:
 *   unsettled  = ডেলিভারি হয়েছে কিন্তু এখনো কোনো পেআউটে যায়নি (প্রতিদিন supplier:settle এটা পেন্ডিং পেআউট বানায়)
 *   pending    = পেআউট তৈরি হয়েছে, অ্যাডমিন এখনো টাকা পাঠায়নি
 *   paid       = অ্যাডমিন টাকা পাঠিয়ে TrxID দিয়ে কমপ্লিট করেছে
 */
class Supplier extends Model
{
    protected $fillable = ['user_id', 'business_name', 'district_id', 'upazila_id', 'shop_id', 'address', 'status'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function upazila()
    {
        return $this->belongsTo(Upazila::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function accounts()
    {
        return $this->hasMany(SupplierAccount::class)->orderByDesc('is_default')->orderBy('id');
    }

    public function defaultAccount()
    {
        return $this->hasOne(SupplierAccount::class)->where('is_default', true);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function supplyOrders()
    {
        return $this->hasMany(SupplyOrder::class);
    }

    public function payouts()
    {
        return $this->hasMany(SupplierPayout::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** ডেলিভারি হয়েছে কিন্তু এখনো পেআউটে যায়নি */
    public function unsettled(): string
    {
        return Money::fromPaisa((int) round((float) $this->supplyOrders()->where('status', 'delivered')->whereNull('payout_id')->sum('amount') * 100));
    }

    public function pendingPayout(): string
    {
        return Money::fromPaisa((int) round((float) $this->payouts()->where('status', 'pending')->sum('amount') * 100));
    }

    public function paidTotal(): string
    {
        return Money::fromPaisa((int) round((float) $this->payouts()->where('status', 'paid')->sum('amount') * 100));
    }

    public function areaName(): string
    {
        return collect([$this->upazila?->label, $this->district?->label])->filter()->implode(', ');
    }
}
