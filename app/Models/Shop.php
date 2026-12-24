<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** এলাকাভিত্তিক শপ। প্রতিটি শপ একটি উপজেলার, একজন ম্যানেজার থাকে। */
class Shop extends Model
{
    use SoftDeletes;

    /** Phase 1: সব ডাটা বাংলাদেশের (countries.id = 1) */
    protected $attributes = ['country_id' => 1];

    protected $fillable = ['country_id', 'upazila_id', 'name', 'address', 'phone', 'manager_user_id', 'is_default', 'status'];

    protected $casts = ['is_default' => 'boolean'];

    public function upazila()
    {
        return $this->belongsTo(Upazila::class);
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_user_id')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function stocks()
    {
        return $this->hasMany(ShopStock::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function shopkeepers()
    {
        return $this->hasMany(ShopkeeperProfile::class);
    }
}
