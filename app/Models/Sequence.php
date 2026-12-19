<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** SequenceService এর কাউন্টার রো */
class Sequence extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'period', 'last_value'];
}
