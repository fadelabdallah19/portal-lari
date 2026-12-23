# Portal Lari

Portal event lari berbasis **Laravel + Inertia.js + React** untuk mengelola direktori event, pendaftaran peserta, pembayaran sandbox, tiket/QR, race pack, serta hasil lomba.

Aplikasi ini disiapkan untuk kebutuhan demo. Pembayaran masih menggunakan mode sandbox, email default ditulis ke log, dan scheduler/queue dijalankan melalui endpoint cron yang dilindungi secret.

## Daftar Isi

- [Fitur](#fitur)
- [Tech Stack](#tech-stack)
- [Kebutuhan](#kebutuhan)
- [Instalasi](#instalasi)
- [Akun Demo](#akun-demo)
- [Konfigurasi Penting](#konfigurasi-penting)
- [Perintah Pengembangan](#perintah-pengembangan)
- [Testing](#testing)
- [Struktur Proyek](#struktur-proyek)
- [Alur Demo Cepat](#alur-demo-cepat)
- [Deployment](#deployment)
- [Batasan Demo](#batasan-demo)
- [Lisensi](#lisensi)

## Fitur

### Publik

- Direktori event dengan status, kota, kategori, dan harga aktif.
- Detail event, jadwal, lokasi, dan kategori lomba.
- Halaman hasil lomba publik dengan peringkat per kategori.
- Unduh route event dalam format GPX.

### Pelari / Peserta

- Registrasi akun dan login.
- Checkout event dengan kategori dan price tier aktif.
- Hanya akun dengan role **runner** yang dapat melakukan checkout.
- Simulasi pembayaran sandbox dan pembayaran QRIS / Virtual Account melalui Midtrans Sandbox.
- E-ticket PDF dengan QR code, jadwal zona waktu venue, dan status pembayaran.
- Tambahkan jadwal event ke kalender (`.ics`).
- Surat kuasa pengambilan race pack.
- Riwayat tiket dan status pendaftaran.

### EO / Penyelenggara

- Pengajuan profil organizer beserta dokumen pendukung.
- Dashboard EO dengan ringkasan event dan pendapatan.
- Kelola event: draft, submit review, publikasi, pembatalan, dan pengaturan acara.
- Kelola kategori, price tier, promo code, RPC slot, dan penugasan staff.
- Kelola race pack, stok jersey, dan status pengambilan.
- Ekspor peserta ke CSV.
- Kirim pengingat dan pengumuman.
- Impor hasil lomba per kategori.
- Refund order melalui Midtrans untuk pembayaran Midtrans, atau pembaruan lokal untuk pembayaran non-Midtrans, serta unduh bukti serah terima race pack.

### Admin Platform

- Dashboard dengan ringkasan organizer, event, peserta lunas, dan pendapatan.
- Kelola seluruh pesanan dan proses refund order.
- Review pengajuan organizer dan dokumennya.
- Review event, termasuk jadwal dan dokumen event.
- Pembatalan event oleh admin.
- Kelola user dan role global.
- Review permintaan staff RPC dari EO.
- Kelola master data: kota, jarak, dan ukuran jersey.
- Audit log aktivitas penting.

### Petugas RPC

- Dashboard petugas RPC.
- Scan QR tiket peserta.
- Serah terima race pack.
- Unggah bukti handover (wajib untuk perwakilan, opsional untuk peserta sendiri).
- Sinkronisasi data scan/handover.

## Tech Stack

- **Backend:** Laravel 13, PHP 8.3+ (disarankan 8.5)
- **Frontend:** Inertia.js v3, React 19, TypeScript, Tailwind CSS v4
- **Build:** Vite+ (`vite-plus`)
- **Auth:** Laravel Fortify
- **Routing frontend:** Laravel Wayfinder
- **Testing:** Pest 5
- **Analisis statis:** PHPStan + Larastan
- **Formatter:** Laravel Pint
- **Database:** SQLite (default), PostgreSQL, atau MySQL
- **Storage:** disk lokal atau S3-compatible (AWS S3, Cloudflare R2, Supabase Storage)
- **Queue/Cache/Session:** database

## Kebutuhan

- PHP 8.3 atau lebih baru
- Composer 2
- Node.js 20+ dan npm
- SQLite, PostgreSQL, atau MySQL
- (Opsional) bucket S3-compatible untuk penyimpanan dokumen

## Instalasi

### 1. Clone dan install dependency

```bash
git clone <repository-url> portal-lari
cd portal-lari
composer install
cp .env.example .env
php artisan key:generate
```

### 2. Siapkan database SQLite (paling cepat)

```bash
touch database/database.sqlite
```

Pastikan `.env` berisi:

```dotenv
DB_CONNECTION=sqlite
```

### 3. Atau gunakan PostgreSQL/MySQL

Contoh PostgreSQL:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=portal_lari
DB_USERNAME=postgres
DB_PASSWORD=
```

Contoh MySQL:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=portal_lari
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Migrasi dan seed data demo

```bash
php artisan migrate --seed
```

Perintah ini membuat:

- akun admin, EO, dan petugas RPC
- master data kota, jarak, dan ukuran jersey
- tiga event demo beserta kategori, harga, race pack, dan RPC slot

### 5. Install frontend dan build

```bash
npm install
npm run build
```

### 6. Jalankan aplikasi

```bash
composer run dev
```

Atau jalankan server dan Vite secara terpisah:

```bash
php artisan serve
npm run dev
```

Aplikasi berjalan di `http://localhost:8000`.

### Setup cepat

Alternatif langkah 1–5:

```bash
touch database/database.sqlite
composer setup
php artisan db:seed
```

`composer setup` menyiapkan dependency, `.env`, key, migrasi, dan build frontend. `php artisan db:seed` menambahkan akun demo dan event contoh.

## Akun Demo

| Role           | Email               | Password   |
| -------------- | ------------------- | ---------- |
| Admin          | `admin@portal.test` | `password` |
| EO / Organizer | `eo@portal.test`    | `password` |
| Petugas RPC    | `staff@portal.test` | `password` |

Untuk akun pelari, lakukan registrasi baru. Jika `FORTIFY_AUTO_VERIFY_REGISTRATION=true`, akun langsung terverifikasi tanpa email.

## Konfigurasi Penting

### Verifikasi email

```dotenv
FORTIFY_AUTO_VERIFY_REGISTRATION=true
```

Gunakan `true` untuk demo agar registrasi tidak membutuhkan email verifikasi. Untuk aplikasi produksi nyata, gunakan `false`.

### Penyimpanan dokumen

Default aplikasi memakai disk lokal:

```dotenv
FILESYSTEM_DISK=local
```

Untuk menyimpan dokumen organizer dan bukti handover di object storage:

```dotenv
FILESYSTEM_DISK=s3
S3_ACCESS_KEY_ID=
S3_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=ap-southeast-1
AWS_BUCKET=
AWS_ENDPOINT=
AWS_URL=
AWS_USE_PATH_STYLE_ENDPOINT=true
```

`S3_ACCESS_KEY_ID` dan `S3_SECRET_ACCESS_KEY` adalah alias opsional untuk kredensial. Gunakan nama ini saat deploy ke Vercel, karena Vercel tidak meneruskan `AWS_ACCESS_KEY_ID` dan `AWS_SECRET_ACCESS_KEY` ke container runtime. Jika alias tidak diisi, aplikasi tetap membaca `AWS_ACCESS_KEY_ID` dan `AWS_SECRET_ACCESS_KEY` seperti biasa.

Contoh endpoint Supabase Storage:

```text
https://<project-ref>.storage.supabase.co/storage/v1/s3
```

Gunakan bucket **private**. Akses dokumen tetap melalui route Laravel yang sudah memiliki otorisasi.

### Pembayaran sandbox

```dotenv
PAYMENT_SANDBOX=true
PAYMENT_WEBHOOK_SECRET=
PAYMENT_FEE=0
```

Pembayaran dapat disimulasikan dari halaman order. Untuk demo yang berjalan di produksi, set `PAYMENT_SANDBOX=true` agar tombol simulasi tetap tersedia. Integrasi payment gateway produksi belum termasuk dalam lingkup demo.

### Midtrans Sandbox (QRIS / Virtual Account)

Untuk menampilkan simulasi QRIS dan VA melalui Midtrans tanpa uang sungguhan:

```dotenv
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxx
MIDTRANS_SIGNATURE_SECRET_KEY=xxxxxxxx
MIDTRANS_IS_PRODUCTION=false
PAYMENT_SANDBOX=false
```

- Halaman pembayaran akan menampilkan tombol **Bayar QRIS / VA** yang mengarahkan peserta ke halaman Midtrans Snap Sandbox.
- Metode yang dibatasi di `config/payments.php` hanya QRIS (`other_qris`) dan Virtual Account bank (`bca_va`, `bni_va`, `bri_va`, `permata_va`, `cimb_va`, `echannel`, `other_va`). Pastikan channel tersebut aktif di dashboard Midtrans Sandbox.
- Atur **Payment Notification URL** di dashboard Midtrans Sandbox ke `https://<domain-aplikasi>/payments/midtrans/webhook`.
- Mulai 28 Oktober 2026, Midtrans memisahkan **Signature Secret Key** dari Server Key untuk verifikasi `signature_key` webhook. Ambil nilainya di **Settings → Access Keys → tab Payment → Signature Secret Key**. `MIDTRANS_SERVER_KEY` tetap dipakai untuk membuat transaksi Snap; `MIDTRANS_SIGNATURE_SECRET_KEY` dipakai untuk verifikasi webhook (fallback ke Server Key bila kosong).
- Webhook Midtrans diverifikasi dengan signature SHA512 dan diproses melalui `HandlePaymentWebhook`, sehingga order, BIB, audit log, dan tiket tetap memakai alur yang sama.
- Command `payments:reconcile` (berjalan otomatis lewat scheduler) menanyakan status transaksi pending ke API Midtrans sebagai cadangan jika webhook terlambat atau gagal diterima. Gunakan `php artisan payments:reconcile --order=KODE-ORDER` untuk memeriksa satu order.
- Refund order yang memiliki pembayaran Midtrans diproses melalui API refund Midtrans terlebih dahulu; jika API gagal, status lokal tidak diubah dan pesan error ditampilkan.
- Untuk pengujian lokal, gunakan tunnel publik (misalnya ngrok/cloudflared) untuk URL notifikasi. Jika `MIDTRANS_SERVER_KEY` kosong, tombol simulasi sandbox lama tetap tersedia sebagai fallback.

### Queue, email, dan scheduler

```dotenv
QUEUE_CONNECTION=database
MAIL_MAILER=log
CRON_SECRET=
```

Default demo menulis email ke log. Untuk benar-benar mengirim email, isi konfigurasi SMTP (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`) atau provider mail lain yang didukung Laravel.

Di produksi Vercel, endpoint `GET /cron` dilindungi bearer token `CRON_SECRET`. Vercel Cron sesuai `vercel.json` memanggilnya setiap hari sebagai backstop (paket Hobby hanya mengizinkan cron harian). Selama ada trafik web di production, middleware `RunScheduledTasksAfterResponse` juga menjalankan tugas yang sudah jatuh tempo maksimal setiap 5 menit setelah response terkirim. Endpoint `/cron` dan jalur trafik tersebut menjalankan `schedule:run` lalu memproses antrean dengan `queue:work --stop-when-empty`. Untuk jadwal ketat setiap 5 menit di luar trafik, gunakan paket Vercel Pro atau cron eksternal yang memanggil `/cron` dengan bearer `CRON_SECRET`. Scheduler menjalankan:

- `orders:expire` setiap 5 menit
- `payments:reconcile` setiap 5 menit
- `events:send-reminders` setiap hari
- `privacy:purge-proofs` setiap hari

Untuk lokal, jalankan scheduler dan queue worker secara manual:

```bash
php artisan schedule:work
php artisan queue:work
```

Atau uji endpoint cron dengan header `Authorization: Bearer <CRON_SECRET>` ke `/cron`.

### Kesehatan, header keamanan, dan proxy

- `GET /health` mengembalikan status JSON `200` jika koneksi database sehat dan `503` jika tidak. Arahkan uptime monitor eksternal ke endpoint ini (atau `/up` untuk pengecekan hidup dasar).
- Middleware `SecurityHeaders` menambahkan `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `Content-Security-Policy`, dan HSTS saat `APP_ENV=production`.
- `TRUSTED_PROXIES` di `config/trustedproxy.php` mengatur proxy tepercaya. Default `*` sesuai edge proxy Vercel; isi daftar IP/CIDR dipisahkan koma jika aplikasi berada di balik proxy lain.

### Zona waktu

- Waktu event disimpan dalam **UTC**.
- UI menampilkan waktu sesuai zona waktu browser.
- E-ticket PDF menampilkan waktu sesuai zona venue: **WIB**, **WITA**, atau **WIT**.

### Performa dan caching

- `vercel.json` menempatkan container di region **`sin1` (Singapore)** agar dekat dengan database dan storage Supabase.
- Asset build (`/build/*`) dan `/favicon.svg` memakai header cache immutable di CDN Vercel.
- Data direktori event publik (`/` dan `/events`) di-cache selama **60 detik**; perubahan event atau kuota bisa terlihat terlambat maksimal 60 detik.
- Koordinat rute GPX di-cache selama **1 jam** per event dan path file, sehingga halaman detail event tidak membaca storage di setiap request.

## Perintah Pengembangan

```bash
# Menjalankan server, Vite, dan proses dev lain
composer run dev

# Frontend saja
npm run dev
npm run build

# Generate ulang helper route Wayfinder (termasuk varian form)
php artisan wayfinder:generate --with-form

# Menjalankan queue worker
php artisan queue:work

# Formatter PHP
vendor/bin/pint --dirty --format agent

# Analisis statis
vendor/bin/phpstan analyse --memory-limit=512M
```

## Testing

```bash
# Seluruh pemeriksaan CI: format, lint, TypeScript, PHPStan, dan test
composer ci:check

# Test saja
php artisan test --compact

# Test file tertentu
php artisan test --compact tests/Feature/Tickets/TicketTest.php
```

Test suite mencakup alur autentikasi, event, checkout, tiket, RPC, admin, organizer, pembatalan event, dan storage.

## Struktur Proyek

```text
app/
  Actions/              Aksi domain (checkout, tiket, event, audit, dll.)
  Enums/                Enum status dan role
  Http/Controllers/     Controller web
  Models/               Model Eloquent
  Services/             Service pendukung (QR, PDF, dll.)
  Policies/             Otorisasi
resources/js/
  pages/                Halaman Inertia React
  components/           Komponen UI
  actions/              Helper controller dari Wayfinder
  routes/               Helper named route dari Wayfinder
routes/web.php          Definisi route utama
database/
  migrations/           Skema database
  seeders/              Data master dan demo
tests/Feature/          Feature test Pest
```

## Alur Demo Cepat

1. Login sebagai **admin** → review organizer/event, lalu coba batalkan event.
2. Login sebagai **EO** → kelola event, lihat pendapatan, dan coba refund order.
3. Registrasi akun **pelari** → checkout event → simulasi pembayaran → unduh e-ticket.
4. Login sebagai **petugas RPC** → scan QR tiket → serah terima race pack → unggah bukti.
5. Login sebagai **EO** → unduh bukti handover dan cek status race pack.

## Deployment

Demo produksi berjalan di **https://portallari.vercel.app**. Konfigurasi container untuk Vercel tersedia di `Dockerfile.vercel`, `Caddyfile`, dan `vercel.json`.

Sebelum deploy:

- set `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_KEY`
- arahkan `DB_*` ke database produksi
- set `FILESYSTEM_DISK=s3`, `S3_ACCESS_KEY_ID`, `S3_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, dan `AWS_USE_PATH_STYLE_ENDPOINT` jika memakai object storage
- set `PAYMENT_SANDBOX=true` untuk demo pembayaran sandbox
- set `PAYMENT_WEBHOOK_SECRET` dengan nilai acak yang kuat jika webhook dipakai
- set `QUEUE_CONNECTION=database` dan `CRON_SECRET` dengan nilai acak yang kuat agar scheduler serta queue berjalan melalui `/cron`
- set `MAIL_MAILER` dan kredensial SMTP jika email perlu benar-benar terkirim
- jalankan migrasi database

Push ke branch `main` memicu deployment otomatis melalui Git integration Vercel. Untuk deploy manual dari CLI:

```bash
vercel deploy --prod --yes --archive=tgz
```

`vercel.json` mengatur region container `sin1` dan cache header asset. `.vercelignore` membatasi file yang diunggah, dan `Dockerfile.vercel` membersihkan cache bootstrap sebelum `composer dump-autoload` agar build produksi tidak membawa package dev. Pastikan perubahan `vercel.json` ikut di-commit dan di-push agar dipakai oleh deployment berikutnya.

## Batasan Demo

- Payment gateway masih sandbox; dukungan Midtrans produksi memerlukan kredensial produksi dan validasi terpisah.
- Email default memakai `log` driver sampai kredensial SMTP diisi.
- Scheduler dan queue memakai endpoint `/cron` (Vercel Cron harian sebagai backstop) ditambah eksekusi otomatis setelah response production maksimal setiap 5 menit saat ada trafik; untuk jadwal 5 menit tanpa trafik diperlukan Vercel Pro atau cron eksternal. `CRON_SECRET` wajib diisi.
- Backup database/storage dan alerting monitoring eksternal belum dikonfigurasi.
- Passkey dinonaktifkan dan fitur tim bawaan starter kit masih dipertahankan untuk konteks URL tim.
- Demo produksi memakai domain `portallari.vercel.app`; domain kustom belum dikonfigurasi.

## Lisensi

MIT.
