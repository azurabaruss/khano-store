<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    /**
     * POST /api/auth/telegram
     * Menerima data dari Telegram Login, memverifikasi tanda tangannya,
     * lalu membuat/memperbarui user dan memberi token Sanctum.
     */
    public function telegram(Request $request)
    {
        $data = $request->validate([
            'id'         => 'required|integer',
            'first_name' => 'required|string|max:64',
            'last_name'  => 'nullable|string|max:64',
            'username'   => 'nullable|string|max:32',
            'photo_url'  => 'nullable|url|max:255',
            'auth_date'  => 'required|integer',
            'hash'       => 'required|string|size:64',
        ]);

        // 1. Pastikan data benar-benar dari Telegram (bukan dikarang sendiri)
        if (! $this->validHash($request->except('hash'), $data['hash'])) {
            return response()->json(['message' => 'Data login Telegram tidak valid.'], 401);
        }

        // 2. Tolak data login lama (mencegah data curian dipakai ulang)
        if (time() - (int) $data['auth_date'] > 86400) {
            return response()->json(['message' => 'Sesi login kedaluwarsa, silakan masuk ulang.'], 401);
        }

        // 3. Stars dikirim berdasarkan username, jadi wajib punya username
        if (empty($data['username'])) {
            return response()->json([
                'message' => 'Akun Telegram kamu belum punya username. Buat dulu di Settings → Username, lalu coba lagi.',
            ], 422);
        }

        // 4. Cari user berdasarkan telegram_id, buat baru kalau belum ada
        $user = User::firstOrNew(['telegram_id' => $data['id']]);
        if (! $user->exists) {
            // nama hanya diisi saat pertama kali, supaya hasil edit di Profil tidak tertimpa
            $user->name = trim($data['first_name'] . ' ' . ($data['last_name'] ?? ''));
        }
        $user->username  = $data['username'];
        $user->photo_url = $data['photo_url'] ?? null;
        $user->save();

        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $user->toProfile(),
        ]);
    }

    /** POST /api/auth/logout — hapus token yang sedang dipakai */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Verifikasi sesuai dokumentasi Telegram:
     * data_check_string = semua field (kecuali hash) diurutkan, format "key=value", dipisah "\n"
     * secret_key       = SHA256(bot_token)
     * hash yang benar  = HMAC_SHA256(data_check_string, secret_key)
     */
    private function validHash(array $fields, string $hash): bool
    {
        $botToken = config('services.telegram.bot_token');
        if (! $botToken) {
            return false;
        }

        $fields = array_filter($fields, fn ($v) => $v !== null && $v !== '');
        ksort($fields);

        $checkString = collect($fields)
            ->map(fn ($value, $key) => "{$key}={$value}")
            ->implode("\n");

        $secretKey = hash('sha256', $botToken, true);
        $expected  = hash_hmac('sha256', $checkString, $secretKey);

        return hash_equals($expected, $hash);
    }
}