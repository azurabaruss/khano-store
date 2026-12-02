<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\FragmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendStarsJob implements ShouldQueue
{
    use Queueable;

    // Hanya dicoba sekali: kalau gagal, dicek manual (supaya Stars tidak terkirim dobel)
    public int $tries = 1;

    public function __construct(public Order $order)
    {
    }

    public function handle(FragmentService $fragment): void
    {
        // "Klaim" order secara atomik: hanya lanjut kalau statusnya masih 'paid'.
        // Mencegah order yang sama diproses dua kali.
        $claimed = Order::where('id', $this->order->id)
            ->where('status', 'paid')
            ->update(['status' => 'sending']);

        if (! $claimed) {
            return;
        }

        try {
            $txHash = $fragment->sendStars($this->order);

            $this->order->update([
                'status'       => 'delivered',
                'tx_hash'      => $txHash,
                'delivered_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
            $this->order->update(['status' => 'failed']);
        }
    }
}