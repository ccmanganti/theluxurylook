<?php
namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class PortfolioMedia
{
    public static function url(?string $upload, ?string $url): ?string
    {
        if ($upload && preg_match('~^projects/(covers|gallery|comparisons)/[a-zA-Z0-9._/-]+$~D',$upload) && !str_contains($upload,'..')) {
            return Storage::disk('public')->url($upload);
        }
        return $url && filter_var($url,FILTER_VALIDATE_URL)
            && in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true) ? $url : null;
    }
    public static function item(array $photo,string $title): ?array
    {
        $url=self::url($photo['upload']??null,$photo['url']??null);
        return $url ? ['url'=>$url,'alt'=>trim((string)($photo['alt']??'')) ?: $title,'caption'=>trim((string)($photo['caption']??''))] : null;
    }
}
