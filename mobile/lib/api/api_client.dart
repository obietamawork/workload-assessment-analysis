import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../auth/token_store.dart';
import 'models.dart';

/// Gagal biasa dari server atau jaringan; pesannya aman ditampilkan.
class ApiException implements Exception {
  ApiException(this.message);

  final String message;

  @override
  String toString() => message;
}

/// Token tidak ada, salah, dicabut, atau kedaluwarsa: pengguna harus login lagi.
class UnauthorizedException extends ApiException {
  UnauthorizedException() : super('Sesi berakhir. Silakan masuk lagi.');
}

/// Klien API Laravel (/api/v1). Hanya membaca data: tidak ada fungsi untuk impor, analisis, atau export.
class ApiClient {
  ApiClient({
    required this.store,
    required this.requireHttps,
    http.Client? httpClient,
    this.onUnauthorized,
  }) : _http = httpClient ?? http.Client();

  final TokenStore store;
  final bool requireHttps;
  final void Function()? onUnauthorized;
  final http.Client _http;

  static const _timeout = Duration(seconds: 20);

  Uri _uri(String baseUrl, String path, [Map<String, String>? query]) {
    final base = Uri.tryParse(baseUrl.trim());
    if (base == null || !base.hasScheme || base.host.isEmpty || !{'http', 'https'}.contains(base.scheme)) {
      throw ApiException('Alamat server tidak valid. Contoh: http://10.0.2.2:8000');
    }
    if (requireHttps && base.scheme != 'https') {
      throw ApiException('Aplikasi ini wajib memakai HTTPS agar token tidak dapat disadap.');
    }
    final basePath = base.path.endsWith('/') ? base.path.substring(0, base.path.length - 1) : base.path;
    return base.replace(path: '$basePath$path', queryParameters: query == null || query.isEmpty ? null : query);
  }

  /// Login dan simpan token di penyimpanan aman. Melempar [ApiException] dengan pesan dari server.
  Future<String> login({required String baseUrl, required String email, required String password}) async {
    final response = await _send(() => _http.post(
          _uri(baseUrl, '/api/v1/login'),
          headers: const {'Accept': 'application/json', 'Content-Type': 'application/json'},
          body: jsonEncode({'email': email.trim(), 'password': password, 'device_name': 'Aplikasi Flutter'}),
        ));

    final body = _decode(response);
    if (response.statusCode != 201 || body['token'] is! String) {
      throw ApiException(_message(body, 'Gagal masuk. Coba lagi.'));
    }

    await store.save(StoredSession(baseUrl: baseUrl.trim(), token: body['token'] as String));
    final user = body['user'];
    return user is Map && user['name'] is String ? user['name'] as String : email;
  }

  /// Cabut token di server, lalu hapus dari perangkat. Tetap keluar walau server tidak terjangkau.
  Future<void> logout() async {
    final session = await store.read();
    if (session != null) {
      try {
        await _http
            .post(_uri(session.baseUrl, '/api/v1/logout'), headers: _headers(session.token))
            .timeout(_timeout);
      } catch (_) {
        // Token tetap dihapus dari perangkat; di server ia kedaluwarsa sendiri dalam 8 jam.
      }
    }
    await store.clear();
  }

  Future<Map<String, dynamic>> getJson(String path, {Map<String, String>? query}) async {
    final session = await store.read();
    if (session == null) {
      throw UnauthorizedException();
    }

    final response = await _send(() => _http.get(_uri(session.baseUrl, path, query), headers: _headers(session.token)));

    if (response.statusCode == 401 || response.statusCode == 403) {
      await store.clear();
      onUnauthorized?.call();
      throw UnauthorizedException();
    }

    final body = _decode(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(_message(body, 'Server mengalami gangguan (${response.statusCode}).'));
    }
    return body;
  }

  Future<Dashboard> dashboard() async => Dashboard.fromJson(await getJson('/api/v1/dashboard'));

  Future<ActivityPage> activities({String? level, String? search, int page = 1}) async {
    final query = <String, String>{'page': '$page', 'per_page': '20'};
    if (level != null && level.isNotEmpty) query['level'] = level;
    if (search != null && search.trim().isNotEmpty) query['q'] = search.trim();
    return ActivityPage.fromJson(await getJson('/api/v1/activities', query: query));
  }

  Future<ActivityDetail> activity(String code) async =>
      ActivityDetail.fromJson(await getJson('/api/v1/activities/${Uri.encodeComponent(code)}'));

  Future<List<GroupSummary>> groups() async =>
      _list(await getJson('/api/v1/groups')).map(GroupSummary.fromJson).toList();

  Future<GroupDetail> group(String code) async =>
      GroupDetail.fromJson(await getJson('/api/v1/groups/${Uri.encodeComponent(code)}'));

  Future<List<ScopeSummary>> departments() async =>
      _list(await getJson('/api/v1/departments')).map(ScopeSummary.fromDepartmentJson).toList();

  Future<ScopeDetail> department(int id) async => ScopeDetail.fromDepartmentJson(await getJson('/api/v1/departments/$id'));

  Future<List<ScopeSummary>> employees() async =>
      _list(await getJson('/api/v1/employees')).map(ScopeSummary.fromEmployeeJson).toList();

  Future<ScopeDetail> employee(String code) async =>
      ScopeDetail.fromEmployeeJson(await getJson('/api/v1/employees/${Uri.encodeComponent(code)}'));

  Map<String, String> _headers(String token) => {'Accept': 'application/json', 'Authorization': 'Bearer $token'};

  Future<http.Response> _send(Future<http.Response> Function() request) async {
    try {
      return await request().timeout(_timeout);
    } on ApiException {
      rethrow;
    } on TimeoutException {
      throw ApiException('Server tidak menjawab. Periksa alamat server dan koneksi.');
    } catch (_) {
      throw ApiException('Tidak bisa terhubung ke server. Periksa alamat server dan koneksi.');
    }
  }

  Map<String, dynamic> _decode(http.Response response) {
    try {
      final decoded = jsonDecode(utf8.decode(response.bodyBytes));
      return decoded is Map<String, dynamic> ? decoded : <String, dynamic>{};
    } catch (_) {
      return <String, dynamic>{};
    }
  }

  String _message(Map<String, dynamic> body, String fallback) =>
      body['message'] is String && (body['message'] as String).isNotEmpty ? body['message'] as String : fallback;

  List<Map<String, dynamic>> _list(Map<String, dynamic> body) =>
      (body['data'] as List? ?? const []).whereType<Map<String, dynamic>>().toList();
}
