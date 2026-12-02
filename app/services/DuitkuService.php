<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DuitkuService
{
    private function baseUrl(): string
    {
        return config('services.duitku.sandbox')
            ? 'https://sandbox.duitku.com'
            : 'https://passport.duitku.com';
    }

    // Minta transaksi QRIS ke Duitku untuk satu order
    public function createQris(Order $order): array
    {
        $code = config('services.duitku.merchant_code');
        $key  = config('services.duitku.api_key');

        $payload = [
            'merchantCode'    => $code,
            'paymentAmount'   => $order->amount,
            'paymentMethod'   => config('services.duitku.qris_method'),
            'merchantOrderId' => $order->invoice,
            'productDetails'  => "{$order->stars} Telegram Stars untuk @{$order->username}",
            'email'           => $order->email ?: config('services.duitku.fallback_email'),
            'phoneNumber'     => $order->whatsapp,
            'customerVaName'  => config('app.name'),
            'callbackUrl'     => config('services.duitku.callback_url'),
            'returnUrl'       => config('app.url') . '/shop.html#/pay',
            'expiryPeriod'    => 15, // menit
            'signature'       => md5($code . $order->invoice . $order->amount . $key),
        ];

        $res = Http::timeout(20)->acceptJson()
            ->post($this->baseUrl() . '/webapi/api/merchant/v2/inquiry', $payload);

        if (! $res->successful() || $res->json('statusCode') !== '00') {
            throw new RuntimeException('Duitku: ' . ($res->json('statusMessage') ?? $res->body()));
        }

        return $res->json();
    }

    // Cek keaslian callback dari Duitku (dipakai di tahap berikutnya)
    public function validCallback(array $data): bool
    {
        $expected = md5(
            config('services.duitku.merchant_code')
            . ($data['amount'] ?? '')
            . ($data['merchantOrderId'] ?? '')
            . config('services.duitku.api_key')
        );

        return hash_equals($expected, (string) ($data['signature'] ?? ''));
    }
}