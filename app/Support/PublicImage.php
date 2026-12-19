<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * পাবলিক ছবি (ব্যানার, লোগো, পেমেন্ট মেথডের লোগো) → storage/app/public/<folder>/uuid.webp
 * র‍্যান্ডম নাম + resize + webp (ছোট সাইজ, দ্রুত লোড)। SVG লোগো হলে যেমন আছে তেমনই রাখে।
 */
class PublicImage
{
    public static function store(UploadedFile $file, string $folder, int $max = 1600): string
    {
        if (in_array(strtolower($file->getClientOriginalExtension()), ['svg'], true)) {
            $svg = (string) file_get_contents($file->getRealPath());
            // SVG এর ভিতরে স্ক্রিপ্ট থাকলে বাদ (XSS প্রতিরোধ)
            $svg = preg_replace('#<script.*?</script>#is', '', $svg);
            $svg = preg_replace('#\son\w+\s*=\s*"[^"]*"#i', '', $svg);
            $path = $folder . '/' . Str::uuid() . '.svg';
            Storage::disk('public')->put($path, $svg);

            return $path;
        }
        $path = $folder . '/' . Str::uuid() . '.webp';
        $image = Image::read($file->getRealPath())->scaleDown(width: $max, height: $max)->toWebp(quality: 82);
        Storage::disk('public')->put($path, (string) $image);

        return $path;
    }

    public static function delete(?string ...$paths): void
    {
        foreach (array_filter($paths) as $p) {
            Storage::disk('public')->delete($p);
        }
    }
}
