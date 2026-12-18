<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $cookieName = 'filament_language_switch_locale';

        $locale = session('locale')
            ?? $request->cookie($cookieName)
            ?? config('app.locale', 'id');

        if (! in_array($locale, ['id', 'zh_CN'], true)) {
            $locale = 'id';
        }

        app()->setLocale($locale);
        \Carbon\Carbon::setLocale($locale);

        return $next($request);
    }
}
