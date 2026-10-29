# Software Requirements Specification (SRS)

# Lapangku — Aplikasi Booking Sewa Lapangan Olahraga

| Item | Keterangan |
|---|---|
| Nama Proyek | Lapangku |
| Versi Dokumen | 1.0 |
| Tanggal | 29 Oktober 2026 |
| Penyusun | Dylan Akmal Adi Mahendra |
| Status | Draf awal |

## 1. Pendahuluan

### 1.1 Tujuan
Dokumen ini menjelaskan kebutuhan perangkat lunak Lapangku: sistem pemesanan sewa lapangan olahraga (futsal, badminton, basket, mini soccer, voli, tenis, dan sejenisnya). Dokumen menjadi acuan perancangan, implementasi, pengujian, dan penerimaan.

### 1.2 Ruang Lingkup
Lapangku membantu **pelanggan** mencari tempat olahraga, melihat jadwal kosong, memesan lapangan per jam, dan membayar lewat transfer bank. Lapangku membantu **pemilik** mengelola tempat, lapangan, harga, jadwal, verifikasi pembayaran, dan laporan pendapatan. Sistem terdiri atas tiga komponen: API backend, aplikasi web untuk pemilik, dan aplikasi mobile untuk pelanggan.

### 1.3 Definisi dan Singkatan
| Istilah | Arti |
|---|---|
| Tempat (venue) | Lokasi usaha milik pemilik, misalnya sebuah GOR, yang memiliki satu atau lebih lapangan |
| Lapangan (court) | Satu unit lapangan yang dapat disewa, bertipe satu cabang olahraga |
| Slot | Satu jam sewa pada satu lapangan |
| Pemesanan (booking) | Permintaan sewa satu lapangan pada satu tanggal untuk satu atau lebih slot berurutan |
| Pelanggan | Pengguna yang menyewa lapangan |
| Pemilik | Pengguna yang mengelola tempat dan lapangan |
| SRS | Software Requirements Specification |
| ERD | Entity Relationship Diagram |
| FR / NFR / BR | Functional Requirement / Non-Functional Requirement / Business Rule |

### 1.4 Referensi
- `docs/ERD.md` — rancangan basis data.
- Dokumentasi Laravel 12, Laravel Sanctum, Vue 3, Flutter.

## 2. Deskripsi Umum

### 2.1 Perspektif Produk
Lapangku adalah sistem mandiri dengan arsitektur klien–server. Aplikasi web dan mobile berkomunikasi dengan API REST (JSON) yang sama.

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 12 (PHP 8.2), Laravel Sanctum, MySQL |
| Web (pemilik) | Vue 3, Vite, Tailwind CSS, Pinia, Vue Router, Axios |
| Mobile (pelanggan) | Flutter (Android), dio, provider, go_router, intl, flutter_secure_storage |
| Kualitas | Tes otomatis (PHPUnit, Flutter test), GitHub Actions |

### 2.2 Aktor
| Aktor | Platform | Deskripsi |
|---|---|---|
| Pelanggan | Mobile | Mencari, memesan, membayar, membatalkan, dan mengulas |
| Pemilik | Web | Mengelola tempat, lapangan, harga, jadwal, pembayaran, dan laporan |
| Sistem (penjadwal) | Backend | Menjalankan tugas terjadwal: kedaluwarsa pemesanan dan penyelesaian otomatis |

Penelusuran tempat dan jadwal bersifat publik (tanpa login). Pemesanan dan fitur lain mewajibkan login.

### 2.3 Siklus Status Pemesanan
| Dari | Ke | Pemicu |
|---|---|---|
| (baru, aplikasi) | `pending_payment` | Pelanggan membuat pemesanan |
| (baru, manual) | `confirmed` | Pemilik membuat pemesanan manual |
| `pending_payment` | `confirmed` | Pemilik memverifikasi pembayaran |
| `pending_payment` | `expired` | Batas waktu pembayaran lewat |
| `pending_payment` / `confirmed` | `cancelled` | Dibatalkan pelanggan atau pemilik |
| `confirmed` | `completed` | Waktu selesai sewa terlewati |

Saat status menjadi `expired` atau `cancelled`, slot yang dikunci dilepas kembali.

### 2.4 Asumsi dan Ketergantungan
- Seluruh waktu memakai zona Asia/Jakarta (WIB).
- Pelanggan dan pemilik terhubung internet.
- Pembayaran dilakukan di luar sistem (transfer bank), sistem hanya mencatat bukti dan verifikasi.

