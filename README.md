# Lapangku

Aplikasi booking sewa lapangan olahraga. Pelanggan mencari dan memesan lapangan lewat aplikasi mobile, pemilik lapangan mengelola tempat, jadwal, pembayaran, dan laporan lewat web.

## Fitur Utama
- **Pelanggan (Aplikasi Mobile):** Pencarian lapangan olahraga, melihat ketersediaan jadwal real-time, booking, dan pembayaran.
- **Pemilik (Dashboard Web):** Manajemen data lapangan, penetapan harga, validasi pembayaran, dan melihat laporan pendapatan.

## Persyaratan Sistem
Sebelum menjalankan proyek ini secara lokal, pastikan perangkat Anda sudah terinstal:
- [PHP](https://www.php.net/) (minimal versi 8.2)
- [Composer](https://getcomposer.org/)
- [XAMPP](https://www.apachefriends.org/) (untuk MySQL & Apache)
- [Node.js & NPM](https://nodejs.org/) (untuk frontend web)

## Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 12, Laravel Sanctum, MySQL |
| Web (pemilik) | Vue 3, Vite, Tailwind CSS, Pinia |
| Mobile (pelanggan) | Flutter |

## Dokumentasi

- [SRS](docs/SRS.md)
- [ERD](docs/ERD.md)

## Status

Dalam pengembangan.

## Next Steps
- [ ] Setup migration untuk 12 tabel database sesuai ERD

## Struktur Direktori
Proyek ini memisahkan setiap komponen ke dalam foldernya masing-masing:
- `/backend` - API dan logika server (Laravel 12)
- `/docs` - Dokumentasi proyek seperti ERD dan SRS
- *(Mendatang)* `/web` - Dashboard admin dan pemilik lapangan (Vue 3)
- *(Mendatang)* `/mobile` - Aplikasi pelanggan (Flutter)

## Cara Menjalankan Backend (Lokal)
1. Buka terminal dan arahkan ke folder backend: `cd backend`
2. Jalankan instalasi paket: `composer install`
3. Pastikan database MySQL sudah menyala di XAMPP.
4. Jalankan server lokal: `php artisan serve`
5. API bisa diakses melalui `http://127.0.0.1:8000`

## Pengujian (Testing)
Proyek ini dilengkapi dengan pengujian otomatis (*automated testing*) untuk memastikan API berjalan dengan baik. Untuk menjalankan pengujian, gunakan perintah berikut di dalam folder `backend`:

```bash
php artisan test

## Tim Pengembang
- **Dylan Akmal Adi Mahendra** - *Fullstack Developer*

## Lisensi
Hak Cipta &copy; 2026 Lapangku. Proyek ini dikembangkan untuk keperluan akademik dan pengembangan portofolio.