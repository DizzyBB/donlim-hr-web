<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => ['nullable', 'string'],
            'email' => ['nullable', 'string'],
            'nik' => ['nullable', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal berisi :max karakter.',
        ], [
            'login' => 'Email atau NIK',
            'email' => 'Email',
            'nik' => 'NIK',
            'password' => 'Kata sandi',
            'device_name' => 'Nama perangkat',
        ]);

        $identifier = trim((string) ($validated['login'] ?? $validated['email'] ?? $validated['nik'] ?? ''));

        if ($identifier === '') {
            return response()->json([
                'message' => 'Email atau NIK wajib diisi.',
            ], 422);
        }

        $user = str_contains($identifier, '@')
            ? User::where('email', $identifier)->first()
            : Karyawan::with('user')->where('nik', $identifier)->first()?->user;

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Kredensial tidak valid.',
            ], 401);
        }

        $tokenName = $validated['device_name'] ?? 'frontend-client';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'token_type' => 'Bearer',
            'token' => $token,
            'user' => $user->loadMissing(['roles', 'karyawan.departemen']),
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => $user->loadMissing(['roles', 'karyawan.departemen']),
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Berhasil logout.',
        ]);
    }
}
