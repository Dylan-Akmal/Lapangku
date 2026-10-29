# Entity Relationship Diagram (ERD)

# Lapangku — Aplikasi Booking Sewa Lapangan Olahraga

| Item | Keterangan |
|---|---|
| Nama Proyek | Lapangku |
| Versi Dokumen | 1.0 |
| Tanggal | 29 Oktober 2026 |
| Penyusun | Dylan Akmal Adi Mahendra |
| Basis Data | MySQL (InnoDB, utf8mb4) |

## 1. Diagram

```mermaid
erDiagram
    users ||--o{ venues : "memiliki"
    users ||--o{ bookings : "memesan"
    users ||--o{ reviews : "menulis"
    users ||--o{ favorites : "menyukai"
    users ||--o{ payments : "memverifikasi"
    sport_types ||--o{ courts : "dimainkan di"
    venues ||--o{ venue_photos : "memiliki foto"
    venues ||--o{ courts : "memiliki"
    venues ||--o{ reviews : "diulas"
    venues ||--o{ favorites : "difavoritkan"
    courts ||--o{ court_price_rules : "diatur harga"
    courts ||--o{ court_closures : "ditutup"
    courts ||--o{ bookings : "dipesan"
    courts ||--o{ booking_slots : "dikunci"
    bookings ||--|{ booking_slots : "mengunci"
    bookings ||--o{ payments : "dibayar"
    bookings ||--o| reviews : "diulas"

    users {
        bigint id PK
        string name
        string email UK
        string phone
        string password
        string role "customer atau owner"
    }
    sport_types {
        bigint id PK
        string name UK
        string slug UK
    }
    venues {
        bigint id PK
        bigint owner_id FK
        string name
        string slug UK
        string city
        string address
        time open_time
        time close_time
        int cancellation_hours
        boolean is_active
    }
    venue_photos {
        bigint id PK
        bigint venue_id FK
        string path
        int sort_order
    }
    courts {
        bigint id PK
        bigint venue_id FK
        bigint sport_type_id FK
        string name
        string surface
        int base_price_per_hour
        boolean is_active
    }
    court_price_rules {
        bigint id PK
        bigint court_id FK
        string day_type "weekday atau weekend"
        time start_time
        time end_time
        int price_per_hour
    }
    court_closures {
        bigint id PK
        bigint court_id FK
        datetime start_at
        datetime end_at
        string reason
    }
    bookings {
        bigint id PK
        string code UK
        bigint court_id FK
        bigint user_id FK
        string customer_name
        string customer_phone
        date booking_date
        time start_time
        time end_time
        int duration_hours
        int total_price
        string status
        string source "app atau manual"
        datetime expires_at
    }
    booking_slots {
        bigint id PK
        bigint booking_id FK
        bigint court_id FK
        datetime slot_start "UK bersama court_id"
    }
    payments {
        bigint id PK
        bigint booking_id FK
        bigint verified_by FK
        string method "transfer atau cash"
        int amount
        string status "pending, verified, rejected"
        string proof_path
    }
    reviews {
        bigint id PK
        bigint booking_id FK, UK
        bigint user_id FK
        bigint venue_id FK
        int rating
        text comment
    }
    favorites {
        bigint user_id PK, FK
        bigint venue_id PK, FK
    }
```

## 2. Kamus Data

Semua tabel memiliki `created_at` dan `updated_at` kecuali dinyatakan lain. Seluruh `id` bertipe `bigint unsigned` auto increment. Harga dan jumlah uang disimpan sebagai bilangan bulat rupiah (`unsigned int`).

### 2.1 users
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | Primary key |
| name | varchar(100) | Nama lengkap |
| email | varchar(150) | Unik |
| phone | varchar(20), null | Nomor telepon |
| password | varchar(255) | Hash bcrypt |
| role | enum(`customer`,`owner`) | Peran pengguna |

### 2.2 sport_types
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | Primary key |
| name | varchar(50) | Unik, contoh: Futsal |
| slug | varchar(50) | Unik, contoh: futsal |

