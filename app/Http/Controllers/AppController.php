<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Brand;
use App\Support\PwaKit;
use Illuminate\Support\Facades\Storage;

/**
 * "অ্যাপ নিন" বাটনের পেছনের কাজ:
 *   download() → সুপার অ্যাডমিনের আপলোড করা APK (ফোন) বা ডেস্কটপ অ্যাপ (ল্যাপটপ) ঠিক Content-Type ও নামসহ ডাউনলোড
 *   manifest() / sw() → PWA: ফোনে "Add to Home screen / Install app" দিয়ে অ্যাপের মতো চালানো (APK ছাড়াই)
 */
class AppController extends Controller
{
    /** $type = android (APK/AAB/ZIP) বা desktop (ল্যাপটপ/কম্পিউটারের .exe/.msi/.zip/.dmg) */
    public function download(string $type = 'android')
    {
        $prefix = $type === 'desktop' ? 'app_desktop_' : 'app_apk_';
        $path = (string) Setting::get($prefix . 'path');
        // ফাইল নেই বা সেটা ওয়েব অ্যাপ কিট zip → কখনো 404/zip ডাউনলোড না, হোমে ফিরে "অ্যাপ ইনস্টল" পপআপ খোলে
        if (! Brand::appFile($type === 'desktop' ? 'desktop' : 'apk')) {
            return redirect('/?install=1');
        }
        $name = (string) (Setting::get($prefix . 'name') ?: basename($path));
        $mime = match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
            'apk' => 'application/vnd.android.package-archive',
            'zip' => 'application/zip',
            'exe' => 'application/vnd.microsoft.portable-executable',
            'msi' => 'application/x-msi',
            'dmg' => 'application/x-apple-diskimage',
            'deb' => 'application/vnd.debian.binary-package',
            default => 'application/octet-stream',
        };

        return Storage::disk('local')->download($path, $name, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function downloadDesktop()
    {
        return $this->download('desktop');
    }

    /** ওয়েব অ্যাপের manifest। ওয়েব অ্যাপ কিট (zip) আপলোড করা থাকলে তার আইকন ও রং বসে (PwaKit) */
    public function manifest()
    {
        $name = Brand::name();
        $kit = PwaKit::current();

        return response()->json([
            'id' => '/',
            'name' => $name,
            'short_name' => mb_substr($name, 0, 15),
            'description' => (string) Setting::get('company_tagline'),
            'start_url' => '/?source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => $kit['background_color'] ?? '#0b1033',
            'theme_color' => $kit['theme_color'] ?? '#4f46e5',
            'lang' => app()->getLocale(),
            // v6.1: Android Chrome এ "অ্যাপ আগে থেকে ইনস্টল আছে কি না" জানার জন্য (getInstalledRelatedApps)
            'related_applications' => [['platform' => 'webapp', 'url' => route('app.manifest')]],
            'icons' => PwaKit::manifestIcons() ?? [
                ['src' => asset('images/app-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('images/app-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }

    /** কিটের আইকন সরাসরি Laravel থেকে (storage:link না থাকলেও কাজ করে) */
    public function kitIcon(string $path)
    {
        abort_unless(preg_match('#^app-kit/[A-Za-z0-9\-]+/[A-Za-z0-9\-]+\.(png|webp|jpg)$#', $path) === 1 && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, ['Cache-Control' => 'public, max-age=604800', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** /.well-known/assetlinks.json — কিটের ভেতরের ফাইল (Play Store / TWA যাচাইয়ের জন্য)। না থাকলে খালি তালিকা */
    public function assetlinks()
    {
        $json = PwaKit::current()['assetlinks'] ?? null;

        return response($json ?: '[]', 200, ['Content-Type' => 'application/json', 'Access-Control-Allow-Origin' => '*']);
    }

    /** খুব হালকা service worker: শুধু স্ট্যাটিক ফাইল ক্যাশ, পেজ/ডাটা সবসময় নেটওয়ার্ক থেকে (পুরনো তথ্য দেখাবে না) */
    public function sw()
    {
        $js = <<<'JS'
const C = 'wc-static-v3';
self.addEventListener('install', e => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== C).map(k => caches.delete(k)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
  const u = new URL(e.request.url);
  if (e.request.method !== 'GET' || u.origin !== location.origin) return;
  if (/^\/(build|images|storage)\//.test(u.pathname)) {
    e.respondWith(caches.open(C).then(c => c.match(e.request).then(r => r || fetch(e.request).then(res => { if (res.ok) c.put(e.request, res.clone()); return res; }))));
  }
});
JS;

        return response($js, 200, ['Content-Type' => 'application/javascript', 'Service-Worker-Allowed' => '/', 'Cache-Control' => 'no-cache']);
    }

    /** v6.1: ইনস্টল করা ওয়েব অ্যাপ (standalone) খুললে JS এটা ডাকে — এই ইউজারের "অ্যাপ আছে" চিহ্ন */
    public function seen(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        if ($user && (! $user->app_seen_at || $user->app_seen_at->lt(now()->subHours(6)))) {
            $user->forceFill(['app_seen_at' => now()])->saveQuietly();
        }

        return response()->json(['ok' => true]);
    }

    public function terms()
    {
        return view('pages.legal', ['title' => __('শর্তাবলী'), 'text' => Setting::get('terms_text'), 'version' => Setting::get('terms_version')]);
    }

    public function privacy()
    {
        return view('pages.legal', ['title' => __('প্রাইভেসি পলিসি'), 'text' => Setting::get('privacy_text'), 'version' => null]);
    }
}
