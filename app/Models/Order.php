<?php

namespace App\Models;

use App\Jobs\NotifyOrderTelegramJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'invoice', 'stars', 'username', 'whatsapp', 'email', 'note', 'method', 'amount',
        'status', 'payment_reference', 'qr_string', 'tx_hash',
        'expires_at', 'paid_at', 'delivered_at',
    ];

    protected $hidden = ['whatsapp', 'email', 'note'];

    protected function casts(): array
    {
        return [
            'stars'        => 'integer',
            'amount'       => 'integer',
            'expires_at'   => 'datetime',
            'paid_at'      => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * Setiap status pesanan berubah, kirim nota ke Telegram pembeli (khusus yang login).
     * Tidak perlu mengubah SendStarsJob / webhook: cukup lewat event model ini.
     */
    protected static function booted(): void
    {
        static::updated(function (Order $order) {
            if (! $order->user_id || ! $order->wasChanged('status')) {
                return;
            }
            if (in_array($order->status, ['delivered', 'failed'], true)) {
                NotifyOrderTelegramJob::dispatch($order->id, $order->status);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function generateInvoice(): string
    {
        do {
            $invoice = 'KS-' . now()->format('Ymd') . '-' . random_int(1000, 9999);
        } while (self::where('invoice', $invoice)->exists());

        return $invoice;
    }

    /** Bentuk data untuk halaman Riwayat Transaksi */
    public function toHistory(): array
    {
        return [
            'invoice'   => $this->invoice,
            'stars'     => $this->stars,
            'username'  => $this->username,
            'method'    => $this->method,
            'amount'    => $this->amount,
            'status'    => $this->status,
            'txHash'    => $this->tx_hash,
            'createdAt' => $this->created_at->getTimestampMs(),
        ];
    }
}