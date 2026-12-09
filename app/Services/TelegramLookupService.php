<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TelegramLookupService
{
    /**
     * Cek apakah username Telegram benar-benar ada,
     * lewat halaman publik https://t.me/{username}.
     *
     * Hasil status:
     *  - found     : akun pengguna ditemukan (ada nama + foto)
     *  - not_found : username tidak terdaftar
     *  - not_user  : ternyata channel / grup / bot
     *  - error     : gagal menghubungi Telegram
     */
    public function lookup(string $username): array
    {
        $key = 'tg_lookup:' . strtolower($username);

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        try {
            $res = Http::timeout(8)
                ->withHeaders([
                    'User-Agent'      => 'Mozilla/5.0 (compatible; KhanoStore/1.0)',
                    'Accept-Language' => 'id,en;q=0.8',
                ])
                ->get('https://t.me/' . $username);
        } catch (\Throwable $e) {
            report($e);
            return ['status' => 'error'];
        }

        if (! $res->successful()) {
            return ['status' => 'error'];
        }

        $result = $this->parse($res->body(), $username);

        // Simpan sebentar supaya tidak bolak-balik ke t.me
        Cache::put($key, $result, now()->addMinutes($result['status'] === 'found' ? 30 : 5));

        return $result;
    }

    private function parse(string $html, string $username): array
    {
        // Akun yang ada punya nama tampilan: <div class="tgme_page_title">...</div>
        // Username yang tidak terdaftar tidak punya bagian ini.
        if (! preg_match('~<div class="tgme_page_title"[^>]*>(.*?)</div>~s', $html, $m)) {
            return ['status' => 'not_found'];
        }

        $name = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        // Channel / grup memakai judul "Telegram: View @..." dan menampilkan jumlah subscribers/members
        $isChannel = preg_match('~<title>\s*Telegram:\s*View~i', $html)
            || preg_match('~class="tgme_page_extra"[^>]*>[^<]*(subscriber|member|pelanggan|anggota)~i', $html);

        // Username bot selalu diakhiri "bot"
        $isBot = str_ends_with(strtolower($username), 'bot');

        if ($isChannel || $isBot) {
            return ['status' => 'not_user', 'name' => $name];
        }

        $photo = preg_match('~<img class="tgme_page_photo_image" src="([^"]+)"~', $html, $p)
            ? html_entity_decode($p[1])
            : null;

        return ['status' => 'found', 'name' => $name, 'photo' => $photo];
    }
}