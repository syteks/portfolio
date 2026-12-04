<?php

namespace App\Album\Http\Middleware;

use App\Album\Auth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $auth = app(Auth::class);
        abort_if($auth->user() === null, 404);

        // Background polling only keeps the session alive when the page reports real input.
        $polling = $request->routeIs('album.api.live') || $request->is('*/api/live', '*/api/presence/leave');
        if (! $polling || $request->boolean('active')) {
            $auth->touch();
        }

        return $next($request);
    }
}
