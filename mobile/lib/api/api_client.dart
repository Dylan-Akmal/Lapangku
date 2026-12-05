import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../config.dart';

const String tokenKey = 'lapangku_token';

/// Kesalahan yang sudah berisi pesan siap tampil ke pengguna.
class ApiException implements Exception {
  ApiException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;

  @override
  String toString() => message;
}

class ApiClient {
  ApiClient._();

  static final ApiClient instance = ApiClient._();

  String? _token;

  String? get token => _token;

  bool get isLoggedIn => _token != null;

  /// Header untuk memuat berkas terlindungi, misalnya gambar bukti transfer.
  Map<String, String> get authHeaders =>
      _token == null ? {} : {'Authorization': 'Bearer $_token'};

  /// Dipanggil sekali saat aplikasi mulai, untuk memulihkan token tersimpan.
  Future<void> loadToken() async {
    final prefs = await SharedPreferences.getInstance();
    _token = prefs.getString(tokenKey);
  }

  Future<void> saveToken(String value) async {
    _token = value;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(tokenKey, value);
  }

  Future<void> clearToken() async {
    _token = null;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(tokenKey);
  }

  Map<String, String> _headers({bool json = false}) {
    return {
      'Accept': 'application/json',
      if (json) 'Content-Type': 'application/json',
      if (_token != null) 'Authorization': 'Bearer $_token',
    };
  }

  Uri _uri(String path, [Map<String, dynamic>? query]) {
    final cleaned = query?.map((key, value) => MapEntry(key, '$value'))
      ?..removeWhere((_, value) => value.isEmpty);

    return Uri.parse('$apiBaseUrl$path').replace(
      queryParameters: (cleaned == null || cleaned.isEmpty) ? null : cleaned,
    );
  }

  Future<Map<String, dynamic>> get(String path, [Map<String, dynamic>? query]) async {
    final response = await http.get(_uri(path, query), headers: _headers());

    return _decode(response);
  }

  Future<Map<String, dynamic>> post(String path, [Map<String, dynamic>? body]) async {
    final response = await http.post(
      _uri(path),
      headers: _headers(json: true),
      body: body == null ? null : jsonEncode(body),
    );

    return _decode(response);
  }

  Future<Map<String, dynamic>> put(String path, [Map<String, dynamic>? body]) async {
    final response = await http.put(
      _uri(path),
      headers: _headers(json: true),
      body: body == null ? null : jsonEncode(body),
    );

    return _decode(response);
  }

  Future<Map<String, dynamic>> delete(String path) async {
    final response = await http.delete(_uri(path), headers: _headers());

    return _decode(response);
  }

  /// Kirim satu berkas sebagai form-data, dipakai untuk bukti pembayaran.
  Future<Map<String, dynamic>> uploadFile(
    String path,
    String field,
    String filePath,
  ) async {
    final request = http.MultipartRequest('POST', _uri(path))
      ..headers.addAll(_headers())
      ..files.add(await http.MultipartFile.fromPath(field, filePath));

    final response = await http.Response.fromStream(await request.send());

    return _decode(response);
  }

  Map<String, dynamic> _decode(http.Response response) {
    late final Map<String, dynamic> data;

    try {
      data = jsonDecode(response.body) as Map<String, dynamic>;
    } catch (_) {
      throw ApiException(
        'Server tidak dapat dihubungi. Pastikan backend sedang berjalan.',
        statusCode: response.statusCode,
      );
    }

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return data;
    }

    throw ApiException(_messageFrom(data), statusCode: response.statusCode);
  }

  /// Ambil pesan pertama dari galat validasi, atau pesan umum dari backend.
  String _messageFrom(Map<String, dynamic> data) {
    final errors = data['errors'];

    if (errors is Map && errors.isNotEmpty) {
      final first = errors.values.first;

      if (first is List && first.isNotEmpty) {
        return '${first.first}';
      }
    }

    return '${data['message'] ?? 'Terjadi kesalahan. Coba lagi.'}';
  }
}