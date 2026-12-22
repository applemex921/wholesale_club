<?php

namespace App\Support;

use App\Exceptions\BusinessException;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * ওয়েব অ্যাপ কিট (যেমন Google AI Studio এর "Laravel PWA Kit" .zip)।
 *
 * সুপার অ্যাডমিন → সেটআপ → অ্যাপ ডাউনলোড পেজে zip আপলোড করলে:
 *   - ভেতরের আইকন (192 / 512 / maskable / iOS 180 PNG) → storage/app/public/app-kit/ এ কপি
 *   - manifest.webmanifest থেকে নাম ও রং পড়া → আমাদের /manifest.webmanifest এ বসে
 *   - .well-known/assetlinks.json → /.well-known/assetlinks.json এ দেখায় (Play Store / TWA যাচাই)
 *   - zip এর sw.js, html, js, php, apk ইত্যাদি নেওয়া হয় না (নিরাপত্তা; আমাদের নিজের sw.js ই চলে)
 *   - zip টা নিজে কোথাও রাখা হয় না, তাই কেউ কখনো zip ডাউনলোড করতে পারবে না
 * সব তথ্য একটা সেটিং এ থাকে: pwa_kit (JSON)।
 */
class PwaKit
{
    public const SETTING = 'pwa_kit';

    private const MAX_ENTRIES = 100000; // v6.0: পুরো প্রজেক্টসহ বড় কিটও চলে (শুধু দরকারি ফাইলগুলোই পড়া হয়)

    private const MAX_ICON_BYTES = 3 * 1024 * 1024;

    private const ICON_EXT = ['png', 'webp', 'jpg', 'jpeg'];

    /** বর্তমান কিট (না থাকলে null) */
    public static function current(): ?array
    {
        $raw = Setting::get(self::SETTING);
        $kit = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;

        return is_array($kit) && ! empty($kit['icons']) ? $kit : null;
    }

    /**
     * আগে APK/ডেস্কটপের ঘরে আপলোড করা ফাইলটা কি আসলে কিট zip? (তাহলে সেটা ডাউনলোডে দেওয়া হবে না)
     * $path = local ডিস্কের পথ (app/xxx.zip)। ফলাফল ক্যাশে থাকে, প্রতি পেজে zip খোলা হয় না।
     */
    public static function isStoredKit(?string $path): bool
    {
        if (! $path || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'zip') {
            return false;
        }

        return (bool) \Illuminate\Support\Facades\Cache::rememberForever('pwa_kit_file.' . md5($path), fn () => Storage::disk('local')->exists($path) && self::looksLikeKit(Storage::disk('local')->path($path)));
    }

    /**
     * পুরনো ভুল আপলোড ঠিক করা: APK/ডেস্কটপের ঘরে কিট zip থাকলে সেটা কিট হিসেবে বসিয়ে ঘরটা খালি করে দেয়।
     */
    public static function adoptStoredKits(): void
    {
        foreach (['apk', 'desktop'] as $slot) {
            $path = (string) Setting::get('app_' . $slot . '_path');
            if (! self::isStoredKit($path)) {
                continue;
            }
            try {
                self::import(Storage::disk('local')->path($path), (string) (Setting::get('app_' . $slot . '_name') ?: basename($path)));
            } catch (\Throwable $e) {
                report($e);

                continue;
            }
            Storage::disk('local')->delete($path);
            foreach (['path', 'name', 'size'] as $f) {
                Setting::set('app_' . $slot . '_' . $f, '');
            }
        }
    }

    /** zip টা কি ওয়েব অ্যাপ কিট? (ভেতরে manifest বা app আইকন আছে) */
    public static function looksLikeKit(string $zipPath): bool
    {
        if (! class_exists(ZipArchive::class)) {
            return false;
        }
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return false;
        }
        $found = false;
        for ($i = 0; $i < min($zip->numFiles, self::MAX_ENTRIES); $i++) {
            $base = strtolower(basename(str_replace('\\', '/', (string) $zip->getNameIndex($i))));
            if (in_array($base, ['manifest.webmanifest', 'manifest.json', 'site.webmanifest', 'assetlinks.json', 'sw.js'], true) || (str_ends_with($base, '.zip') && str_contains($base, 'kit'))) {
                $found = true;
                break;
            }
        }
        $zip->close();

