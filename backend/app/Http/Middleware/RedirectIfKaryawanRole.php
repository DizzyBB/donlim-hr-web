<?php

namespace App\Http\Middleware;

use App\Models\Karyawan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RedirectIfKaryawanRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user('web') ?? $request->user() ?? Auth::guard('web')->user() ?? Auth::user();

        // Jika user adalah instance Karyawan langsung (dari guard karyawan)
        if ($user instanceof Karyawan || Auth::guard('karyawan')->check()) {
            return redirect()->route('karyawan.dashboard');
        }

        if ($user && method_exists($user, 'isKaryawan') && $user->isKaryawan()) {
            // Pastikan guard karyawan juga terautentikasi
            $karyawan = $user->karyawan ?? Karyawan::firstOrCreate(
                ['user_id' => $user->id],
                ['nik' => 'KRY' . str_pad($user->id, 4, '0', STR_PAD_LEFT), 'role' => 'karyawan']
            );

            if (! Auth::guard('karyawan')->check()) {
                Auth::guard('karyawan')->login($karyawan);
            }

            return redirect()->route('karyawan.dashboard');
        }

        return $next($request);
    }
}
