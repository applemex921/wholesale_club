<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Support\Facades\Crypt;

/**
 * 'encrypted' কাস্টের মতোই, কিন্তু APP_KEY বদলে গেলে পুরনো মান পড়তে গিয়ে
 * পেজ ক্র্যাশ (The MAC is invalid) না করে null ফেরত দেয়।
 */
class SafeEncrypted implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes)
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }

    public function set($model, string $key, $value, array $attributes)
    {
        return $value === null || $value === '' ? null : Crypt::encryptString((string) $value);
    }
}
