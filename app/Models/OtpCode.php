<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpCode extends Model
{
    protected $fillable = ['phone', 'purpose', 'code_hash', 'attempts', 'expires_at', 'used_at', 'ip'];

    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];
}