### 2.5 Di Luar Lingkup (Versi 1.0)
Payment gateway otomatis, pengembalian dana otomatis, notifikasi push dan email, hari libur nasional dalam penentuan harga, voucher dan promo, pemesanan berulang atau membership, pencarian berdasarkan jarak GPS, obrolan, aplikasi iOS, dan banyak staf per tempat.

## 3. Kebutuhan Fungsional

Prioritas: **T** = tinggi (wajib), **S** = sedang, **R** = rendah.

### 3.1 Akun dan Autentikasi
| ID | Kebutuhan | Prioritas | Platform |
|---|---|---|---|
| FR-01 | Sistem harus memungkinkan pengguna mendaftar dengan nama, email, nomor telepon, kata sandi, dan peran (pelanggan atau pemilik). | T | Mobile, Web |
| FR-02 | Sistem harus memungkinkan pengguna masuk dengan email dan kata sandi dan menerbitkan token akses. | T | Mobile, Web |
| FR-03 | Sistem harus menampilkan profil pengguna yang sedang masuk. | T | Mobile, Web |
| FR-04 | Sistem harus memungkinkan pengguna mengubah profil dan kata sandi. | S | Mobile, Web |
| FR-05 | Sistem harus memungkinkan pengguna keluar dengan mencabut token akses. | T | Mobile, Web |

### 3.2 Penelusuran Tempat (Pelanggan)
| ID | Kebutuhan | Prioritas | Platform |
|---|---|---|---|
| FR-06 | Sistem harus menampilkan daftar tempat aktif dengan pencarian nama, filter cabang olahraga dan kota, pengurutan (rating tertinggi, harga termurah, terbaru), dan paginasi. | T | Mobile |
| FR-07 | Sistem harus menampilkan detail tempat: alamat, jam buka, foto, daftar lapangan beserta harga dasar, rating rata-rata, dan ulasan. | T | Mobile |
| FR-08 | Sistem harus menampilkan ketersediaan satu lapangan pada tanggal tertentu per jam, dengan status tersedia, terpesan, ditutup, atau lewat, beserta harga tiap jam. | T | Mobile |
| FR-09 | Sistem harus memungkinkan pelanggan menambah atau menghapus tempat dari daftar favorit dan melihat daftar favorit. | R | Mobile |

### 3.3 Pemesanan dan Pembayaran (Pelanggan)
| ID | Kebutuhan | Prioritas | Platform |
|---|---|---|---|
| FR-10 | Sistem harus memungkinkan pelanggan memesan lapangan dengan memilih tanggal, jam mulai, dan durasi; sistem menghitung total harga, mengunci slot, dan membuat pemesanan berstatus `pending_payment` dengan batas waktu pembayaran. | T | Mobile |
| FR-11 | Sistem harus menolak pemesanan yang bentrok dengan pemesanan lain atau penutupan lapangan, tanpa terjadi pemesanan ganda meski dua permintaan masuk bersamaan. | T | Backend |
| FR-12 | Sistem harus menampilkan daftar pemesanan milik pelanggan dengan filter status dan paginasi, serta detail satu pemesanan beserta informasi rekening pembayaran tempat. | T | Mobile |
| FR-13 | Sistem harus memungkinkan pelanggan mengunggah bukti transfer (gambar) untuk pemesanan `pending_payment`, termasuk mengunggah ulang jika sebelumnya ditolak. | T | Mobile |
| FR-14 | Sistem harus memungkinkan pelanggan membatalkan pemesanan sesuai kebijakan pembatalan tempat dan mencatat alasan. | T | Mobile |
| FR-15 | Sistem harus memungkinkan pelanggan memberi ulasan (rating 1–5 dan komentar) satu kali untuk pemesanan berstatus `completed`. | S | Mobile |
| FR-16 | Sistem harus menampilkan notifikasi dalam aplikasi (pembayaran diverifikasi atau ditolak, pemesanan dibatalkan atau kedaluwarsa), dapat ditandai sudah dibaca. | S | Mobile, Web |

### 3.4 Tugas Otomatis
| ID | Kebutuhan | Prioritas | Platform |
|---|---|---|---|
| FR-17 | Sistem harus mengubah pemesanan `pending_payment` yang melewati batas waktu menjadi `expired`, melepas slot, dan mengirim notifikasi. | T | Backend |
| FR-18 | Sistem harus mengubah pemesanan `confirmed` yang waktu selesainya sudah lewat menjadi `completed`. | S | Backend |

