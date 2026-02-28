<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get language from Accept-Language or fallback to 'en'
        $language = $request->header('Accept-Language', 'en');

        $supportedLocales = ['en', 'fr'];

        if (!in_array($language, $supportedLocales)) {
            $language = 'en';
        }

        App::setLocale($language); // sets globally

        return $next($request);
    }
}
