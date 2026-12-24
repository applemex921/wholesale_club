<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** সফল/ব্যর্থ সব লগইন (PDF v1.1 A15) */
class LoginLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'phone', 'guard', 'ip', 'user_agent', 'success'];

    protected $casts = ['success' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public static function record(?User $user, ?string $phone, string $guard, bool $success): void
    {
        static::create([
            'user_id' => $user?->id,
            'phone' => $phone,
            'guard' => $guard,
            'ip' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 250),
            'success' => $success,
        ]);
    }
}
