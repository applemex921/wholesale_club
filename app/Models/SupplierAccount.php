<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** সাপ্লায়ারের টাকা নেওয়ার অ্যাকাউন্ট: ব্যাংক / বিকাশ / নগদ / রকেট */
class SupplierAccount extends Model
{
    public const TYPES = ['bank' => 'ব্যাংক', 'bkash' => 'বিকাশ', 'nagad' => 'নগদ', 'rocket' => 'রকেট'];

    protected $fillable = ['supplier_id', 'type', 'account_name', 'account_no', 'bank_name', 'branch', 'routing_no', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type);
    }

    /** পেআউটে কপি রাখার জন্য (পরে অ্যাকাউন্ট বদলালেও পুরনো পেমেন্টে আগেরটা থাকবে) */
    public function snapshot(): array
    {
        return $this->only(['type', 'account_name', 'account_no', 'bank_name', 'branch', 'routing_no']);
    }

    public function label(): string
    {
        return $this->typeLabel() . ' · ' . $this->account_no . ($this->bank_name ? ' (' . $this->bank_name . ')' : '');
    }
}
