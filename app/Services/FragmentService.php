<?php

namespace App\Services;

use App\Models\Order;
use RuntimeException;

class FragmentService
{
    // Kirim Stars ke username order, kembalikan hash transaksi TON
    public function sendStars(Order $order): string
    {
        return match (config('services.fragment.mode')) {
            'fake'  => $this->fake($order),
            'real'  => $this->real($order),
            default => throw new RuntimeException('FRAGMENT_MODE tidak dikenal'),
        };
    }

    // Mode simulasi: tidak membeli apa pun, hanya pura-pura berhasil
    private function fake(Order $order): string
    {
        sleep(3); // meniru waktu proses di blockchain

        return 'FAKE-' . bin2hex(random_bytes(16));
    }

    // Mode asli: belum dipakai (website demo)
    private function real(Order $order): string
    {
        throw new RuntimeException('Mode real belum diimplementasikan');
    }
}