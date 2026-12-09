<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

// Pembeli virtual untuk demo: mengirim callback "lunas" ke webhook sendiri.
// HANYA aktif di lingkungan lokal + sandbox.
class SimulatePaymentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public Order $order)
    {
    }

    public function handle(): void
    {
        // Pengaman: jangan pernah jalan di produksi
        if (! app()->environment('local') || ! config('services.duitku.sandbox')) {
            return;
        }

        $order = $this->order->fresh();
        if ($order->status !== 'pending') {
            return; // sudah dibayar / dibatalkan / kedaluwarsa
        }

        $code = config('services.duitku.merchant_code');
        $key  = config('services.duitku.api_key');

        // Format & signature sama persis dengan callback asli Duitku
        $res = Http::asForm()->timeout(15)->post(url('/api/webhook/duitku'), [
            'merchantCode'    => $code,
            'amount'          => $order->amount,
            'merchantOrderId' => $order->invoice,
            'resultCode'      => '00',
            'reference'       => $order->payment_reference ?? 'SIM-' . $order->invoice,
            'signature'       => md5($code . $order->amount . $order->invoice . $key),
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('Simulasi pembayaran gagal: ' . $res->status() . ' ' . $res->body());
        }
    }
}