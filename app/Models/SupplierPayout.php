<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * সাপ্লায়ারের টাকা ট্রান্সফার।
 *   source daily   = প্রতিদিনের হিসাব (supplier:settle) থেকে অটো তৈরি
 *   source request = সাপ্লায়ার নিজে উইথড্র চেয়েছে
 *   status pending (ট্রান্সফার পেন্ডিং) → paid (অ্যাডমিন টাকা পাঠিয়ে TrxID দিয়েছে = কমপ্লিট) / rejected
 */
class SupplierPayout extends Model
{
    public const STATUSES = ['pending' => 'ট্রান্সফার পেন্ডিং', 'paid' => 'কমপ্লিট', 'rejected' => 'বাতিল'];

    protected $fillable = ['payout_no', 'supplier_id', 'amount', 'source', 'period_date', 'status', 'supplier_account_id', 'account_snapshot', 'trx_id', 'admin_note', 'processed_by', 'processed_at'];

    protected $casts = ['amount' => 'decimal:2', 'period_date' => 'date', 'account_snapshot' => 'array', 'processed_at' => 'datetime'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function account()
    {
        return $this->belongsTo(SupplierAccount::class, 'supplier_account_id');
    }

    public function supplyOrders()
    {
        return $this->hasMany(SupplyOrder::class, 'payout_id');
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    public function accountText(): string
    {
        $a = $this->account_snapshot ?: [];
        if (! $a) {
            return '—';
        }

        return __(SupplierAccount::TYPES[$a['type'] ?? ''] ?? ($a['type'] ?? '')) . ' · ' . ($a['account_name'] ?? '') . ' · ' . ($a['account_no'] ?? '')
            . (! empty($a['bank_name']) ? ' · ' . $a['bank_name'] . (! empty($a['branch']) ? ' (' . $a['branch'] . ')' : '') : '');
    }
}
