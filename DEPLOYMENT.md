# Panduan Hosting Laravel — Laatansa Monitoring

Aplikasi ini kompatibel dengan hosting Laravel standar (shared hosting/cPanel, VPS, maupun cloud hosting) dan tetap bisa dijalankan lokal memakai Docker Compose.

## Kebutuhan Server

- PHP **8.2+** (disarankan 8.4)
- Ekstensi PHP: `pdo_mysql`, `gd` (untuk membuat gambar QR PNG), `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `curl`
- MySQL/MariaDB
- Composer 2
- Web server dengan document root diarahkan ke folder **`public/`**

## Langkah Deploy

1. Upload/clone project, lalu arahkan document root domain/subdomain ke folder `public/`.
   - Jika panel hosting tidak mengizinkan mengubah document root, file `.htaccess` di root project sudah disiapkan untuk meneruskan request ke `public/` (membutuhkan `mod_rewrite` Apache).
2. Install dependency produksi:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
3. Salin konfigurasi dan sesuaikan nilainya:
   ```bash
   cp .env.example .env
   ```
   Wajib diisi:
   - `APP_URL=https://domain-anda.com`
   - `BASE_URL=https://domain-anda.com` (URL yang ditanam di QR Code)
   - `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `APP_KEY` dibuat dengan `php artisan key:generate`
   - `APP_DEBUG=false`, `APP_ENV=production`
   - `SESSION_SECURE_COOKIE=true` bila memakai HTTPS (set `false` bila masih HTTP agar login/session berfungsi)
4. Pastikan folder berikut dapat ditulis oleh web server/PHP:
   - `storage/`
   - `bootstrap/cache/`
   - `storage/app/qrcodes/` (dibuat otomatis; lokasi default file QR Code)
5. Jalankan migrasi dan seed akun awal:
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   ```
   Seed hanya membuat akun yang password-nya diisi lewat environment `SEED_ADMIN_PASSWORD`, `SEED_ONLINE_PASSWORD`, `SEED_OP_SPANDUK_PASSWORD`, `SEED_OP_STIKER_PASSWORD`, `SEED_OP_A3_PASSWORD`, `SEED_QC_PASSWORD`. Kosongkan jika tidak ingin membuat akun bawaan.
6. Optimasi production:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
   Setelah mengubah `.env`, jalankan `php artisan config:clear` lalu `php artisan config:cache` kembali.

## Catatan Penting

- **File QR Code** disimpan di `storage/app/qrcodes` dan tetap diakses publik melalui URL `/static/qrcodes/<token>.png` (ditangani route Laravel), sehingga tidak bergantung pada izin tulis folder `public/`.
- **Sinkronisasi QR otomatis**: saat `BASE_URL` berubah, QR Code pesanan lama dibuat ulang otomatis pada request berikutnya (ditandai file `.base_url` di folder QR).
- **Zona waktu**: database menyimpan waktu UTC; tampilan dan filter periode memakai WIB (UTC+7).
- **Session/Cache/Queue**: default memakai driver `database` (tabel sudah tersedia di migrasi). Jika hosting tidak nyaman dengan session database, Anda dapat memakai `SESSION_DRIVER=file` dan `CACHE_STORE=file`; pastikan `storage/framework/sessions` dan `storage/framework/cache` dapat ditulis.
- Jangan menjalankan `php artisan serve` di hosting produksi; gunakan web server (Apache/Nginx/LiteSpeed) yang mengarah ke `public/`.
- Docker Compose di project ini hanya untuk lingkungan lokal/self-hosted dan tidak diperlukan di hosting.
