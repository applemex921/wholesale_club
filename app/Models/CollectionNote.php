<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** বকেয়া আদায়ের ফলো-আপ নোট (কল/ভিজিট/প্রতিশ্রুতির তারিখ) — PDF v1.1 B5 */
class CollectionNote extends Model
{
    public const OUTCOMES = ['called' => 'কল করা হয়েছে', 'visited' => 'ভিজিট করা হয়েছে', 'promised' => 'টাকা দেওয়ার প্রতিশ্রুতি', 'unreachable' => 'যোগাযোগ করা যায়নি'];

    protected $fillable = ['user_id', 'plan_id', 'note', 'promised_date', 'outcome', 'created_by'];

    protected $casts = ['promised_date' => 'date'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }
}
