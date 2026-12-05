<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequirePermission
{
    public function handle(Request $request, Closure $next, string ...$codes): Response
    {
        $roleIds = $request->attributes->get('smsAccount')->roles->pluck('role_id');

        $allowed = DB::table('role_permission')
            ->join('permission', 'permission.permission_id', '=', 'role_permission.permission_id')
            ->whereIn('role_permission.role_id', $roleIds)
            ->whereIn('permission.action_code', $codes)
            ->exists();

        abort_unless($allowed, 403, 'This account cannot perform that action.');

        return $next($request);
    }
}
