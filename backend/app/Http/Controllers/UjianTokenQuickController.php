<?php

namespace App\Http\Controllers;

use App\Models\UjianToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UjianTokenQuickController extends Controller
{
    /**
     * Menyimpan token baru secara instan via modal tanpa reload/redirect.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ujian_id' => 'required|exists:ujians,id',
            'token' => 'required|string|max:50',
            'keterangan' => 'nullable|string|max:255',
            'kuota_penggunaan' => 'nullable|integer|min:1',
            'masa_berlaku_mulai' => 'nullable|date',
            'masa_berlaku_selesai' => 'nullable|date|after_or_equal:masa_berlaku_mulai',
            'is_active' => 'boolean',
        ], [
            'token.required' => __('Kode token wajib diisi.'),
            'masa_berlaku_selesai.after_or_equal' => __('Waktu berakhir harus setelah atau sama dengan waktu mulai.'),
        ]);

        $tokenStr = strtoupper(trim($validated['token']));

        // Cek duplikasi token
        if (UjianToken::where('token', $tokenStr)->exists()) {
            return response()->json([
                'message' => __('Kode token :token sudah terdaftar. Silakan gunakan kode acak lain.', ['token' => $tokenStr]),
                'errors' => [
                    'token' => [__('Kode token :token sudah terdaftar.', ['token' => $tokenStr])],
                ],
            ], 422);
        }

        $token = UjianToken::create([
            'ujian_id' => $validated['ujian_id'],
            'token' => $tokenStr,
            'keterangan' => $validated['keterangan'] ?? null,
            'kuota_penggunaan' => $validated['kuota_penggunaan'] ?? null,
            'masa_berlaku_mulai' => $validated['masa_berlaku_mulai'] ?? null,
            'masa_berlaku_selesai' => $validated['masa_berlaku_selesai'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'message' => __('Token :token berhasil dibuat!', ['token' => $token->token]),
            'token' => [
                'id' => $token->id,
                'token' => $token->token,
                'keterangan' => $token->keterangan ?: '-',
                'status' => __($token->status_label),
                'status_color' => $token->status_color,
                'jumlah_digunakan' => $token->jumlah_digunakan,
                'kuota_penggunaan' => $token->kuota_penggunaan,
                'is_active' => (bool) $token->is_active,
                'masa_berlaku_mulai' => $token->masa_berlaku_mulai ? $token->masa_berlaku_mulai->format('d/m/Y H:i') : null,
                'masa_berlaku_selesai' => $token->masa_berlaku_selesai ? $token->masa_berlaku_selesai->format('d/m/Y H:i') : null,
            ],
        ]);
    }
}
