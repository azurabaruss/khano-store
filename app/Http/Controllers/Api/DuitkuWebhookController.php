<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendStarsJob;
use App\Models\Order;
use App\Services\DuitkuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DuitkuWebhookController extends Controller
{
    public function __invoke(Request $request, DuitkuService $duitku)
    {
        $data = $request->all();
        Log::info('Duitku callback', $data);

        // 1. Pastikan benar-benar dari Duitku
        if (! $duitku->validCallback($data)) {
            return response('Invalid signature', 403);
        }

        // 2. Cari order-nya
        $order = Order::where('invoice', $data['merchantOrderId'] ?? '')->first();
        if (! $order) {
            return response('Order not found', 404);
        }

        // 3. Nominal harus sama persis
        if ((int) round((float) ($data['amount'] ?? 0)) !== $order->amount) {
            return response('Amount mismatch', 422);
        }

        // 4. Idempotent: jangan proses ulang callback yang sama
        if (! in_array($order->status, ['pending', 'expired'])) {
            return response('OK');
        }

        // 5. Update status
        if (($data['resultCode'] ?? '') === '00') {
            $order->update([
                'status'            => 'paid',
                'paid_at'           => now(),
                'payment_reference' => $data['reference'] ?? $order->payment_reference,
            ]);

            SendStarsJob::dispatch($order); // kirim Stars di belakang layar
        } else {
            $order->update(['status' => 'failed']);
        }

        return response('OK');
    }
}