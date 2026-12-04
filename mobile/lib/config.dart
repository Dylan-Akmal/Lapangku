/// Alamat API.
///
/// Emulator Android tidak bisa memakai 127.0.0.1 karena alamat itu menunjuk
/// ke emulator itu sendiri. 10.0.2.2 adalah jalan pintas menuju komputer host.
const String apiBaseUrl = 'http://10.0.2.2:8000/api';