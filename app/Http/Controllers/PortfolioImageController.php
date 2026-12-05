<?php
namespace App\Http\Controllers;
use App\Support\PortfolioImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class PortfolioImageController
{
    public function __invoke(Request $request,string $key,int $width)
    {
        abort_unless($request->hasValidSignature(false)&&in_array($width,PortfolioImage::WIDTHS,true),403);
        $path=base64_decode(strtr($key,'-_','+/'),true);$file=is_string($path)?PortfolioImage::path($path):null;
        abort_unless($file&&hash_equals(PortfolioImage::version($file),(string)$request->query('v')),404);
        $variant=PortfolioImage::derivative($file,$width);
        if(!$variant)return redirect(Storage::disk('public')->url($path))->header('Cache-Control','private, no-store');
        return response()->file($variant,['Content-Type'=>'image/webp','Cache-Control'=>'public, max-age=604800, immutable','X-Content-Type-Options'=>'nosniff']);
    }
}