        return $found;
    }

    /**
     * zip থেকে কিট বসানো। ভুল zip হলে বাংলায় বোঝার মতো BusinessException।
     *
     * @return array বসানো কিট
     */
    public static function import(string $zipPath, string $originalName = 'pwa-kit.zip', int $depth = 0): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new BusinessException(__('সার্ভারে PHP zip চালু নেই। XAMPP এর php.ini তে ;extension=zip লাইনের সামনের ; মুছে Apache রিস্টার্ট করুন।'));
        }
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new BusinessException(__('zip ফাইলটা খোলা যাচ্ছে না। ঠিক .zip ফাইল দিন।'));
        }
        if ($zip->numFiles > self::MAX_ENTRIES) {
            $zip->close();
            throw new BusinessException(__('zip এর ভেতরে অনেক বেশি ফাইল। শুধু ওয়েব অ্যাপ কিট দিন।'));
        }
        @set_time_limit(300);

        // v6.0: zip এর ভেতরে আরেকটা zip (যেমন AI Studio থেকে ডাউনলোড করা কিট আবার zip করা) থাকলে সেটাই কিট
        $hasManifest = false;
        $innerZip = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (self::skipPath($n)) {
                continue;
            }
            $b = strtolower(basename($n));
            if (in_array($b, ['manifest.webmanifest', 'manifest.json', 'site.webmanifest'], true)) {
                $hasManifest = true;
            }
            if (str_ends_with($b, '.zip') && $innerZip === null) {
                $innerZip = $i;
            }
        }
        if (! $hasManifest && $innerZip !== null && $depth < 2) {
            $tmp = tempnam(sys_get_temp_dir(), 'kit');
            $in = $zip->getStream($zip->getNameIndex($innerZip));
            $out = fopen($tmp, 'wb');
            stream_copy_to_stream($in, $out);
            fclose($in);
            fclose($out);
            $zip->close();
            try {
                return self::import($tmp, $originalName, $depth + 1);
            } finally {
                @unlink($tmp);
            }
        }

        $dir = 'app-kit/' . now()->format('YmdHis') . '-' . Str::lower(Str::random(6));
        $manifest = null;
        $manifestDepth = PHP_INT_MAX;
        $assetlinks = null;
        $disk = Storage::disk('public');

        // ১ম ধাপ: manifest (সবচেয়ে উপরের ফোল্ডারেরটা) আর assetlinks
        $candidates = []; // [index, name, score]
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = str_replace('\\', '/', (string) ($stat['name'] ?? ''));
            // ফোল্ডার, লুকানো ম্যাক ফাইল, ../ বা / দিয়ে শুরু হওয়া পথ, node_modules/vendor — বাদ
            if ($name === '' || str_ends_with($name, '/') || str_contains($name, '../') || str_starts_with($name, '/') || str_contains($name, ':') || self::skipPath($name)) {
                continue;
            }
            $base = basename($name);
            $lower = strtolower($base);
            $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
            $size = (int) ($stat['size'] ?? 0);
            $depthHere = substr_count($name, '/');

            if (in_array($lower, ['manifest.webmanifest', 'manifest.json', 'site.webmanifest'], true) && $size < 200000 && $depthHere < $manifestDepth) {
                $json = json_decode((string) $zip->getFromIndex($i), true);
                if (is_array($json) && (isset($json['icons']) || isset($json['name']) || isset($json['short_name']))) {
                    $manifest = $json;
                    $manifestDepth = $depthHere;
                }

                continue;
            }
            if ($lower === 'assetlinks.json' && $size < 100000) {
                $json = json_decode((string) $zip->getFromIndex($i), true);
                if (is_array($json)) {
                    $assetlinks = json_encode($json, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                }

                continue;
            }
            if (in_array($ext, self::ICON_EXT, true) && $size > 0 && $size <= self::MAX_ICON_BYTES) {
                // আইকনের মতো নাম/ফোল্ডার হলে আগে নেওয়া হয় (পুরো প্রজেক্টের zip এ অনেক প্রোডাক্টের ছবিও থাকতে পারে)
                $score = preg_match('/icon|pwa|apple|android|maskable|favicon|logo|launcher|splash/i', $name) ? 2 : 0;
                $candidates[] = [$i, $lower, $score];
            }
            // বাকি সব (sw.js, html, js, php, apk, aab ...) ইচ্ছা করেই নেওয়া হয় না
        }
        // manifest এ যে আইকনগুলোর নাম আছে সেগুলো সবার আগে
        $wanted = collect((array) ($manifest['icons'] ?? []))->map(fn ($m) => strtolower(basename((string) parse_url((string) ($m['src'] ?? ''), PHP_URL_PATH))))->filter()->all();
        usort($candidates, fn ($a, $b) => ((in_array($b[1], $wanted, true) ? 4 : 0) + $b[2]) <=> ((in_array($a[1], $wanted, true) ? 4 : 0) + $a[2]));

        // ২য় ধাপ: আইকন (সর্বোচ্চ ৩০টা)
        $icons = []; // basename(lower) => [path, w, h, type]
        foreach ($candidates as [$i, $lower]) {
            if (count($icons) >= 30) {
                break;
            }
            if (isset($icons[$lower])) {
                continue;
            }
            $bytes = (string) $zip->getFromIndex($i);
            $info = @getimagesizefromstring($bytes);
            if (! $info || empty($info[0]) || ! in_array($info[2] ?? 0, [IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_JPEG], true)) {
                continue; // আসল ছবি না হলে বাদ
            }
            $base = basename(str_replace('\\', '/', (string) $zip->getNameIndex($i)));
            $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
            $safe = Str::slug(pathinfo($base, PATHINFO_FILENAME)) ?: 'icon';
            $path = $dir . '/' . $safe . '-' . $i . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            $disk->put($path, $bytes);
            $icons[$lower] = ['path' => $path, 'w' => (int) $info[0], 'h' => (int) $info[1], 'type' => $info['mime'] ?? 'image/png', 'name' => $lower];
        }
        $zip->close();

        if (! $icons) {
            $disk->deleteDirectory($dir);
            throw new BusinessException(__('zip এর ভেতরে কোনো অ্যাপ আইকন (PNG) পাওয়া যায়নি। Laravel PWA Kit zip টা দিন।'));
        }

        $list = self::ensureInstallable(self::pickIcons($icons, $manifest), $icons, $dir);
        if (! $list) {
            $disk->deleteDirectory($dir);
            throw new BusinessException(__('zip এর ভেতরে কোনো অ্যাপ আইকন (PNG) পাওয়া যায়নি। Laravel PWA Kit zip টা দিন।'));
        }
        $apple = collect($icons)->first(fn ($ic) => str_contains($ic['name'], 'apple') || str_contains($ic['name'], 'ios') || $ic['w'] === 180)
            ?? collect($icons)->sortBy(fn ($ic) => abs($ic['w'] - 180))->first();

        $kit = [
            'file' => mb_substr($originalName, 0, 120),
            'dir' => $dir,
            'name' => self::text($manifest['name'] ?? null, 60),
            'short_name' => self::text($manifest['short_name'] ?? null, 30),
            'theme_color' => self::color($manifest['theme_color'] ?? null),
            'background_color' => self::color($manifest['background_color'] ?? null),
            'icons' => $list,
            'apple' => $apple['path'] ?? null,
            'assetlinks' => $assetlinks,
            'uploaded_at' => now()->toDateTimeString(),
        ];

        self::remove(); // পুরনো কিটের ফাইল মুছে নতুনটা
        Setting::set(self::SETTING, json_encode($kit, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        Setting::set('pwa_enabled', '1');

        return $kit;
    }

    /** node_modules / vendor / ম্যাকের লুকানো ফাইল — এগুলোর ভেতরে কিট খোঁজা হয় না */
    private static function skipPath(string $name): bool
    {
        return str_contains($name, '__MACOSX') || (bool) preg_match('#(^|/)(node_modules|vendor|\.git|storage/framework)/#', $name) || str_starts_with(basename($name), '._');
    }

    /** কিট মুছে ফেলা (ফাইল + সেটিং) */
    public static function remove(): void
    {
        $kit = self::current();
        if ($kit && ! empty($kit['dir']) && str_starts_with($kit['dir'], 'app-kit/')) {
            Storage::disk('public')->deleteDirectory($kit['dir']);
        }
        Setting::set(self::SETTING, null);
    }

    /** manifest এর জন্য আইকন লিস্ট (src = পূর্ণ URL) */
    public static function manifestIcons(): ?array
    {
        $kit = self::current();
        if (! $kit) {
            return null;
        }

        return array_map(fn ($ic) => ['src' => route('app.icon', $ic['path']), 'sizes' => $ic['sizes'], 'type' => $ic['type'], 'purpose' => $ic['purpose']], $kit['icons']);
    }

    public static function appleIcon(): ?string
    {
        $kit = self::current();

        return $kit && ! empty($kit['apple']) ? route('app.icon', $kit['apple']) : null;
    }

    /** manifest এ যেভাবে আছে সেভাবে, না থাকলে ফাইলের মাপ দেখে 192 / 512 / maskable বাছাই */
    private static function pickIcons(array $icons, ?array $manifest): array
    {
        $list = [];
        foreach ((array) ($manifest['icons'] ?? []) as $m) {
            $ic = $icons[strtolower(basename((string) parse_url((string) ($m['src'] ?? ''), PHP_URL_PATH)))] ?? null;
            if (! $ic) {
                continue;
            }
            $purpose = preg_match('/^(any|maskable|monochrome)( (any|maskable|monochrome))*$/', (string) ($m['purpose'] ?? '')) ? $m['purpose'] : 'any';
            $list[$ic['path'] . $purpose] = ['path' => $ic['path'], 'sizes' => $ic['w'] . 'x' . $ic['h'], 'type' => $ic['type'], 'purpose' => $purpose];
        }
        if (! $list) {
            foreach ($icons as $ic) {
                if ($ic['w'] < 144 || $ic['w'] !== $ic['h']) {
                    continue;
                }
                $purpose = str_contains($ic['name'], 'maskable') ? 'maskable' : 'any';
                $list[$ic['path'] . $purpose] = ['path' => $ic['path'], 'sizes' => $ic['w'] . 'x' . $ic['h'], 'type' => $ic['type'], 'purpose' => $purpose];
            }
        }

        return array_values($list);
    }

    /**
     * Chrome/Edge এ ইনস্টল হতে 'any' ধরনের 192×192 আর 512×512 আইকন লাগবেই।
     * কিটে না থাকলে সবচেয়ে বড় আইকন থেকে GD দিয়ে বানিয়ে নেয়, যেন কিট দিলেই ইনস্টল কাজ করে।
     */
    private static function ensureInstallable(array $list, array $icons, string $dir): array
    {
        $has = fn (int $size) => collect($list)->contains(fn ($i) => $i['sizes'] === $size . 'x' . $size && in_array('any', explode(' ', $i['purpose']), true));
        $src = collect($icons)->filter(fn ($i) => $i['w'] === $i['h'])->sortByDesc(fn ($i) => (str_contains($i['name'], 'maskable') ? 0 : 100000) + $i['w'])->first()
            ?? collect($icons)->sortByDesc('w')->first();
        foreach ([192, 512] as $size) {
            if ($has($size) || ! $src) {
                continue;
            }
            $same = collect($icons)->first(fn ($i) => $i['w'] === $size && $i['h'] === $size && ! str_contains($i['name'], 'maskable'))
                ?? collect($icons)->first(fn ($i) => $i['w'] === $size && $i['h'] === $size);
            if ($same) {
                $list[] = ['path' => $same['path'], 'sizes' => $size . 'x' . $size, 'type' => $same['type'], 'purpose' => 'any'];

                continue;
            }
            $path = self::resize($src['path'], $size, $dir);
            if ($path) {
                $list[] = ['path' => $path, 'sizes' => $size . 'x' . $size, 'type' => 'image/png', 'purpose' => 'any'];
            }
        }
        // 'any' আইকন আগে, তারপর maskable
        usort($list, fn ($a, $b) => (str_contains($a['purpose'], 'any') ? 0 : 1) <=> (str_contains($b['purpose'], 'any') ? 0 : 1));

        return $list;
    }

    private static function resize(string $path, int $size, string $dir): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $img = @imagecreatefromstring((string) Storage::disk('public')->get($path));
        if (! $img) {
            return null;
        }
        $out = imagecreatetruecolor($size, $size);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        $w = imagesx($img);
        $h = imagesy($img);
        $side = min($w, $h);
        imagecopyresampled($out, $img, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $size, $size, $side, $side);
        ob_start();
        imagepng($out);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);
        imagedestroy($out);
        $new = $dir . '/auto-' . $size . '.png';
        Storage::disk('public')->put($new, $bytes);

        return $new;
    }

    private static function text($v, int $max): ?string
    {
        $v = is_string($v) ? trim(strip_tags($v)) : '';

        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    private static function color($v): ?string
    {
        return is_string($v) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $v) ? $v : null;
    }
}
