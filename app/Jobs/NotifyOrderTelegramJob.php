<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\TelegramNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Kirim nota pesanan ke chat Telegram pembeli yang login.
 * $event: created (pesanan dibuat) | delivered (Stars terkirim) | failed (pengiriman gagal)
 */
class NotifyOrderTelegramJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(public int $orderId, public string $event)
    {
    }

    public function handle(TelegramNotifier $tg): void
    {
        $order = Order::with('user')->find($this->orderId);
        $chatId = $order?->user?->telegram_id;
        if (! $chatId) {
            return; // pembeli tamu, tidak ada chat tujuan
        }

        $text = match ($this->event) {
            'created'   => $this->created($order),
            'delivered' => $this->delivered($order),
            'failed'    => $this->failed($order),
            default     => null,
        };

        if ($text) {
            $tg->send($chatId, $text);
        }
    }

    private function created(Order $o): string
    {
        return "🧾 <b>Pesanan dibuat</b>\n\n"
            . "Invoice: <code>{$this->e($o->invoice)}</code>\n"
            . "Paket: <b>" . $this->num($o->stars) . " Stars</b>\n"
            . "Penerima: @{$this->e($o->username)}\n"
            . "Total: <b>{$this->rp($o->amount)}</b>\n\n"
            . "Bayar lewat QRIS sebelum <b>{$this->time($o->expires_at)}</b>. "
            . "Nota lengkap dikirim ke chat ini setelah Stars terkirim.";
    }

    private function delivered(Order $o): string
    {
        $url = rtrim(config('app.url'), '/') . '/shop.html#/riwayat';

        return "✅ <b>Stars berhasil terkirim!</b>\n\n"
            . "<b>NOTA PEMBELIAN</b>\n"
            . "Invoice: <code>{$this->e($o->invoice)}</code>\n"
            . "Paket: " . $this->num($o->stars) . " Telegram Stars\n"
            . "Penerima: @{$this->e($o->username)}\n"
            . "Metode: " . strtoupper($this->e($o->method)) . "\n"
            . "Total bayar: <b>{$this->rp($o->amount)}</b>\n"
            . "Dibayar: {$this->time($o->paid_at)}\n"
            . "Terkirim: {$this->time($o->delivered_at ?? now())}\n"
            // hash simulasi (FAKE-...) tidak ditampilkan, hanya hash transaksi TON asli
            . ($o->tx_hash && ! str_starts_with($o->tx_hash, 'FAKE') ? "Bukti: <code>{$this->e($o->tx_hash)}</code>\n" : '')
            . "\nRiwayat lengkap: {$url}\n"
            . "Terima kasih sudah belanja di " . $this->e(config('app.name')) . " ⭐";
    }

    private function failed(Order $o): string
    {
        return "⚠️ <b>Pengiriman Stars gagal</b>\n\n"
            . "Invoice: <code>{$this->e($o->invoice)}</code>\n"
            . "Paket: " . $this->num($o->stars) . " Stars ke @{$this->e($o->username)}\n\n"
            . "Pembayaran kamu aman. Admin akan mengirim ulang atau mengembalikan dana sesuai kebijakan refund.";
    }

    private function e(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function num(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    private function rp(int $n): string
    {
        return 'Rp ' . $this->num($n);
    }

    private function time($dt): string
    {
        return $dt ? $dt->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB' : '-';
    }
}