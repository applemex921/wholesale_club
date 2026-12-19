<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** উপজেলা/থানা (৪৯৫টি)। শপ এলাকা নির্ধারণ হয় উপজেলা দিয়ে। */
class Upazila extends Model
{
    use \App\Models\Concerns\HasLocalName;

    protected $fillable = ['id', 'district_id', 'name', 'name_bn'];

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function shops()
    {
        return $this->hasMany(Shop::class);
    }

    /** "উপজেলা, জেলা" আকারে পুরো নাম */
    public function getFullNameBnAttribute(): string
    {
        return $this->name_bn . ', ' . ($this->district?->name_bn ?? '');
    }
}
