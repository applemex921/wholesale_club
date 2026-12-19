<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** একটি শপে একটি প্রোডাক্টের স্টক। পরিবর্তন শুধু StockService দিয়ে। */
class ShopStock extends Model
{
    protected $fillable = ['shop_id', 'product_id', 'quantity', 'reserved_qty', 'low_stock_threshold'];

    /** বিক্রির জন্য উপলব্ধ = মোট − রিজার্ভ */
    public function available(): int
    {
        return max(0, (int) $this->quantity - (int) $this->reserved_qty);
    }

    public function isLow(): bool
    {
        return $this->available() <= \App\Services\StockService::threshold($this);
    }

    public function scopeAvailable($q)
    {
        return $q->whereColumn('quantity', '>', 'reserved_qty');
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
