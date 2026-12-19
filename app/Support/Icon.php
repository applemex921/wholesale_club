<?php

namespace App\Support;

/**
 * আইকনের SVG লোড করে (একবার পড়ে মেমোরিতে রাখে)। তালিকা: resources/icons/lucide.php
 */
class Icon
{
    private static ?array $icons = null;

    public static function svg(string $name): string
    {
        self::$icons ??= require resource_path('icons/lucide.php');

        if (! isset(self::$icons[$name])) {
            if (app()->isLocal()) {
                logger()->warning("Icon '{$name}' পাওয়া যায়নি — resources/icons/lucide.php এ যোগ করুন।");
            }

            return self::$icons['circle-help'];
        }

        return self::$icons[$name];
    }
}