### 3.5 Pengelolaan Tempat dan Lapangan (Pemilik)
| ID | Kebutuhan | Prioritas | Platform |
|---|---|---|---|
| FR-19 | Sistem harus memungkinkan pemilik menambah, melihat, mengubah, dan menonaktifkan tempat miliknya (nama, alamat, kota, jam buka dan tutup, kebijakan pembatalan, rekening pembayaran). | T | Web |
| FR-20 | Sistem harus memungkinkan pemilik mengunggah, mengurutkan, dan menghapus foto tempat. | S | Web |
| FR-21 | Sistem harus memungkinkan pemilik menambah, mengubah, menonaktifkan, dan menghapus lapangan pada tempat miliknya; lapangan yang pernah dipesan tidak dapat dihapus. | T | Web |
| FR-22 | Sistem harus memungkinkan pemilik mengatur aturan harga per lapangan berdasarkan jenis hari (hari kerja atau akhir pekan) dan rentang jam. | S | Web |
| FR-23 | Sistem harus memungkinkan pemilik menutup lapangan pada rentang waktu tertentu (perawatan atau acara) dan menolak penutupan yang bentrok dengan pemesanan aktif. | S | Web |

### 3.6 Pengelolaan Pemesanan dan Pembayaran (Pemilik)
| ID | Kebutuhan | Prioritas | Platform |
|---|---|---|---|
| FR-24 | Sistem harus menampilkan daftar pemesanan pada tempat milik pemilik dengan filter tanggal, lapangan, dan status serta paginasi. | T | Web |
| FR-25 | Sistem harus memungkinkan pemilik melihat bukti transfer, lalu memverifikasi (pemesanan menjadi `confirmed`) atau menolak pembayaran dengan alasan. | T | Web |
| FR-26 | Sistem harus memungkinkan pemilik membuat pemesanan manual untuk pelanggan yang datang langsung, langsung berstatus `confirmed` dengan pembayaran tunai. | S | Web |
| FR-27 | Sistem harus memungkinkan pemilik membatalkan pemesanan dengan alasan; pelanggan menerima notifikasi. | S | Web |
| FR-28 | Sistem harus menampilkan jadwal harian dalam bentuk kisi jam per lapangan yang menunjukkan pemesanan, penutupan, dan slot kosong. | S | Web |

### 3.7 Dashboard dan Laporan (Pemilik)
| ID | Kebutuhan | Prioritas | Platform |
|---|---|---|---|
| FR-29 | Sistem harus menampilkan dashboard: jumlah pemesanan hari ini, pembayaran menunggu verifikasi, pendapatan bulan ini, dan pemesanan terdekat. | S | Web |
| FR-30 | Sistem harus menampilkan laporan bulanan per tempat: pendapatan, jumlah pemesanan per status, tingkat okupansi, dan pendapatan per lapangan. | S | Web |
| FR-31 | Sistem harus menyediakan ekspor laporan pemesanan bulanan dalam format CSV. | R | Web |

## 4. Aturan Bisnis

| ID | Aturan |
|---|---|
| BR-01 | Pemesanan dihitung per jam penuh. Jam mulai harus tepat pada jam, dan seluruh durasi harus berada dalam jam buka tempat (jam tutup harus lebih besar dari jam buka). |
| BR-02 | Durasi satu pemesanan minimal 1 jam dan maksimal 4 jam. Pemesanan hanya dapat dibuat untuk waktu mulai yang belum lewat dan paling jauh 30 hari ke depan. |
| BR-03 | Setiap jam yang dipesan menjadi satu baris slot. Kombinasi lapangan dan jam mulai slot bersifat unik sehingga satu slot tidak dapat dimiliki dua pemesanan aktif. |
| BR-04 | Harga satu slot ditentukan oleh aturan harga yang cocok (jenis hari dan jam mulai slot berada dalam rentang aturan); jika tidak ada, dipakai harga dasar lapangan. Total harga adalah jumlah harga seluruh slot dan disimpan pada pemesanan saat dibuat. Akhir pekan adalah Sabtu dan Minggu. |
| BR-05 | Pemesanan dari aplikasi berstatus `pending_payment` dan kedaluwarsa dalam 60 menit jika bukti transfer belum diverifikasi pemilik. |
| BR-06 | Pembayaran yang ditolak membuat pemesanan tetap `pending_payment`; pelanggan boleh mengunggah ulang selama belum kedaluwarsa. |
| BR-07 | Pelanggan dapat membatalkan pemesanan `confirmed` paling lambat sejumlah jam (kebijakan pembatalan tempat, bawaan 24 jam) sebelum waktu mulai. Pemesanan `pending_payment` dapat dibatalkan kapan saja. Pemilik dapat membatalkan kapan saja dengan alasan. Pengembalian dana ditangani di luar sistem. |
| BR-08 | Slot milik pemesanan `cancelled` atau `expired` dilepas dan dapat dipesan ulang. |
| BR-09 | Ulasan hanya untuk pemesanan `completed` milik pelanggan itu, satu ulasan per pemesanan. |
| BR-10 | Pemilik hanya dapat mengelola tempat, lapangan, pemesanan, dan pembayaran miliknya. Akses ke data milik pengguna lain dijawab 404. |
| BR-11 | Penutupan lapangan tidak boleh bentrok dengan pemesanan aktif; pemesanan baru tidak boleh bentrok dengan penutupan. |
| BR-12 | Lapangan atau tempat yang sudah memiliki pemesanan tidak dapat dihapus (respons 409); gunakan penonaktifan. Tempat dan lapangan nonaktif tidak tampil di penelusuran dan tidak dapat dipesan. |
| BR-13 | Pendapatan dihitung dari pemesanan `confirmed` dan `completed`. |
| BR-14 | Aturan harga pada satu lapangan dengan jenis hari yang sama tidak boleh tumpang tindih. |

