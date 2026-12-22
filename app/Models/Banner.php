<?php

namespace App\Models;

use App\Models\Concerns\HasAreaTargets;
use Illuminate\Database\Eloquent\Model;

/**
 * ড্যাশবোর্ডের উপরের স্লাইডার ব্যানার। সুপার অ্যাডমিন যত খুশি যোগ করতে পারেন।
 * audience: all / shopkeeper / shop_manager / admin / field / zonal_manager / delivery_man / supplier
 */
class Banner extends Model
{
    use HasAreaTargets;

    public const AUDIENCES = ['all', 'shopkeeper', 'shop_manager', 'admin', 'field', 'zonal_manager', 'delivery_man', 'supplier'];

    /** প্রতিটি প্যানেলের নাম (ফর্ম ও লিস্টে দেখায়) */
    public static function audienceLabels(): array
    {
        return [
            'all' => __('সবাই (সব প্যানেল)'),
            'shopkeeper' => __('দোকানদার প্যানেল'),
            'shop_manager' => __('শপ ম্যানেজার প্যানেল'),
            'admin' => __('অ্যাডমিন / সুপার অ্যাডমিন প্যানেল'),
            'field' => __('ফিল্ড ম্যানেজার / অফিসার প্যানেল'),
            'zonal_manager' => __('জোনাল ম্যানেজার প্যানেল'),
            'delivery_man' => __('ডেলিভারি ম্যান প্যানেল'),
            'supplier' => __('সাপ্লায়ার প্যানেল'),
        ];
    }

    /** ইউজারের রোল থেকে কোন প্যানেলের ব্যানার দেখাবে */
    public static function audienceFor(?User $user): string
    {
        return match ($user?->role) {
            'super_admin', 'admin' => 'admin',
            'field_manager', 'field_officer' => 'field',
            'shop_manager', 'zonal_manager', 'delivery_man', 'supplier' => $user->role,
            default => 'shopkeeper',
        };
    }

    public const THEMES = ['violet', 'emerald', 'sunset', 'navy', 'ocean', 'rose'];

    protected $fillable = ['title', 'subtitle', 'image_path', 'link_url', 'button_text', 'audience', 'theme', 'sort', 'is_active', 'starts_at', 'ends_at', 'placement', 'area_scope', 'side_logo', 'show_app_button'];

    /** কোথায় দেখাবে: dashboard (লগইনের পরে), home (হোম পেজ), both */
    public const PLACEMENTS = ['dashboard', 'home', 'both'];

    protected $casts = ['show_app_button' => 'boolean', 'is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    /** এই রোলের জন্য এখন চালু ব্যানারগুলো */
    public function scopeLiveFor($q, string $role)
    {
        return $q->where('is_active', true)
            ->whereIn('audience', ['all', $role])
            ->whereIn('placement', ['dashboard', 'both'])
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort')->orderByDesc('id');
    }

    /** হোম পেজের (লগইন ছাড়া) ব্যানার */
    public function scopeLiveHome($q)
    {
        return $q->where('is_active', true)->whereIn('placement', ['home', 'both'])
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort')->orderByDesc('id');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }

    /** ব্যানারের ডান পাশের লোগো/ছবি: 'site' = সাইটের লোগো, আপলোড করা ছবি, অথবা কিছু না */
    public function sideLogoUrl(): ?string
    {
        $v = (string) $this->side_logo;
        if ($v === '') {
            return null;
        }

        return $v === 'site' ? \App\Support\Brand::logo() : asset('storage/' . \App\Support\Brand::cleanLogoPath($v)); // সাদা কোনা বাদ
    }

    /** সাইটের লোগো না হলে আপলোড করা ছবির পাথ */
    public function sideLogoPath(): ?string
    {
        return in_array((string) $this->side_logo, ['', 'site'], true) ? null : $this->side_logo;
    }
}
