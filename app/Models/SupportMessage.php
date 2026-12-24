<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** সাপোর্ট টিকেটের একটা মেসেজ (দোকানদার বা স্টাফের)। */
class SupportMessage extends Model
{
    protected $fillable = ['support_ticket_id', 'user_id', 'body'];

    public function ticket()
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }
}
