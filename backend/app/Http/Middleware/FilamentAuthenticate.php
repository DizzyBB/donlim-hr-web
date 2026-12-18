<?php

namespace App\Http\Middleware;

use App\Models\Karyawan;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate as BaseAuthenticate;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;

class FilamentAuthenticate extends BaseAuthenticate
{
    /**
     * @param  array<string>  $guards
     */
    protected function authenticate($request, array $guards): void
    {
        $guard = $this->auth->guard($guards[0] ?? Filament::getAuthGuard());

        if (! $guard->check()) {
            $this->unauthenticated($request, $guards);

            return;
        }

        $this->auth->shouldUse(Filament::getAuthGuard());
        $user = $guard->user();

        // Jika user memiliki role Karyawan, redirect langsung ke portal karyawan
        if ($user && method_exists($user, 'isKaryawan') && $user->isKaryawan()) {
            $karyawan = $user->karyawan ?? Karyawan::firstOrCreate(
                ['user_id' => $user->id],
                ['nik' => 'KRY' . str_pad($user->id, 4, '0', STR_PAD_LEFT), 'role' => 'karyawan']
            );

            if (! Auth::guard('karyawan')->check()) {
                Auth::guard('karyawan')->login($karyawan);
            }

            throw new HttpResponseException(redirect()->route('karyawan.dashboard'));
        }

        $panel = Filament::getCurrentOrDefaultPanel();

        abort_if(
            $user instanceof FilamentUser ?
                (! $user->canAccessPanel($panel)) :
                (config('app.env') !== 'local'),
            403,
        );
    }
}
