<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * দেশ। Phase 1-এ ডাটা শুধু BD (id=1)-এর, কিন্তু লগইনে দেশ বাছাই করলে
 * ওই দেশের locale (bn/en/hi) অনুযায়ী সাইটের ভাষা বদলায়।
 */
class Country extends Model
{
    protected $fillable = ['name', 'name_local', 'code', 'currency_code', 'currency_symbol', 'locale', 'flag', 'dial_code', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function divisions()
    {
        return $this->hasMany(Division::class);
    }
}
