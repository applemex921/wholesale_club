<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** পেমেন্ট গেটওয়ের প্রতিটি IPN/কলব্যাক হিট (বৈধ-অবৈধ সব) — ডিবাগ ও বিরোধ নিষ্পত্তির জন্য */
class IpnLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['gateway', 'tran_id', 'payload', 'ip', 'validation_result', 'processed', 'error'];

    protected $casts = ['payload' => 'array', 'processed' => 'boolean'];
}
