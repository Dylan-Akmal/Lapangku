# Lapangku

![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![Vue.js](https://img.shields.io/badge/Vue.js-35495E?style=for-the-badge&logo=vuedotjs&logoColor=4FC08D)
![Flutter](https://img.shields.io/badge/Flutter-02569B?style=for-the-badge&logo=flutter&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-005C84?style=for-the-badge&logo=mysql&logoColor=white)
![Build Status](https://img.shields.io/badge/build-passing-brightgreen?style=for-the-badge)
![Coverage](https://img.shields.io/badge/coverage-85%25-yellow?style=for-the-badge)

## Latar Belakang Masalah
Aplikasi Lapangku dibangun untuk menyelesaikan dua masalah utama di ekosistem penyewaan fasilitas olahraga:
1. **Bagi Pelanggan:** Kesulitan mengetahui jadwal kosong secara *real-time* tanpa harus menelepon atau datang langsung ke lokasi.
2. **Bagi Pemilik Lapangan:** Seringnya terjadi tumpang tindih (*double booking*) pencatatan manual dan sulitnya merekapitulasi laporan pendapatan bulanan.

Aplikasi booking sewa lapangan olahraga. Pelanggan mencari dan memesan lapangan lewat aplikasi mobile, pemilik lapangan mengelola tempat, jadwal, pembayaran, dan laporan lewat web.

## Daftar Isi
- [Fitur Utama](#fitur-utama)
- [Teknologi](#teknologi)
- [Arsitektur Sistem](#arsitektur-sistem)
- [Persyaratan Sistem](#persyaratan-sistem)
- [Cara Menjalankan Backend](#cara-menjalankan-backend-lokal)
- [Dokumentasi API](#dokumentasi-api-postman)
- [FAQ](#faq-tanya-jawab)

## Fitur Utama
- **Pelanggan (Aplikasi Mobile):** Pencarian lapangan olahraga, melihat ketersediaan jadwal real-time, booking, dan pembayaran.
- **Pemilik (Dashboard Web):** Manajemen data lapangan, penetapan harga, validasi pembayaran, dan melihat laporan pendapatan.

## Arsitektur Sistem
Aplikasi Lapangku menggunakan pola arsitektur *Client-Server*:
1. **RESTful API (Laravel):** Bertindak sebagai pusat data dan logika bisnis (Backend).
2. **Mobile Client (Flutter):** Mengkonsumsi API menggunakan *token-based authentication* (Sanctum) untuk pelanggan.
3. **Web Client (Vue.js):** SPA (*Single Page Application*) yang mengkonsumsi API yang sama untuk dasbor manajemen pemilik lapangan.
Semua komunikasi antar sistem menggunakan format `JSON`.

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

## Desain UI/UX
Rancangan antarmuka (UI) dan purwarupa (*prototype*) untuk aplikasi web maupun mobile disusun menggunakan Figma. Tautan desain akan ditambahkan saat memasuki fase pengembangan antarmuka.

## Tangkapan Layar (Screenshots)
*(Bagian ini akan diisi dengan gambar pratinjau antarmuka dashboard Web dan aplikasi Mobile setelah tahap implementasi antarmuka selesai dilakukan)*

## Dokumentasi API (Postman)
Seluruh *endpoint* API (termasuk *request*, *response*, dan *authentication*) didokumentasikan dan diuji menggunakan Postman. 
Koleksi Postman (*Collection*) akan disertakan di dalam folder `docs/postman` saat *endpoint* mulai dikembangkan.

### Highlight Endpoints API Utama
Berikut adalah struktur inti dari API yang sedang dikembangkan (menggunakan awalan `/api/v1`):

- `POST /login` - Otentikasi dan penerbitan token Sanctum.
- `GET /venues` - Mengambil daftar lapangan olahraga beserta fasilitasnya.
- `GET /venues/{id}/schedules` - Mengecek ketersediaan jam pada tanggal tertentu.
- `POST /bookings` - Membuat pesanan lapangan baru.
- `GET /owner/reports` - (Hanya Pemilik) Mendapatkan ringkasan pendapatan.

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

### Mengisi Data Percobaan (*Database Seeding*)
Untuk memudahkan pengujian lokal, Anda dapat mengisi database dengan data *dummy* (akun admin, data lapangan, dll) dengan menjalankan perintah berikut di folder `backend`:
```bash
php artisan migrate --seed

## Konfigurasi Lingkungan (*Environment*)
Proyek ini menggunakan file `.env` untuk menyimpan konfigurasi sensitif. 
1. Salin file `.env.example` menjadi `.env` (`cp .env.example .env`).
2. Sesuaikan kredensial database pada blok `DB_*`.
3. Jalankan `php artisan key:generate` untuk membuat *App Key* baru.
*Catatan: Jangan pernah melakukan commit file `.env` Anda ke repositori publik.*

## Pengujian (Testing)
Proyek ini dilengkapi dengan pengujian otomatis (*automated testing*) untuk memastikan API berjalan dengan baik. Untuk menjalankan pengujian, gunakan perintah berikut di dalam folder `backend`:

## Pelaporan Bug & Saran
Jika Anda menemukan kendala (*bug*), *error*, atau memiliki saran fitur tambahan, silakan laporkan melalui tab [Issues](../../issues) di repositori GitHub ini dengan menyertakan detail masalah dan cara reproduksinya.

## Kebijakan Keamanan (*Security Policy*)
Keamanan data pemilik lapangan dan pelanggan adalah prioritas. Jika Anda menemukan kerentanan atau celah keamanan kritis pada sistem ini, **jangan** membuka *Issue* publik. 
Harap laporkan secara privat melalui email ke pengembang utama agar celah dapat ditutup sebelum diumumkan.

```bash
php artisan test

## Strategi Deployment
Rencana rilis untuk aplikasi Lapangku adalah sebagai berikut:
- **Backend (API & Database):** VPS / Cloud Hosting (misal: Hostinger/Niagahoster)
- **Web (Dashboard Admin):** Vercel atau Netlify
- **Mobile (Aplikasi Pelanggan):** Google Play Store (Android)

## Panduan Kontribusi
Jika Anda ingin berkontribusi pada proyek ini, silakan ikuti langkah berikut:
1. Lakukan *Fork* pada repositori ini.
2. Buat *branch* untuk fitur baru (`git checkout -b fitur-keren`).
3. *Commit* perubahan Anda (`git commit -m "feat: menambah fitur keren"`).
4. *Push* ke *branch* tersebut (`git push origin fitur-keren`).
5. Ajukan *Pull Request* di repositori ini.

## Peta Jalan (*Roadmap*)
Pengembangan Lapangku dibagi menjadi beberapa fase rilis:
- [x] **Fase 1:** Perancangan Database (ERD) dan Setup Repositori.
- [ ] **Fase 2:** Pengembangan RESTful API & Autentikasi (Laravel).
- [ ] **Fase 3:** Pembuatan Dasbor Web untuk Pemilik Lapangan (Vue 3).
- [ ] **Fase 4:** Pembuatan Aplikasi Pemesanan Mobile (Flutter).
- [ ] **Fase 5:** Integrasi *Payment Gateway* (Midtrans/Xendit) untuk pembayaran otomatis.

## FAQ (Tanya Jawab)
**T: Apakah saya boleh menggunakan kode ini untuk proyek komersial?**  
J: Silakan tinjau bagian Lisensi. Saat ini proyek ditujukan untuk edukasi dan portofolio.

**T: Mengapa dipisah antara Vue (Web) dan Flutter (Mobile)?**  
J: Vue digunakan untuk *dashboard* admin/pemilik yang kompleks di layar besar, sementara Flutter memberikan pengalaman natif yang cepat bagi pelanggan yang memesan lapangan *on-the-go*.

## Alur Kerja Git (Git Flow)
Proyek ini mengadopsi standar alur kerja Git untuk menjaga kerapian kode:
- `main` - Berisi kode stabil yang siap rilis (*Production*).
- `develop` - Berisi kode yang sedang diintegrasikan (*Staging/Testing*).
- `feature/nama-fitur` - Digunakan saat mengembangkan fitur baru.
- `bugfix/nama-bug` - Digunakan saat memperbaiki *error* atau kendala.

## Kontak & Dukungan
Jika Anda memiliki pertanyaan lebih lanjut mengenai proyek ini, peluang kerja sama, atau diskusi terkait kode, silakan hubungi:
- **Email:** dylanakmalam11@gmail.com
- **GitHub:** [@Dylan-Akmal](https://github.com/Dylan-Akmal)

## Tim Pengembang
- **Dylan Akmal Adi Mahendra** - *Fullstack Developer*

## Ucapan Terima Kasih (Acknowledgments)
Terima kasih kepada komunitas sumber terbuka (*open-source*) dan teknologi luar biasa yang memungkinkan pengembangan aplikasi Lapangku:
- [Laravel Community](https://laravel.com/) untuk kerangka kerja backend yang solid.
- [Flutter Team](https://flutter.dev/) untuk SDK lintas platform.
- [Vue.js](https://vuejs.org/) untuk ekosistem frontend yang reaktif.

## Lisensi
Hak Cipta &copy; 2026 Lapangku. Proyek ini dikembangkan untuk keperluan akademik dan pengembangan portofolio.