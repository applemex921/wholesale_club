<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** প্রোডাক্ট ক্যাটাগরি। parent_id থাকলে সেটা সাব-ক্যাটাগরি। */
class Category extends Model
{
    use SoftDeletes;

    /** Phase 1: সব ডাটা বাংলাদেশের (countries.id = 1) */
    protected $attributes = ['country_id' => 1];

    protected $fillable = ['country_id', 'name', 'slug', 'icon', 'color', 'parent_id', 'status'];

    /** আইকন/রং সেট না থাকলে নাম দেখে আন্দাজ (ক্যাটাগরি ফর্ম থেকে বদলানো যায়) */
    public const ICONS = ['wheat', 'droplet', 'milk', 'flame', 'cup-soda', 'cookie', 'spray-can', 'sparkles', 'bean', 'candy',
        'soup', 'sandwich', 'egg', 'apple', 'coffee', 'shirt', 'baby', 'bath', 'brush-cleaning', 'package', 'boxes', 'gift', 'tags'];

    public const COLORS = ['blue', 'green', 'amber', 'violet', 'cyan', 'orange', 'red', 'indigo', 'pink', 'teal'];

    public function iconName(): string
    {
        if ($this->icon) {
            return $this->icon;
        }
        $n = mb_strtolower($this->name . ' ' . $this->slug);
        $guess = [
            'চাল' => 'wheat', 'rice' => 'wheat', 'ডাল' => 'bean', 'আটা' => 'wheat', 'তেল' => 'droplet', 'oil' => 'droplet',
            'দুধ' => 'milk', 'milk' => 'milk', 'মসলা' => 'flame', 'spice' => 'flame', 'পানীয়' => 'cup-soda', 'drink' => 'cup-soda',
            'বিস্কুট' => 'cookie', 'snack' => 'cookie', 'সাবান' => 'spray-can', 'care' => 'sparkles', 'পার্সোনাল' => 'sparkles',
            'grocery' => 'shopping-bag', 'মুদি' => 'shopping-bag', 'clean' => 'brush-cleaning', 'baby' => 'baby',
        ];
        foreach ($guess as $k => $icon) {
            if (str_contains($n, $k)) {
                return $icon;
            }
        }

        return 'package';
    }

    public function colorName(): string
    {
        return $this->color ?: self::COLORS[$this->id % count(self::COLORS)];
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
