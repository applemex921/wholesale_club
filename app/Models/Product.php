<?php

namespace App\Models;

use App\Models\Concerns\HasAreaTargets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/** প্রোডাক্ট। দাম সব দোকানদারের জন্য এক (ক্রেডিটেও একই দাম); v6.0: সাধারণ কাস্টমারের দাম আলাদা হতে পারে (customer_price)। */
class Product extends Model
{
    use HasAreaTargets;

    use SoftDeletes;

    /** Phase 1: সব ডাটা বাংলাদেশের (countries.id = 1) */
    protected $attributes = ['country_id' => 1];

    protected $fillable = ['country_id', 'category_id', 'name', 'sku', 'description', 'image', 'price', 'compare_price', 'discount_percent', 'unit', 'min_order_qty', 'qty_step', 'status', 'delivery_days_cash', 'delivery_days_credit', 'created_by', 'shop_id', 'cost_price', 'supplier_id', 'supplier_price', 'area_scope', 'audience', 'customer_price', 'shop_price', 'img_w', 'img_h', 'img_fit'];

    protected $casts = ['price' => 'decimal:2', 'compare_price' => 'decimal:2', 'discount_percent' => 'decimal:2', 'cost_price' => 'decimal:2', 'supplier_price' => 'decimal:2', 'customer_price' => 'decimal:2', 'shop_price' => 'decimal:2'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function stocks()
    {
        return $this->hasMany(ShopStock::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort')->orderBy('id');
    }

    /** মূল ছবি (প্রথম ছবি; পুরনো products.image কলামও চলে) */
    public function imageUrl(): ?string
    {
        if ($this->relationLoaded('images') && $this->images->isNotEmpty()) {
            return $this->images->first()->url();
        }

        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    /** সব ছবির URL (কার্ডে হোভার/সোয়াইপ স্লাইডের জন্য) */
    /** v6.1: প্রোডাক্টের নিজস্ব ছবির মাপ [প্রস্থ, উচ্চতা] — দুটোই দেওয়া থাকলে; না থাকলে null (সাধারণ সেটিং চলবে) */
    public function imgSize(): ?array
    {
        return $this->img_w && $this->img_h ? [(int) $this->img_w, (int) $this->img_h] : null;
    }

    public function imageUrls(): array
    {
        $urls = $this->images->map->url()->all();
        if (! $urls && $this->image) {
            $urls[] = Storage::disk('public')->url($this->image);
        }

        return $urls;
    }

    /** v6.0: কাকে দেখাবে — সবাই / শুধু দোকানদার / শুধু সাধারণ কাস্টমার */
    public const AUDIENCES = ['all', 'shop', 'customer'];

    public static function audienceLabels(): array
    {
        return ['all' => __('সবাই (দোকানদার + সাধারণ কাস্টমার)'), 'shop' => __('শুধু দোকানদার'), 'customer' => __('শুধু সাধারণ কাস্টমার')];
    }

    /** এই ক্রেতার (দোকানদার / সাধারণ কাস্টমার) জন্য যে প্রোডাক্ট দেখাবে */
    public function scopeForBuyer($q, ?string $type = null)
    {
        return $q->whereIn('audience', ['all', $type ?? \App\Support\Buyer::type()]);
    }

    public function visibleTo(?string $type = null): bool
    {
        return in_array($this->audience ?: 'all', ['all', $type ?? \App\Support\Buyer::type()], true);
    }

    /**
     * ছাড়ের আগের দাম (v6.1 তিন দাম):
     *   price          = সবার দাম (দোকানদার/কাস্টমারের আলাদা দাম না দিলে এটাই)
     *   shop_price     = দোকানদারের দাম (ফাঁকা = সবার দাম)
     *   customer_price = সাধারণ কাস্টমারের দাম (ফাঁকা = সবার দাম)
     */
    public function basePrice(?string $type = null): string
    {
        $type ??= \App\Support\Buyer::type();
        $own = $type === \App\Support\Buyer::CUSTOMER ? $this->customer_price : $this->shop_price;
        if ($own !== null && (float) $own > 0) {
            return (string) $own;
        }

        return (string) $this->price;
    }

    /**
     * ক্রেতা যে দামে কিনবে = দাম − ছাড় % (পয়সায় রাউন্ড)। v6.0: সাধারণ কাস্টমারের দাম আলাদা হতে পারে।
     * অর্ডার, কার্ট, চেকআউট, কুপন — সব জায়গায় এই দাম ব্যবহার হয়। $type না দিলে এখনকার ক্রেতার ধরন (App\Support\Buyer)।
     */
    public function salePrice(?string $type = null): string
    {
        $pct = (float) $this->discount_percent;
        $paisa = \App\Support\Money::toPaisa($this->basePrice($type));
        if ($pct > 0) {
            $paisa = (int) round($paisa * (100 - min($pct, 100)) / 100);
        }

        return \App\Support\Money::fromPaisa($paisa);
    }

    /** কেটে দেখানোর আগের দাম (ছাড় থাকলে আসল দাম, নাহলে compare_price) */
    public function originalPrice(?string $type = null): ?string
    {
        $base = $this->basePrice($type);
        if ((float) $this->discount_percent > 0) {
            return $base;
        }

        return $this->compare_price && (float) $this->compare_price > (float) $base ? (string) $this->compare_price : null;
    }

    /** কার্ডে দেখানোর ছাড় % (ছাড় বা compare_price থেকে) */
    public function discountBadge(): int
    {
        if ((float) $this->discount_percent > 0) {
            return (int) round((float) $this->discount_percent);
        }
        $orig = $this->originalPrice();

        return $orig ? (int) round((1 - (float) $this->basePrice() / (float) $orig) * 100) : 0;
    }

    /** কে প্রোডাক্টটা যোগ করেছে (শপ ম্যানেজার হলে শুধু সে-ই এডিট করতে পারে) */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed(); // v6.1: মুছে ফেলা অ্যাকাউন্টের পুরনো হিসাবেও নাম দেখায়
    }

    /** কোন সাপ্লায়ার মালটা দেয় (অর্ডার হলে সাপ্লাই অর্ডার তার কাছে যায়) */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /** সাপ্লায়ারকে প্রতি ইউনিটে কত দিতে হবে (ফাঁকা হলে cost_price, সেটাও ফাঁকা হলে বিক্রির দাম) */
    public function supplierUnitPrice(): string
    {
        foreach ([$this->supplier_price, $this->cost_price] as $v) {
            if ($v !== null && (float) $v > 0) {
                return (string) $v;
            }
        }

        return $this->salePrice();
    }

    /** কোন শপের ম্যানেজার যোগ করেছে (অ্যাডমিনের প্রোডাক্টে ফাঁকা) */
    public function ownerShop()
    {
        return $this->belongsTo(Shop::class, 'shop_id');
    }
}