Data bawaan (seeder): Futsal, Badminton, Basket, Mini Soccer, Voli, Tenis.

### 2.3 venues
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | Primary key |
| owner_id | bigint | FK ke users, restrict |
| name | varchar(150) | Nama tempat |
| slug | varchar(180) | Unik |
| description | text, null | Deskripsi |
| address | varchar(255) | Alamat |
| city | varchar(100) | Kota |
| latitude, longitude | decimal(10,7), null | Koordinat (untuk pengembangan peta) |
| phone | varchar(20), null | Kontak tempat |
| open_time, close_time | time | Jam buka dan tutup (tutup > buka) |
| cancellation_hours | tinyint unsigned | Batas pembatalan sebelum mulai, bawaan 24 |
| payment_bank_name | varchar(50), null | Bank penerima |
| payment_account_number | varchar(30), null | Nomor rekening penerima |
| payment_account_holder | varchar(100), null | Nama pemilik rekening |
| cover_path | varchar(255), null | Foto sampul |
| is_active | boolean | Bawaan true |

Indeks: `owner_id`, `(is_active, city)`.

### 2.4 venue_photos
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | Primary key |
| venue_id | bigint | FK ke venues, cascade on delete |
| path | varchar(255) | Lokasi berkas |
| sort_order | smallint unsigned | Urutan tampil |

### 2.5 courts
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | Primary key |
| venue_id | bigint | FK ke venues, cascade on delete |
| sport_type_id | bigint | FK ke sport_types, restrict |
| name | varchar(100) | Contoh: Lapangan A |
| surface | varchar(50), null | Contoh: rumput sintetis, vinyl, parket |
| description | text, null | Keterangan |
| base_price_per_hour | int unsigned | Harga dasar per jam |
| is_active | boolean | Bawaan true |

Indeks unik: `(venue_id, name)`.

### 2.6 court_price_rules
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | Primary key |
| court_id | bigint | FK ke courts, cascade on delete |
| day_type | enum(`weekday`,`weekend`) | Jenis hari |
| start_time, end_time | time | Rentang jam berlaku (mulai ≤ jam slot < akhir) |
| price_per_hour | int unsigned | Harga per jam pada rentang tersebut |

Indeks: `(court_id, day_type)`. Tumpang tindih dicegah oleh validasi aplikasi (BR-14).

### 2.7 court_closures
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | Primary key |
| court_id | bigint | FK ke courts, cascade on delete |
| start_at, end_at | datetime | Rentang penutupan |
| reason | varchar(255), null | Alasan |

Indeks: `(court_id, start_at, end_at)`.

### 2.8 bookings
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | Primary key |
| code | varchar(20) | Kode pemesanan, unik |
| court_id | bigint | FK ke courts, restrict |
| user_id | bigint, null | FK ke users, null on delete; null untuk pemesanan manual tanpa akun |
| customer_name | varchar(100) | Nama pemesan (disalin dari akun atau diisi pemilik) |
| customer_phone | varchar(20) | Telepon pemesan |
| booking_date | date | Tanggal sewa |
| start_time, end_time | time | Jam mulai dan selesai |
| duration_hours | tinyint unsigned | 1 sampai 4 |
| total_price | int unsigned | Total harga saat pemesanan dibuat |
| status | enum(`pending_payment`,`confirmed`,`completed`,`cancelled`,`expired`) | Status |
| source | enum(`app`,`manual`) | Asal pemesanan |
| notes | varchar(255), null | Catatan pemesan |
| expires_at | datetime, null | Batas pembayaran (hanya `pending_payment`) |
| confirmed_at | datetime, null | Waktu dikonfirmasi |
| cancelled_at | datetime, null | Waktu dibatalkan |
| cancel_reason | varchar(255), null | Alasan pembatalan |

Indeks: `(court_id, booking_date)`, `(user_id, status)`, `(status, expires_at)`.

