<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * v6.1 পাবলিক SEO:
 *   robots.txt / sitemap.xml  → গুগল কোন পেজ পড়বে (সুপার অ্যাডমিন → SEO থেকে নিয়ন্ত্রণ)
 *   /shop, /shop/{id}/{নাম}   → লগইন ছাড়াই প্রোডাক্টের পাবলিক পেজ (SEO → "পাবলিক প্রোডাক্ট পেজ" চালু থাকলে)
 *                               কিনতে লগইন লাগে; শুধু "সবাই + সারা বাংলাদেশ" প্রোডাক্ট দেখায়।
 */
class SeoController extends Controller
{
    public function robots()
    {
        $lines = ['User-agent: *'];
        if (! Setting::enabled('seo_index')) {
            $lines[] = 'Disallow: /';
        } else {
            foreach (['/admin', '/checkout', '/cart', '/wallet', '/orders', '/payment', '/otp-check', '/verify', '/p/', '/files'] as $p) {
                $lines[] = 'Disallow: ' . $p;
            }
            $lines[] = 'Allow: /';
        }
        $extra = trim((string) Setting::get('seo_robots_extra'));
        if ($extra !== '') {
            $lines[] = $extra;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: ' . route('seo.sitemap');

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap()
    {
        $urls = [[route('home'), now()->toAtomString(), '1.0'], [route('login'), null, '0.5'], [route('register'), null, '0.6'], [route('terms'), null, '0.3'], [route('privacy'), null, '0.3']];
        if (Setting::enabled('seo_public_products')) {
            $urls[] = [route('public.shop'), now()->toAtomString(), '0.9'];
            foreach ($this->publicQuery()->select('id', 'name', 'updated_at')->orderByDesc('id')->limit(5000)->get() as $p) {
                $urls[] = [route('public.product', [$p->id, $this->slug($p->name)]), optional($p->updated_at)->toAtomString(), '0.8'];
            }
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as [$loc, $mod, $pri]) {
            $xml .= '  <url><loc>' . e($loc) . '</loc>' . ($mod ? '<lastmod>' . $mod . '</lastmod>' : '') . '<priority>' . $pri . '</priority></url>' . "\n";
        }

        return response($xml . '</urlset>' . "\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function shop(Request $request)
    {
        abort_unless(Setting::enabled('seo_public_products'), 404);
        $products = $this->publicQuery()->with('category', 'images')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->orderByDesc('id')->paginate(24)->withQueryString();

        return view('pages.shop', ['products' => $products, 'categories' => Category::where('status', 'active')->orderBy('name')->get(), 'prices' => Setting::enabled('seo_public_prices')]);
    }

    public function product(Product $product, ?string $slug = null)
    {
        abort_unless(Setting::enabled('seo_public_products') && $this->publicQuery()->whereKey($product->id)->exists(), 404);
        $good = $this->slug($product->name);
        if ($slug !== $good) {
            return redirect()->route('public.product', [$product->id, $good], 301);
        }
        $product->load('category', 'images');

        return view('pages.product', ['product' => $product, 'prices' => Setting::enabled('seo_public_prices'),
            'related' => $this->publicQuery()->with('images')->where('category_id', $product->category_id)->whereKeyNot($product->id)->limit(8)->get()]);
    }

    /** পাবলিক পেজে শুধু সক্রিয়, "সবাই" আর "সারা বাংলাদেশ" প্রোডাক্ট */
    private function publicQuery()
    {
        return Product::query()->where('status', 'active')->where('audience', 'all')->where(fn ($q) => $q->whereNull('area_scope')->orWhere('area_scope', '!=', 'custom'));
    }

    public static function slug(string $name): string
    {
        $s = preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', mb_strtolower(trim($name)));

        return trim(mb_substr((string) $s, 0, 80), '-') ?: 'product';
    }
}
