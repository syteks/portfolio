<?php

namespace App\Album\Http\Middleware;

use App\Album\Auth;
use App\Album\Permissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Permissions::isOwner(app(Auth::class)->user()), 403, 'Only the owner can do that.');

        return $next($request);
    }
}
