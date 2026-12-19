<?php

namespace App\Support;

/**
 * লোগোর চার কোনার সাদা অংশ স্বচ্ছ (transparent) করে — শুধু লোগোটাই থাকে।
 * ছবির কিনারা থেকে শুরু করে যেসব প্রায়-সাদা পিক্সেল কিনারার সাথে লাগানো, শুধু সেগুলো মুছে যায়;
 * লোগোর ভেতরের সাদা লেখা/অংশ যেমন আছে তেমনই থাকে। কিনারার পাশে হালকা মসৃণ (anti-alias) করা হয়।
 */
class LogoCleaner
{
    /** @return bool true = নতুন ফাইল লেখা হয়েছে */
    public static function clean(string $src, string $dest, int $threshold = 232): bool
    {
        if (! function_exists('imagecreatefromstring') || ! is_file($src)) {
            return false;
        }
        $im = @imagecreatefromstring((string) file_get_contents($src));
        if (! $im) {
            return false;
        }
        $w = imagesx($im);
        $h = imagesy($im);
        if (! imageistruecolor($im)) {
            imagepalettetotruecolor($im);
        }
        imagealphablending($im, false);
        imagesavealpha($im, true);

        $isBg = function (int $x, int $y) use ($im, $threshold): bool {
            $c = imagecolorat($im, $x, $y);
            $a = ($c >> 24) & 0x7F;
            if ($a >= 120) {
                return true; // আগে থেকেই স্বচ্ছ
            }
            $r = ($c >> 16) & 0xFF; $g = ($c >> 8) & 0xFF; $b = $c & 0xFF;

            return $r >= $threshold && $g >= $threshold && $b >= $threshold && (max($r, $g, $b) - min($r, $g, $b)) < 28;
        };

        // কিনারা থেকে BFS
        $seen = [];
        $queue = [];
        for ($x = 0; $x < $w; $x++) {
            $queue[] = [$x, 0];
            $queue[] = [$x, $h - 1];
        }
        for ($y = 0; $y < $h; $y++) {
            $queue[] = [0, $y];
            $queue[] = [$w - 1, $y];
        }
        $bg = [];
        while ($queue) {
            [$x, $y] = array_pop($queue);
            $k = $y * $w + $x;
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            if (! $isBg($x, $y)) {
                continue;
            }
            $bg[$k] = true;
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dy]) {
                $nx = $x + $dx; $ny = $y + $dy;
                if ($nx >= 0 && $ny >= 0 && $nx < $w && $ny < $h && ! isset($seen[$ny * $w + $nx])) {
                    $queue[] = [$nx, $ny];
                }
            }
        }
        $clear = imagecolorallocatealpha($im, 255, 255, 255, 127);
        foreach (array_keys($bg) as $k) {
            imagesetpixel($im, $k % $w, intdiv($k, $w), $clear);
        }
        // কিনারার পাশের পিক্সেল আধা-স্বচ্ছ (সাদা দাগ না থাকে)
        foreach (array_keys($bg) as $k) {
            $x = $k % $w; $y = intdiv($k, $w);
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dy]) {
                $nx = $x + $dx; $ny = $y + $dy;
                if ($nx < 0 || $ny < 0 || $nx >= $w || $ny >= $h || isset($bg[$ny * $w + $nx])) {
                    continue;
                }
                $c = imagecolorat($im, $nx, $ny);
                $r = ($c >> 16) & 0xFF; $g = ($c >> 8) & 0xFF; $b = $c & 0xFF; $a = ($c >> 24) & 0x7F;
                $light = min($r, $g, $b);
                if ($light > 180 && $a < 64) {
                    imagesetpixel($im, $nx, $ny, imagecolorallocatealpha($im, $r, $g, $b, 64));
                }
            }
        }
        @mkdir(dirname($dest), 0775, true);
        $ok = imagepng($im, $dest, 6);
        imagedestroy($im);

        return $ok;
    }
}