## 5. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
|---|---|---|
| NFR-01 | Keamanan | Kata sandi disimpan dengan hash bcrypt. Autentikasi memakai token Sanctum. Otorisasi memeriksa peran dan kepemilikan data pada setiap endpoint. |
| NFR-02 | Privasi | Bukti transfer disimpan pada penyimpanan privat dan hanya dapat diakses pemesan dan pemilik tempat terkait. |
| NFR-03 | Integritas | Pembuatan, pembatalan, dan kedaluwarsa pemesanan berjalan dalam transaksi basis data. Pemesanan ganda dicegah oleh unique index, bukan hanya oleh pemeriksaan di kode. |
| NFR-04 | Validasi | Seluruh masukan divalidasi di server (Form Request); kesalahan dikembalikan dengan kode 422 dan pesan jelas. |
| NFR-05 | Performa | Endpoint daftar dan ketersediaan menjawab di bawah 1 detik (persentil 95) pada data hingga 10.000 pemesanan. Daftar memakai paginasi dan indeks yang sesuai. |
| NFR-06 | Kebergunaan | Antarmuka berbahasa Indonesia, harga berformat rupiah, tanggal dan jam WIB, responsif pada web, dan mudah dipakai satu tangan pada mobile. |
| NFR-07 | Keandalan | Tugas terjadwal bersifat idempoten: dijalankan berulang tidak menimbulkan efek ganda. |
| NFR-08 | Kualitas | Logika inti (harga, ketersediaan, anti-bentrok, siklus status, kebijakan pembatalan) dicakup tes otomatis yang berjalan di GitHub Actions untuk backend, web, dan mobile. |
| NFR-09 | Pemeliharaan | Backend memakai lapisan layanan, Form Request, dan API Resource; kode dan dokumentasi dikelola di Git dengan commit kecil bermakna. |
| NFR-10 | Portabilitas | Web berjalan di peramban modern; mobile berjalan di Android 8.0 (API 26) ke atas. |

## 6. Antarmuka Eksternal

### 6.1 Antarmuka API
API REST berawalan `/api`, format JSON, autentikasi `Authorization: Bearer <token>`. Kesalahan memakai kode HTTP baku: 401 (belum masuk), 403 (peran tidak sesuai), 404 (tidak ditemukan atau bukan milik pengguna), 409 (konflik, misalnya slot bentrok), 422 (validasi gagal).

### 6.2 Antarmuka Pengguna
- **Mobile (pelanggan):** beranda dan pencarian, detail tempat, pemilih tanggal dan jam, ringkasan dan pembayaran, riwayat pemesanan, favorit, notifikasi, akun.
- **Web (pemilik):** dashboard, tempat, lapangan dan harga, penutupan, jadwal harian, pemesanan dan verifikasi pembayaran, laporan, akun.

## 7. Lampiran: Matriks Kebutuhan terhadap Tabel

| Kelompok | Tabel utama |
|---|---|
| Akun | `users`, `personal_access_tokens` |
| Penelusuran | `venues`, `venue_photos`, `courts`, `sport_types`, `court_price_rules`, `court_closures`, `favorites`, `reviews` |
| Pemesanan | `bookings`, `booking_slots`, `payments` |
| Notifikasi | `notifications` |
| Laporan | `bookings`, `payments`, `courts`, `booking_slots` |
