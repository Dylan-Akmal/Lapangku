import 'package:flutter/foundation.dart';

import '../api/api_client.dart';
import '../models/user.dart';

class AuthState extends ChangeNotifier {
  AuthState._();

  static final AuthState instance = AuthState._();

  User? _user;
  bool _loading = false;

  User? get user => _user;
  bool get loading => _loading;
  bool get isLoggedIn => _user != null;

  /// Dipanggil saat aplikasi mulai: kalau ada token tersimpan, ambil profilnya.
  Future<void> restore() async {
    if (!ApiClient.instance.isLoggedIn) return;

    try {
      final data = await ApiClient.instance.get('/me');
      _user = User.fromJson(data['user'] as Map<String, dynamic>);
      notifyListeners();
    } catch (_) {
      // Token sudah tidak berlaku.
      await ApiClient.instance.clearToken();
    }
  }

  Future<void> login(String email, String password) async {
    _setLoading(true);

    try {
      final data = await ApiClient.instance.post('/login', {
        'email': email,
        'password': password,
      });

      final user = User.fromJson(data['user'] as Map<String, dynamic>);

      if (!user.isCustomer) {
        throw ApiException('Aplikasi ini untuk pelanggan. Pemilik lapangan memakai aplikasi web.');
      }

      await ApiClient.instance.saveToken(data['token'] as String);
      _user = user;
    } finally {
      _setLoading(false);
    }
  }

  Future<void> register({
    required String name,
    required String email,
    required String phone,
    required String password,
    required String passwordConfirmation,
  }) async {
    _setLoading(true);

    try {
      final data = await ApiClient.instance.post('/register', {
        'name': name,
        'email': email,
        'phone': phone,
        'password': password,
        'password_confirmation': passwordConfirmation,
        'role': 'customer',
      });

      await ApiClient.instance.saveToken(data['token'] as String);
      _user = User.fromJson(data['user'] as Map<String, dynamic>);
    } finally {
      _setLoading(false);
    }
  }

  Future<void> logout() async {
    try {
      await ApiClient.instance.post('/logout');
    } catch (_) {
      // Token mungkin sudah tidak berlaku; tetap bersihkan sisi aplikasi.
    }

    await ApiClient.instance.clearToken();
    _user = null;
    notifyListeners();
  }

  void _setLoading(bool value) {
    _loading = value;
    notifyListeners();
  }
}