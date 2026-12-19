<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** প্রোডাক্টের ছবি (একটা প্রোডাক্টে যত খুশি; sort ছোট = আগে) */
class ProductImage extends Model
{
    protected $fillable = ['product_id', 'path', 'sort'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
