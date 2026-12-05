<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreviewSearchGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (!config('site.launch_ready')) {
            // Never allow a development deployment to be indexed or cached by search.
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }
        if ($request->is('admin', 'admin/*')) {
            if (!$request->routeIs('cms.gallery.thumb') || $response->getStatusCode()!==200) $response->headers->set('Cache-Control', 'private, no-store, max-age=0, must-revalidate');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
            $response->headers->set('X-TLL-CMS-Release', \App\Support\StudioRelease::VERSION);
        }
        return $response;
    }
}
