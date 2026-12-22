<?php

namespace App\Http\Middleware;

use App\Services\Activation\Activation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sends every page to the activation form until a valid key has been entered. */
class EnsureActivated
{
    public function __construct(private Activation $activation) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('activation.*', 'branding.logo') || ! $this->activation->required()) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Dit portaal is nog niet geactiveerd.'], 503)
            : redirect()->route('activation.show');
    }
}
