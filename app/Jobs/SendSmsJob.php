<?php

namespace App\Jobs;

use App\Models\SmsLog;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** কিউ থেকে একটা SMS পাঠায় এবং sms_logs আপডেট করে। ব্যর্থ হলে ৩ বার চেষ্টা। */
class SendSmsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** ব্যর্থ হলে ১, ৫, ১৫ মিনিট পরে আবার চেষ্টা (PDF v1.1 6.8 A) */
    public array $backoff = [60, 300, 900];

    public function __construct(public int $smsLogId)
    {
    }

    public function handle(SmsService $sms): void
    {
        $log = SmsLog::find($this->smsLogId);
        if (! $log || $log->status === 'sent') {
            return;
        }
        try {
            [$ok, $response] = $sms->driver()->send($log->phone, $log->message);
        } catch (Throwable $e) {
            [$ok, $response] = [false, $e->getMessage()];
        }
        $log->update([
            'status' => $ok ? 'sent' : 'failed',
            'provider_response' => mb_substr((string) $response, 0, 2000),
            'sent_at' => $ok ? now() : null,
            'attempts' => $log->attempts + 1,
        ]);
        // কিউতে থাকলে ব্যর্থ SMS আবার চেষ্টা হবে; SMS ব্যর্থ হলেও মূল লেনদেন কখনো আটকায় না
        if (! $ok && $this->job && $this->attempts() < $this->tries) {
            $this->release($this->backoff[$this->attempts() - 1] ?? 900);
        }
    }
}
