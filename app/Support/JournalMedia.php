<?php
namespace App\Support;

/** Resolves locally archived Journal covers without overriding an editor's custom cover. */
final class JournalMedia
{
    private static ?array $manifest = null;
    public static function fallback(): string
    {
        return asset('media/atelier-motion-poster.jpg');
    }
    public static function resolve(string $slug, ?string $source): string
    {
        if (self::$manifest === null) {
            $file=public_path('media/journal/manifest.json');
            self::$manifest=is_file($file)?(json_decode(file_get_contents($file),true)?:[]):[];
        }
        $row=self::$manifest[$slug]??null;
        if ($row && (!$source || $source===($row['original_url']??null))) {
            $path=$row['path']??'';
            if (str_starts_with($path,'media/') && is_file(public_path($path))) return asset($path);
            return self::fallback();
        }
        return $source ?: self::fallback();
    }
    public static function alt(string $title, ?string $url): string
    {
        return str_contains((string)$url,'/media/atelier-motion-poster.jpg')
            ? 'The Luxury Look interior design inspiration'
            : 'Journal cover for '.$title;
    }
}
