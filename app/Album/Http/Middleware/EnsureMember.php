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
        abort_if(app(Auth::class)->user() === null, 404);

        return $next($request);
    }
}