### 2.9 booking_slots
Tanpa `created_at` dan `updated_at`.

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | Primary key |
| booking_id | bigint | FK ke bookings, cascade on delete |
| court_id | bigint | FK ke courts, cascade on delete |
| slot_start | datetime | Awal jam yang dikunci |

Indeks unik: `(court_id, slot_start)`. Inilah penjaga anti pemesanan ganda: baris dibuat saat pemesanan dibuat dan dihapus saat pemesanan `cancelled` atau `expired`. Pemesanan `completed` mempertahankan barisnya sebagai catatan okupansi.

### 2.10 payments
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | Primary key |
| booking_id | bigint | FK ke bookings, cascade on delete |
| method | enum(`transfer`,`cash`) | Metode |
| amount | int unsigned | Jumlah |
| status | enum(`pending`,`verified`,`rejected`) | Status verifikasi |
| proof_path | varchar(255), null | Bukti transfer (penyimpanan privat) |
| verified_by | bigint, null | FK ke users, null on delete |
| verified_at | datetime, null | Waktu verifikasi atau penolakan |
| reject_reason | varchar(255), null | Alasan penolakan |

Satu pemesanan dapat memiliki beberapa pembayaran (misalnya ditolak lalu diunggah ulang). Indeks: `(booking_id, status)`.

### 2.11 reviews
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | Primary key |
| booking_id | bigint | FK ke bookings, unik (satu ulasan per pemesanan) |
| user_id | bigint | FK ke users, cascade on delete |
| venue_id | bigint | FK ke venues, cascade on delete |
| rating | tinyint unsigned | 1 sampai 5 |
| comment | text, null | Komentar |

Indeks: `(venue_id, created_at)`.

### 2.12 favorites
Tanpa `updated_at`.

| Kolom | Tipe | Keterangan |
|---|---|---|
| user_id | bigint | FK ke users, cascade on delete |
| venue_id | bigint | FK ke venues, cascade on delete |
| created_at | timestamp | Waktu ditambahkan |

Primary key gabungan: `(user_id, venue_id)`.

### 2.13 Tabel Bawaan Framework
`personal_access_tokens` (Sanctum), `notifications` (notifikasi database Laravel), serta `migrations`, `cache`, dan `jobs` sesuai kebutuhan.

## 3. Ringkasan Relasi dan Aturan Hapus

| Relasi | Kardinalitas | Aturan hapus |
|---|---|---|
| users — venues | 1 : N | restrict |
| venues — courts | 1 : N | cascade (aplikasi memblokir jika ada pemesanan, BR-12) |
| sport_types — courts | 1 : N | restrict |
| courts — bookings | 1 : N | restrict |
| bookings — booking_slots | 1 : N (minimal 1) | cascade |
| bookings — payments | 1 : N | cascade |
| bookings — reviews | 1 : 0..1 | cascade |
| users — bookings | 1 : N | set null |
| users — favorites — venues | N : M | cascade |

## 4. Catatan Perancangan
- **Anti pemesanan ganda.** Unique index `(court_id, slot_start)` pada `booking_slots` menjamin satu slot hanya dimiliki satu pemesanan aktif. Pembuatan pemesanan berjalan dalam transaksi; jika insert slot melanggar indeks, pemesanan ditolak dengan 409.
- **Penutupan lapangan.** Bentrok dengan `court_closures` tidak dapat dijaga indeks unik, sehingga diperiksa di dalam transaksi yang sama dengan mengunci baris lapangan (`lockForUpdate`).
- **Harga tersimpan.** `total_price` disalin ke pemesanan saat dibuat agar perubahan harga di kemudian hari tidak mengubah riwayat.
- **Nama pemesan tersimpan.** `customer_name` dan `customer_phone` disalin ke pemesanan agar pemesanan manual tanpa akun dapat dicatat dan riwayat tidak berubah saat profil pengguna diubah.
- **Pendapatan.** Dihitung dari `total_price` pemesanan berstatus `confirmed` dan `completed` (BR-13).
