<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;

/**
 * v6.1 SEO → "পুরনো লিংক রিডাইরেক্ট (301)": প্রতি লাইনে  /purono-link => /notun-link
 * পুরনো সাইটের লিংক গুগলে থাকলে সেগুলো নতুন পেজে চলে যায় (র‍্যাংক হারায় না)।
 */
class SeoRedirects
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && ! $request->is('admin*')) {
            $rules = (string) rescue(fn () => Setting::get('seo_redirects'), '', false);
            if ($rules !== '') {
                $path = '/' . trim($request->path(), '/');
                foreach (preg_split('/\r?\n/', $rules) as $line) {
                    if (! str_contains($line, '=>')) {
                        continue;
                    }
                    [$from, $to] = array_map('trim', explode('=>', $line, 2));
                    if ($from !== '' && $to !== '' && '/' . trim($from, '/') === $path && '/' . trim($to, '/') !== $path) {
                        return redirect()->to(preg_match('#^https?://#', $to) ? $to : url($to), 301);
                    }
                }
            }
        }

        return $next($request);
    }
}
