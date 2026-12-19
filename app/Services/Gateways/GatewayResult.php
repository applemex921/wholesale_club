<?php

namespace App\Services\Gateways;

/**
 * গেটওয়ের সার্ভার থেকে যাচাই করা ফলাফল (ব্রাউজারের কথায় নয়)।
 *   status: success / failed / cancelled / pending (এখনো নিশ্চিত না — পরে reconcile আবার দেখবে)
 */
class GatewayResult
{
    public function __construct(
        public string $status,
        public ?string $amount = null,
        public ?string $trxId = null,
        public array $raw = [],
        public ?string $orderRef = null,
    ) {
    }

    public static function pending(array $raw = []): self
    {
        return new self('pending', raw: $raw);
    }
}
