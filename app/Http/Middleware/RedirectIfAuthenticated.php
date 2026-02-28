<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $user = $request->user();

        if ($user && $user->type === 'sub-admin') {
            
            $userPermissions = $user->getPermissionNames();

            foreach ($userPermissions as $perm => $route) {
                return redirect()->route($route);
            }

            // If no permissions found, fallback
            return redirect()->back()->with('error', 'No module permissions assigned.');
        }

        // $guards = empty($guards) ? [null] : $guards;

        // foreach ($guards as $guard) {
        //     if (Auth::guard($guard)->check()) {
        //         return redirect()->route(get_dashboard_route_name());
        //     }
        // }

        return $next($request);
    }
}
