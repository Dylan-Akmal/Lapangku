# Lapangku Mobile

Aplikasi Android untuk pelanggan Lapangku, dibangun dengan Flutter. Aplikasi ini memakai REST API di folder `backend`.

## Menjalankan

Prasyarat: Flutter SDK, Android Studio dengan emulator (atau ponsel Android), dan API yang sudah berjalan (lihat README di root repo).

```bash
flutter pub get
flutter run
```

Alamat API bawaan adalah `http://10.0.2.2:8000/api`, yaitu alamat komputer host dari dalam emulator Android. Untuk ponsel sungguhan, jalankan backend dengan `php artisan serve --host=0.0.0.0` lalu ganti alamatnya:

```bash
flutter run --dart-define=API_URL=http://192.168.x.x:8000/api
```

Jika build Android gagal karena versi Java tidak cocok dengan Gradle, arahkan Gradle ke JDK yang kompatibel lewat berkas pengguna `~/.gradle/gradle.properties` (`org.gradle.java.home=...`). Jangan menaruh jalur itu di dalam repo.

## Pengujian

```bash
flutter analyze
flutter test
```

## Struktur `lib`

- `api/` klien HTTP, penyimpanan token, dan penerjemah pesan galat dari backend
- `models/` kelas data: tempat, lapangan, jadwal, pemesanan, pembayaran, ulasan, pengguna
- `screens/` satu berkas per layar: pencarian, detail tempat, pemesanan, pesanan, favorit, akun
- `state/` status masuk yang dipakai bersama antarlayar
- `utils/` format rupiah dan tanggal Indonesia
- `widgets/` komponen yang dipakai ulang: lencana status, bintang penilaian
- `config.dart` alamat API, `main.dart` tema, lokalisasi, dan titik masuk aplikasi

## Alur Pelanggan

Menelusuri lapangan tanpa akun, melihat jadwal per jam beserta harganya, memesan setelah masuk, mengunggah bukti transfer, menunggu verifikasi pemilik, membatalkan sesuai kebijakan tempat, lalu memberi ulasan setelah pemesanan selesai.