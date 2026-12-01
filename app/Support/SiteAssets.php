<?php

namespace App\Support;

/** Content-addressed frontend assets shared by the Laravel site and static edition. */
final class SiteAssets
{
    private static array $versions = [];
    private static ?string $release = null;

    public static function version(string $name): string
    {
        return self::$versions[$name] ??= substr(hash_file('sha256', public_path('assets/'.$name)), 0, 16);
    }

    public static function url(string $name): string
    {
        return asset('assets/'.$name).'?v='.self::version($name);
    }

    public static function release(): string
    {
        if (self::$release !== null) return self::$release;
        $names = array_map('basename', glob(public_path('assets/*.{css,js}'), GLOB_BRACE));
        sort($names, SORT_STRING);
        $parts = array_map(fn ($name) => $name.':'.self::version($name), $names);
        return self::$release = substr(hash('sha256', implode("\n", $parts)), 0, 16);
    }

    public static function criticalNavigation(): string
    {
        return file_get_contents(public_path('assets/navigation-critical.css'));
    }
}
