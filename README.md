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