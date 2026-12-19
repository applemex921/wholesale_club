<?php

namespace App\Services;

use App\Models\Sequence;
use Illuminate\Support\Facades\DB;

/**
 * রেস-সেফ ক্রমিক নম্বর (PDF v1.1 A6): অর্ডার, ভাউচার, রিসিপ্ট।
 *   next('order')   → ORD-202612-000123
 *   next('voucher') → WC-202612-000045
 *   next('receipt') → RC-202612-000010
 * sequences টেবিলের রো lockForUpdate করে বাড়ানো হয়, তাই একই সময়ে দুটো অর্ডারে একই নম্বর হয় না।
 * মাস বদলালে নম্বর আবার ১ থেকে শুরু।
 */
class SequenceService
{
    public const PREFIX = ['order' => 'ORD', 'voucher' => 'WC', 'receipt' => 'RC', 'ticket' => 'T', 'field' => 'FV', 'withdraw' => 'MW', 'agreement' => 'AG', 'supply' => 'SO', 'payout' => 'SP', 'reward' => 'RW'];

    public function next(string $name): string
    {
        $period = now()->format('Ym');
        $value = DB::transaction(function () use ($name, $period) {
            $row = Sequence::where('name', $name)->where('period', $period)->lockForUpdate()->first();
            if (! $row) {
                try {
                    $row = Sequence::create(['name' => $name, 'period' => $period, 'last_value' => 0]);
                } catch (\Illuminate\Database\QueryException) {
                    // অন্য রিকোয়েস্ট একই মুহূর্তে বানিয়ে ফেলেছে
                }
                $row = Sequence::where('name', $name)->where('period', $period)->lockForUpdate()->firstOrFail();
            }
            $row->increment('last_value');

            return $row->last_value;
        });

        return (self::PREFIX[$name] ?? strtoupper($name)) . '-' . $period . '-' . str_pad((string) $value, 6, '0', STR_PAD_LEFT);
    }
}
