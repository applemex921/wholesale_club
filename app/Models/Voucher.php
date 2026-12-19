<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ক্রেডিট ভাউচার। একবার তৈরি হলে বদলানো যায় না; নতুন version হয়। */
class Voucher extends Model
{
    protected $fillable = ['voucher_no', 'order_id', 'plan_id', 'version', 'is_current', 'pdf_path', 'hash', 'generated_at', 'supersedes_id', 'void_reason', 'voided_at', 'verify_token', 'kind'];

    public const KINDS = ['invoice' => 'ইনভয়েস', 'agreement' => 'ক্রেডিট এগ্রিমেন্ট'];

    public function isAgreement(): bool
    {
        return $this->kind === 'agreement';
    }

    public function kindLabel(): string
    {
        return __(self::KINDS[$this->kind] ?? $this->kind);
    }

    protected $casts = ['generated_at' => 'datetime', 'is_current' => 'boolean', 'voided_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function plan()
    {
        return $this->belongsTo(InstallmentPlan::class, 'plan_id');
    }
}
