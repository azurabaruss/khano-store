<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    // Kolom yang boleh diisi lewat Order::create([...])
    protected $fillable = [
        'invoice', 'stars', 'username', 'whatsapp', 'email', 'note',
        'method', 'amount', 'status', 'payment_reference', 'qr_string',
        'tx_hash', 'expires_at', 'paid_at', 'delivered_at',
    ];

    // Kolom yang tidak ikut terkirim saat model diubah jadi JSON (data sensitif/tidak perlu)
    protected $hidden = ['whatsapp', 'email', 'note'];

    // Konversi tipe otomatis saat dibaca dari database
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

    // Membuat nomor invoice unik, contoh: KS-20261202-4950
    public static function generateInvoice(): string
    {
        do {
            $invoice = 'KS-' . now()->format('Ymd') . '-' . random_int(1000, 9999);
        } while (self::where('invoice', $invoice)->exists());

        return $invoice;
    }
}