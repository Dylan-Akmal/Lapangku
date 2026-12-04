# Lapangku

![Backend Tests](https://github.com/Dylan-Akmal/Lapangku/actions/workflows/backend-tests.yml/badge.svg)

Aplikasi booking sewa lapangan olahraga. Pelanggan mencari dan memesan lapangan lewat aplikasi mobile, pemilik lapangan mengelola tempat, jadwal, pembayaran, dan laporan lewat web.

## Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 12, Laravel Sanctum, MySQL |
| Web (pemilik) | Vue 3, Vite, Tailwind CSS, Pinia |
| Mobile (pelanggan) | Flutter |

## Dokumentasi

- [SRS](docs/SRS.md)
- [ERD](docs/ERD.md)

## Menjalankan Backend

Prasyarat: PHP 8.2 atau lebih baru, Composer, dan MySQL.

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Buat database MySQL kosong bernama `lapangku`, sesuaikan nilai `DB_*` di file `.env` bila perlu, lalu jalankan:

```bash
php artisan migrate --seed
php artisan serve
```

API berjalan di `http://127.0.0.1:8000/api`. Untuk memeriksa, buka `GET /api/health`. Endpoint yang membutuhkan login memakai header `Authorization: Bearer <token>`, dengan token dari hasil register atau login.

## Menjalankan Tes

Buat database MySQL kosong bernama `lapangku_test`, lalu jalankan:

```bash
cd backend
php artisan test
```

## Data Demo

Untuk mengisi database dengan contoh tempat, lapangan, pemesanan, dan ulasan:

```bash
cd backend
php artisan migrate:fresh --seed --seeder=DemoDataSeeder
```

Akun contoh (kata sandi semuanya `rahasia123`):

| Email | Peran |
|---|---|
| `owner@lapangku.test` | Pemilik, punya dua tempat di Bandung |
| `owner2@lapangku.test` | Pemilik, satu tempat di Surabaya |
| `dylan@lapangku.test` | Pelanggan |

## Endpoint yang Tersedia

| Method | Path | Keterangan | Perlu login |
|---|---|---|---|
| GET | `/api/health` | Pemeriksaan status API | Tidak |
| GET | `/api/sport-types` | Daftar cabang olahraga | Tidak |
| GET | `/api/venues` | Telusuri tempat: `search`, `city`, `sport`, `sort` (newest, rating, price), 10 per halaman | Tidak |
| GET | `/api/venues/{id}` | Detail tempat beserta lapangan dan foto | Tidak |
| GET | `/api/cities` | Daftar kota yang punya tempat aktif | Tidak |
| GET | `/api/courts/{id}/availability?date=` | Jadwal per jam satu lapangan: status tersedia, terpesan, ditutup, atau lewat, beserta harga | Tidak |
| POST | `/api/register` | Daftar sebagai pelanggan atau pemilik | Tidak |
| POST | `/api/login` | Masuk dan menerima token | Tidak |
| GET | `/api/me` | Profil pengguna yang sedang masuk | Ya |
| PUT | `/api/me` | Ubah profil | Ya |
| PUT | `/api/me/password` | Ubah kata sandi | Ya |
| POST | `/api/logout` | Keluar (mencabut token saat ini) | Ya |
| POST | `/api/bookings` | Buat pemesanan (409 jika bentrok, batas bayar 60 menit) | Ya (pelanggan) |
| GET | `/api/bookings` | Riwayat pemesanan (`?status=`, `?upcoming=true`, 10 per halaman) | Ya (pelanggan) |
| GET | `/api/bookings/{id}` | Detail pemesanan beserta info rekening saat menunggu pembayaran | Ya (pelanggan) |
| POST | `/api/bookings/{id}/cancel` | Batalkan pemesanan (mengikuti kebijakan jam tempat) | Ya (pelanggan) |
| POST | `/api/bookings/{id}/payments` | Unggah bukti transfer (gambar, maks 4 MB) | Ya (pelanggan) |
| GET | `/api/payments/{id}/proof` | Lihat bukti transfer (hanya pemesan dan pemilik tempat) | Ya |
| GET | `/api/owner/venues` | Daftar tempat milik pemilik (cari dengan `?search=`, 10 per halaman) | Ya (pemilik) |
| POST | `/api/owner/venues` | Tambah tempat | Ya (pemilik) |
| GET | `/api/owner/venues/{id}` | Detail satu tempat | Ya (pemilik) |
| PUT | `/api/owner/venues/{id}` | Ubah tempat | Ya (pemilik) |
| DELETE | `/api/owner/venues/{id}` | Hapus tempat (409 jika sudah punya pemesanan) | Ya (pemilik) |
| GET | `/api/owner/venues/{id}/courts` | Daftar lapangan pada satu tempat | Ya (pemilik) |
| POST | `/api/owner/venues/{id}/courts` | Tambah lapangan | Ya (pemilik) |
| GET | `/api/owner/courts/{id}` | Detail satu lapangan | Ya (pemilik) |
| PUT | `/api/owner/courts/{id}` | Ubah atau nonaktifkan lapangan | Ya (pemilik) |
| DELETE | `/api/owner/courts/{id}` | Hapus lapangan (409 jika sudah punya pemesanan) | Ya (pemilik) |
| GET | `/api/owner/courts/{id}/price-rules` | Daftar aturan harga satu lapangan | Ya (pemilik) |
| POST | `/api/owner/courts/{id}/price-rules` | Tambah aturan harga (jam penuh, tidak boleh tumpang tindih) | Ya (pemilik) |
| PUT | `/api/owner/price-rules/{id}` | Ubah aturan harga | Ya (pemilik) |
| DELETE | `/api/owner/price-rules/{id}` | Hapus aturan harga | Ya (pemilik) |
| GET | `/api/owner/courts/{id}/closures` | Daftar penutupan lapangan (`?include_past=true` untuk yang sudah lewat) | Ya (pemilik) |
| POST | `/api/owner/courts/{id}/closures` | Tutup lapangan pada rentang waktu (409 jika bentrok pemesanan aktif) | Ya (pemilik) |
| DELETE | `/api/owner/closures/{id}` | Hapus penutupan | Ya (pemilik) |
| GET | `/api/owner/bookings` | Pemesanan di tempat pemilik (`venue_id`, `court_id`, `date`, `status`, `needs_review`) | Ya (pemilik) |
| POST | `/api/owner/payments/{id}/verify` | Verifikasi pembayaran, pemesanan menjadi terkonfirmasi | Ya (pemilik) |
| POST | `/api/owner/payments/{id}/reject` | Tolak pembayaran dengan alasan | Ya (pemilik) |
| POST | `/api/owner/bookings/{id}/cancel` | Batalkan pemesanan di tempat pemilik dengan alasan | Ya (pemilik) |
| GET | `/api/owner/summary` | Ringkasan dashboard pemilik | Ya (pemilik) |
| GET | `/api/owner/reports/monthly` | Laporan bulanan: pendapatan, status, okupansi, per lapangan (`year`, `month`, `venue_id`) | Ya (pemilik) |

## Tugas Terjadwal

| Perintah | Jadwal | Fungsi |
|---|---|---|
| `bookings:expire` | tiap 5 menit | Menandai pemesanan yang lewat batas bayar sebagai kedaluwarsa dan melepas slotnya |
| `bookings:complete` | tiap jam | Menandai pemesanan terkonfirmasi yang waktunya sudah lewat sebagai selesai |

Di server, jalankan penjadwal Laravel dengan satu entri cron:

```bash
* * * * * cd /path/ke/backend && php artisan schedule:run >> /dev/null 2>&1
```

## Aplikasi Web Pemilik

```bash
cd web
npm install
npm run dev
```

Buka `http://localhost:5173` dan masuk dengan akun pemilik dari data demo. Alamat API diatur lewat `web/.env` (`VITE_API_URL`).

## Status

Backend selesai dan teruji otomatis. Aplikasi web pemilik (Vue 3 + Vite + Tailwind) sudah mencakup masuk, dashboard, pengelolaan tempat dan lapangan, aturan harga, penutupan, pemesanan dengan verifikasi pembayaran, dan laporan bulanan. Berikutnya: aplikasi mobile Flutter untuk pelanggan.