<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckUserStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status === 'inactive') {
            return response()->json([
                'status' => 401,
                'message' => 'Unauthorized. Your account is inactive. Please contact support for assistance.',
                'data' => new \stdClass()
            ], 401);
        }

        return $next($request);
    }
}
