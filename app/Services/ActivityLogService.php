<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * অ্যাডমিন অ্যাকশনের অডিট লগ লেখে (activity_logs টেবিলে)।
 * উদাহরণ: ActivityLogService::log('credit_limit.updated', $profile, ['limit'=>0], ['limit'=>5000]);
 */
class ActivityLogService
{
    public static function log(string $action, ?Model $subject = null, array $old = [], array $new = []): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
