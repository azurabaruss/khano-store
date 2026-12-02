<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    // Harga paket katalog (harus sama dengan CONFIG.groups di shop.html)
    private const CATALOG = [
        50 => 15000, 100 => 29000, 150 => 44000,
        250 => 72500, 350 => 101500, 500 => 143000,
        750 => 215000, 1000 => 285000, 1500 => 427000,
    ];

    // Biaya tambahan per metode pembayaran
    private const METHOD_FEE = ['qris' => 0];

    // Hitung harga di SERVER, jangan percaya angka dari browser
    private function priceFor(int $stars): int
    {
        if (isset(self::CATALOG[$stars])) {
            return self::CATALOG[$stars];
        }

        $rate = match (true) {
            $stars >= 1500 => 284,
            $stars >= 1000 => 285,
            $stars >= 500  => 286,
            $stars >= 250  => 290,
            default        => 300,
        };

        return $stars * $rate;
    }

    // POST /api/orders — buat pesanan baru
    public function store(Request $request)
    {
        $data = $request->validate([
            'stars'    => ['required', 'integer', 'min:50', 'max:100000'],
            'username' => ['required', 'string', 'regex:/^[A-Za-z][A-Za-z0-9_]{3,31}$/'],
            'whatsapp' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9]{7,12}$/'],
            'email'    => ['nullable', 'email', 'max:255'],
            'note'     => ['nullable', 'string', 'max:500'],
            'method'   => ['required', 'in:' . implode(',', array_keys(self::METHOD_FEE))],
        ]);

        $amount = $this->priceFor($data['stars']) + self::METHOD_FEE[$data['method']];

        $order = Order::create([
            ...$data,
            'invoice'    => Order::generateInvoice(),
            'amount'     => $amount,
            'status'     => 'pending',
            'expires_at' => now()->addMinutes(15),
        ]);

        // TODO (langkah Duitku): minta QRIS ke Duitku di sini, simpan payment_reference & qr_string

        return response()->json([
            'invoice'   => $order->invoice,
            'status'    => $order->status,
            'amount'    => $order->amount,
            'qrImage'   => null,
            'expiresAt' => $order->expires_at->getTimestampMs(),
        ], 201);
    }

    // GET /api/orders/{invoice} — cek status pesanan
    public function show(string $invoice)
    {
        $order = Order::where('invoice', $invoice)->firstOrFail();

        // Tandai kedaluwarsa kalau sudah lewat batas waktu dan belum dibayar
        if ($order->status === 'pending' && $order->expires_at->isPast()) {
            $order->update(['status' => 'expired']);
        }

        return response()->json([
            'invoice' => $order->invoice,
            'status'  => $order->status,
            'txHash'  => $order->tx_hash,
        ]);
    }

    // POST /api/orders/{invoice}/cancel — batalkan pesanan yang belum dibayar
    public function cancel(string $invoice)
    {
        $order = Order::where('invoice', $invoice)->firstOrFail();

        if ($order->status !== 'pending') {
            return response()->json(['message' => 'Pesanan tidak bisa dibatalkan.'], 422);
        }

        $order->update(['status' => 'expired']);

        return response()->json(['ok' => true]);
    }
}