<?php

namespace App\Http\Middleware;

use App\Http\Controllers\SiteController;
use App\Services\Activation\Activation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Until there is a valid key, every page is the home page with the key popup on top. */
class EnsureActivated
{
    public function __construct(private Activation $activation) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('activation.store', 'branding.logo') || ! $this->activation->required()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Dit portaal is nog niet geactiveerd.'], 503);
        }

        if (! $request->isMethodSafe()) {
            return redirect()->route('site.home');
        }

        $page = app()->call([app(SiteController::class), 'index'])->with('askForKey', true);

        return response($page)->withHeaders(['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
    }
}
