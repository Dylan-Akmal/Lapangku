/// Alamat API.
///
/// Nilai bawaan 10.0.2.2 adalah jalan pintas menuju komputer host dari dalam
/// emulator Android, karena 127.0.0.1 di sana menunjuk ke emulator itu sendiri.
/// Untuk perangkat fisik, timpa lewat --dart-define=API_URL=...
const String apiBaseUrl = String.fromEnvironment(
  'API_URL',
  defaultValue: 'http://10.0.2.2:8000/api',
);