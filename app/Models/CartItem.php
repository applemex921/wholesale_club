<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** দোকানদারের কার্টের আইটেম। */
class CartItem extends Model
{
    protected $fillable = ['user_id', 'product_id', 'qty'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
