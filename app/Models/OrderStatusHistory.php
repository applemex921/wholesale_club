<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** অর্ডারের প্রতিটি স্ট্যাটাস বদলের অডিট ও টাইমলাইন (PDF v1.1 A6) */
class OrderStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['order_id', 'from_status', 'to_status', 'changed_by', 'note'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
