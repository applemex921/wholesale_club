<?php

namespace App\Services\Sms;

/**
 * সব SMS প্রোভাইডারের জন্য কমন ইন্টারফেস। নতুন প্রোভাইডার যোগ করতে
 * এই ইন্টারফেস implement করে একটা ক্লাস বানাও এবং SmsService::driver() এ যোগ করো।
 */
interface SmsDriver
{
    /** @return array{0:bool,1:string} [সফল কিনা, প্রোভাইডারের রেসপন্স] */
    public function send(string $phone, string $message): array;
}
