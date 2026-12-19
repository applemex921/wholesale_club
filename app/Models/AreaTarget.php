<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** একটা ব্যানার/অফার/কুপন/নোটিশ/প্রোডাক্ট কোন জেলা, থানা বা শপের জন্য (HasAreaTargets দেখুন)। */
class AreaTarget extends Model
{
    protected $fillable = ['district_id', 'upazila_id', 'shop_id'];

    public function targetable()
    {
        return $this->morphTo();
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
}
