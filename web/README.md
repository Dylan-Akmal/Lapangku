# Lapangku — Aplikasi Web Pemilik

Antarmuka pemilik lapangan untuk Lapangku. Dibangun dengan Vue 3 (Composition API), Vite, Tailwind CSS v4, Pinia, dan Vue Router. Aplikasi ini mengonsumsi REST API Laravel yang ada di folder `backend`.

## Prasyarat

Node.js 20 atau lebih baru, serta backend Lapangku yang sudah berjalan. Jalankan `php artisan serve` dari folder `backend` sebelum memulai aplikasi web ini.

## Konfigurasi

Alamat API dibaca dari berkas `.env` di folder ini:

```
VITE_API_URL=http://127.0.0.1:8000/api
```

Ubah nilainya kalau backend berjalan di host atau port lain. Berkas ini tidak memuat rahasia apa pun, hanya alamat API, sehingga aman ikut tersimpan di repositori.

## Menjalankan

```bash
npm install
npm run dev
```

Aplikasi terbuka di `http://localhost:5173`. Masuk memakai akun pemilik. Akun demo tersedia setelah menjalankan `php artisan db:seed --class=DemoDataSeeder` di folder `backend`; kredensialnya tercantum di README utama repositori.

## Build produksi

```bash
npm run build
npm run preview
```

Hasil build berada di folder `dist`. Perintah `npm run build` juga dijalankan otomatis oleh GitHub Actions pada setiap perubahan di folder ini.

## Struktur `src`

| Folder | Isi |
| --- | --- |
| `assets` | Berkas statis yang diimpor oleh komponen |
| `components` | Komponen pakai ulang: `BaseModal.vue` dan `FlashMessage.vue` |
| `layouts` | `AppLayout.vue`, kerangka halaman dengan sidebar dan header |
| `lib` | `api.js`, pembungkus Axios dengan interceptor token dan penanganan 401 |
| `pages` | Satu berkas per halaman |
| `router` | `index.js`, definisi rute beserta penjaga autentikasi |
| `stores` | `auth.js`, state Pinia untuk token dan data pengguna |

Di luar folder tersebut ada `App.vue` sebagai akar komponen, `main.js` sebagai titik masuk, dan `style.css` yang mengimpor Tailwind.

## Halaman

| Berkas | Fungsi |
| --- | --- |
| `LoginPage.vue` | Masuk sebagai pemilik, menolak akun pelanggan |
| `DashboardPage.vue` | Ringkasan pemesanan, pendapatan, dan pembayaran yang menunggu verifikasi |
| `VenuesPage.vue` | Kelola tempat: alamat, jam buka, kebijakan pembatalan, rekening |
| `CourtsPage.vue` | Kelola lapangan di dalam satu tempat beserta tarif dasarnya |
| `CourtSchedulePage.vue` | Aturan harga per rentang jam dan penutupan lapangan |
| `BookingsPage.vue` | Daftar pemesanan dengan penyaring, verifikasi bukti transfer, pembatalan |
| `ReportsPage.vue` | Laporan pendapatan dan okupansi bulanan per lapangan |

## Autentikasi

Token Sanctum disimpan di `localStorage` dan disisipkan otomatis ke setiap permintaan oleh interceptor di `lib/api.js`. Bila server membalas 401, token dihapus dan pengguna diarahkan kembali ke halaman masuk. Penjaga rute di `router/index.js` mencegah halaman selain Login diakses tanpa token.