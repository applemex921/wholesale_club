<?php

namespace App\Support;

use App\Exceptions\BusinessException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * ছবি private storage এ (storage/app/private) সেভ করার হেল্পার। public ফোল্ডারে কখনো না (PDF Section 8)।
 *   fromDataUri() → ক্যামেরা/সিগনেচার ক্যানভাস থেকে আসা "data:image/png;base64,..." স্ট্রিং
 *   fromUpload()  → সাধারণ ফাইল আপলোড
 * ফাইলের নাম সবসময় র‍্যান্ডম (UUID)।
 */
class PrivateImage
{
    private const MIMES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

    public static function fromDataUri(string $dataUri, string $folder): string
    {
        if (! preg_match('#^data:(image/(?:png|jpeg|webp));base64,(.+)$#s', $dataUri, $m)) {
            throw new BusinessException(__('ছবির ফরম্যাট সঠিক নয়।'));
        }
        $binary = base64_decode($m[2], true);
        if ($binary === false || strlen($binary) > config('wholesale.max_image_kb') * 1024) {
            throw new BusinessException(__('ছবিটি সঠিক নয় বা ৩ MB এর বেশি।'));
        }
        $info = @getimagesizefromstring($binary);
        if (! $info || ! isset(self::MIMES[$info['mime']])) {
            throw new BusinessException(__('ছবিটি সঠিক নয়।'));
        }

        $path = $folder . '/' . Str::uuid() . '.' . self::MIMES[$info['mime']];
        Storage::disk('local')->put($path, $binary);

        return $path;
    }

    public static function fromUpload(UploadedFile $file, string $folder): string
    {
        return $file->storeAs($folder, Str::uuid() . '.' . $file->extension(), 'local');
    }

    public static function delete(?string ...$paths): void
    {
        foreach (array_filter($paths) as $path) {
            Storage::disk('local')->delete($path);
        }
    }

    /** খালি বা শুধু একটা দাগ দেওয়া সিগনেচার গ্রহণ হবে না (PDF v1.1 A11) */
    public static function assertSignature(string $dataUri): void
    {
        $bin = preg_match('#^data:image/\w+;base64,(.+)$#s', $dataUri, $m) ? base64_decode($m[1], true) : false;
        $img = $bin ? @imagecreatefromstring($bin) : false;
        if (! $img) {
            throw new BusinessException(__('সিগনেচার সঠিক নয়, আবার দিন।'));
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $ink = 0;
        $minX = $w;
        $maxX = 0;
        for ($y = 0; $y < $h; $y += 2) {
            for ($x = 0; $x < $w; $x += 2) {
                $c = imagecolorat($img, $x, $y);
                $a = ($c >> 24) & 0x7F;
                $lum = ((($c >> 16) & 0xFF) + (($c >> 8) & 0xFF) + ($c & 0xFF)) / 3;
                if ($a < 100 && $lum < 160) {
                    $ink++;
                    $minX = min($minX, $x);
                    $maxX = max($maxX, $x);
                }
            }
        }
        imagedestroy($img);
        if ($ink < 40 || ($maxX - $minX) < $w * 0.12) {
            throw new BusinessException(__('সিগনেচার খুব ছোট বা খালি। বক্সে পুরো সিগনেচার দিন।'));
        }
    }

    public static function hash(?string $path): ?string
    {
        return $path && Storage::disk('local')->exists($path) ? hash('sha256', Storage::disk('local')->get($path)) : null;
    }
}
