<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Kirim pesan dari bot ke chat Telegram pengguna.
 * Bisa dipakai karena saat login pengguna memberi izin "kirim pesan" (request_access: write).
 */
class TelegramNotifier
{
    public function send(int|string $chatId, string $html): bool
    {
        $token = config('services.telegram.bot_token');
        if (! $token) {
            Log::warning('TelegramNotifier: TELEGRAM_BOT_TOKEN belum diisi');
            return false;
        }

        $res = Http::timeout(10)->asJson()->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id'              => $chatId,
            'text'                 => $html,
            'parse_mode'           => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
        ]);

        if (! $res->ok()) {
            // 403 = pengguna memblokir bot / belum memberi izin. Tidak perlu diulang.
            Log::warning('TelegramNotifier gagal', ['chat_id' => $chatId, 'status' => $res->status(), 'body' => $res->json('description')]);
            return false;
        }

        return true;
    }
}