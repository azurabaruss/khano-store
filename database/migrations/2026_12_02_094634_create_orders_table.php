<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Nomor invoice, contoh: KS-20261202-4950. Unique supaya tidak ada dua order dengan nomor sama.
            $table->string('invoice', 32)->unique();

            // Data pesanan
            $table->unsignedInteger('stars');          // jumlah Stars, tidak mungkin negatif
            $table->string('username', 32);            // username Telegram tujuan, tanpa @ (maks 32 karakter)
            $table->string('whatsapp', 20);
            $table->string('email')->nullable();       // opsional di form
            $table->text('note')->nullable();          // catatan bebas, bisa panjang → text

            // Pembayaran
            $table->string('method', 20);              // qris / gopay / bcava
            $table->unsignedInteger('amount');         // total rupiah (tanpa desimal)
            $table->string('status', 20)->default('pending')->index(); // index karena sering dicari per status
            $table->string('payment_reference')->nullable(); // ID transaksi dari Duitku, baru ada setelah request ke Duitku
            $table->text('qr_string')->nullable();     // data QRIS dari Duitku (panjang) → text

            // Pengiriman Stars
            $table->string('tx_hash')->nullable();     // hash transaksi TON, baru ada setelah terkirim

            // Waktu-waktu penting
            $table->timestamp('expires_at');           // batas waktu bayar
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('delivered_at')->nullable();

            $table->timestamps();                      // created_at & updated_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};