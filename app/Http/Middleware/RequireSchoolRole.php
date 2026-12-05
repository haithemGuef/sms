<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSchoolRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $names = $request->attributes->get('smsAccount')->roles->pluck('role_name');

        if ($names->intersect($roles)->isEmpty()) {
            abort(403, 'This account cannot open that workspace.');
        }

        return $next($request);
    }
}
