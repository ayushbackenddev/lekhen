<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckModulePermission
{
    public function handle(Request $request, Closure $next, $permission)
    {
        $user = $request->user();

        // Admin can access everything
        if ($user->type === 'admin') {
            return $next($request);
        }

        // Sub-admin: check permission
        if ($user->type === 'sub-admin') {
            if (!$user->can($permission)) {
                abort(403, 'Unauthorized access to this module.');
            }
            return $next($request);
        }

        // Default fallback
        abort(403, 'Unauthorized access.');
    }
}
