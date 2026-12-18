<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
        ]);
        $middleware->redirectTo(
            guests: '/login',
            users: function ($request) {
                if (\Illuminate\Support\Facades\Auth::guard('karyawan')->check()) {
                    return route('karyawan.dashboard');
                }
                $user = \Illuminate\Support\Facades\Auth::guard('web')->user();
                if ($user && method_exists($user, 'isKaryawan') && $user->isKaryawan()) {
                    return route('karyawan.dashboard');
                }
                return url('/admin');
            }
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();