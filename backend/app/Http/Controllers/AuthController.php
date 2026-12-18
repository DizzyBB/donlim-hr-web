<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Redirect kalau salah satu guard sudah login, supaya orang yang sudah
     * login tidak bisa balik ke halaman login lewat back button / URL langsung.
     */
    public function showLoginForm()
    {
        if (Auth::guard('karyawan')->check()) {
            return redirect()->route('karyawan.dashboard');
        }

        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            if ($user && method_exists($user, 'isKaryawan') && $user->isKaryawan()) {
                if ($user->karyawan && ! Auth::guard('karyawan')->check()) {
                    Auth::guard('karyawan')->login($user->karyawan);
                }

                return redirect()->route('karyawan.dashboard');
            }

            return redirect($this->tujuanAdmin());
        }

        return view('auth.login');
    }

    /**
     * Login 2 tahap:
     *   1. Cocokkan ke tabel `users` (Email). Kalau rolenya karyawan -> masuk ke portal karyawan.
     *      Kalau rolenya administrator -> masuk ke panel admin.
     *   2. Kalau tidak cocok email, cocokkan ke tabel `karyawans` (NIK). Masuk ke portal karyawan.
     *   3. Kalau dua-duanya tidak cocok -> gagal login.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'nik' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'nik.required' => 'Email atau nomor karyawan wajib diisi.',
        ]);

        $ingat = $request->boolean('remember');

        // ----- 1) Coba sebagai User (tabel users, login pakai email) -----
        $user = User::where('email', $credentials['nik'])->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            // Cek apakah rolenya adalah karyawan
            if ($user->isKaryawan()) {
                $karyawan = $user->karyawan ?? Karyawan::firstOrCreate(
                    ['user_id' => $user->id],
                    ['nik' => 'KRY' . str_pad($user->id, 4, '0', STR_PAD_LEFT), 'role' => 'karyawan']
                );

                Auth::guard('karyawan')->login($karyawan, $ingat);
                Auth::guard('web')->login($user, $ingat);
                $request->session()->regenerate();

                return redirect()->intended(route('karyawan.dashboard'));
            }

            Auth::guard('web')->login($user, $ingat);
            $request->session()->regenerate();

            return redirect()->intended($this->tujuanAdmin());
        }

        // ----- 2) Coba sebagai Karyawan (tabel karyawans, login pakai NIK) -----
        $karyawan = Karyawan::with('user')->where('nik', $credentials['nik'])->first();

        if ($karyawan && $karyawan->user && Hash::check($credentials['password'], $karyawan->user->password)) {
            Auth::guard('karyawan')->login($karyawan, $ingat);
            Auth::guard('web')->login($karyawan->user, $ingat);
            $request->session()->regenerate();

            return redirect()->intended(route('karyawan.dashboard'));
        }

        // ----- 3) Tidak ketemu di keduanya -----
        return back()
            ->withErrors(['nik' => 'Email/nomor karyawan atau password salah.'])
            ->onlyInput('nik');
    }

    public function logout(Request $request)
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        } elseif (Auth::guard('karyawan')->check()) {
            Auth::guard('karyawan')->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Sesuaikan dengan route dashboard admin kamu yang sebenarnya kalau sudah dinamai
     * (mis. route('dashboard')). Untuk sekarang mengikuti link sidebar template:
     * href="{{ url('/dashboard') }}".
     */
    protected function tujuanAdmin(): string
    {
        return url('/admin');
    }
}
