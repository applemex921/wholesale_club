<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** স্টকের প্রতিটি পরিবর্তনের লগ। */
class StockMovement extends Model
{
    protected $fillable = ['shop_stock_id', 'type', 'qty', 'balance_after', 'reference_type', 'reference_id', 'note', 'created_by', 'unit_cost', 'supplier', 'invoice_no'];

    protected $casts = ['unit_cost' => 'decimal:2'];

    public function shopStock()
    {
        return $this->belongsTo(ShopStock::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }
}
