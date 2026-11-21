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

## Endpoint yang Tersedia

| Method | Path | Keterangan | Perlu login |
|---|---|---|---|
| GET | `/api/health` | Pemeriksaan status API | Tidak |
| POST | `/api/register` | Daftar sebagai pelanggan atau pemilik | Tidak |
| POST | `/api/login` | Masuk dan menerima token | Tidak |
| GET | `/api/me` | Profil pengguna yang sedang masuk | Ya |
| PUT | `/api/me` | Ubah profil | Ya |
| PUT | `/api/me/password` | Ubah kata sandi | Ya |
| POST | `/api/logout` | Keluar (mencabut token saat ini) | Ya |

## Status

Backend: autentikasi selesai dan teruji otomatis. Berikutnya: pengelolaan tempat dan lapangan, ketersediaan jadwal, pemesanan, pembayaran, aplikasi web, dan aplikasi mobile.