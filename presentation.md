# Portal Event Lari

**Audit & Peningkatan Layanan**

Ringkasan latar belakang, target pengguna, dan kriteria penerimaan

# Latar Belakang

- Portal event lari menangani direktori event, pendaftaran, pembayaran, tiket, race pack, dan hasil lomba.
- Audit menemukan email transaksional masih sinkron dan notifikasi review belum otomatis.
- Hasil lomba belum per kategori, halaman hasil publik dan audit log belum tersedia.
- UI masih bisa memilih kategori tanpa harga aktif; scan QR belum optimal di Safari/Firefox.
- Cancel/refund belum terpusat dan lokalisasi halaman auth, settings, serta tim belum konsisten.
- Fokus perbaikan: keandalan operasional, transparansi, dan pengalaman pengguna.

# Target User

- **Pelari / peserta** — menemukan event, mendaftar, membayar, mengakses tiket, dan melihat hasil lomba.
- **EO / penyelenggara** — mengelola event, kategori, harga, race pack, pengumuman, dan hasil lomba.
- **Admin platform** — mereview event/organizer, mengelola pengguna, memantau order, dan menangani refund.
- **Petugas RPC** — memindai QR tiket dan menyerahkan race pack dengan cepat.
- **Publik** — melihat direktori event dan hasil lomba yang sudah dipublikasikan.

# Kriteria Penerimaan — Pengguna & EO

- **Email & notifikasi**: email pembayaran, pengingat, pengumuman, dan status review masuk queue.
- **Organizer ditolak**: role turun ke Runner, dapat mengajukan ulang, dan admin tetap bisa mengelola role.
- **Hasil lomba**: peringkat per kategori; halaman publik menampilkan rank, BIB, nama, dan waktu finis.
- **Harga aktif**: tombol daftar dan checkout tidak bisa memilih kategori tanpa price tier aktif.
- **QR scanner**: kamera berfungsi di Chrome/Edge dan memiliki fallback `jsqr` untuk Safari/Firefox.
- **Pengingat otomatis**: command harian mengirim pengingat sekali untuk event dalam 3 hari ke depan.

# Kriteria Penerimaan — Admin & Kualitas

- **Audit log**: admin dapat mencari dan memfilter aksi, pengguna, dan IP.
- **Cancel/refund**: peserta dapat membatalkan order pending; admin dapat membatalkan order pending atau menandai refund manual untuk order paid.
- **Lokalisasi**: halaman auth, settings, tim, dan komponen terkait menggunakan Bahasa Indonesia.
- **Kualitas rilis**: 224 test lulus, PHPStan 0 error, TypeScript lulus, lint/format lulus, dan production build berhasil.
- **Di luar scope**: deployment dan integrasi payment gateway.
