#!/bin/sh
set -e

# Render memberi nomor port lewat variabel PORT
PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:cache
php artisan migrate --force

# Worker queue jalan di latar belakang (bayar otomatis + kirim Stars)
php artisan queue:work --sleep=2 --tries=1 &

exec apache2-foreground