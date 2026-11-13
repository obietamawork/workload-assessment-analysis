import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Sesi tersimpan: alamat server dan token API.
class StoredSession {
  const StoredSession({required this.baseUrl, required this.token});

  final String baseUrl;
  final String token;
}

/// Tempat menyimpan sesi. Versi aslinya memakai penyimpanan aman perangkat
/// (Android Keystore / iOS Keychain), bukan penyimpanan biasa.
abstract class TokenStore {
  Future<StoredSession?> read();
  Future<void> save(StoredSession session);
  Future<void> clear();
}

class SecureTokenStore implements TokenStore {
  SecureTokenStore([FlutterSecureStorage? storage]) : _storage = storage ?? const FlutterSecureStorage();

  static const _tokenKey = 'api_token';
  static const _baseUrlKey = 'api_base_url';

  final FlutterSecureStorage _storage;

  @override
  Future<StoredSession?> read() async {
    final token = await _storage.read(key: _tokenKey);
    final baseUrl = await _storage.read(key: _baseUrlKey);
    if (token == null || token.isEmpty || baseUrl == null || baseUrl.isEmpty) {
      return null;
    }
    return StoredSession(baseUrl: baseUrl, token: token);
  }

  @override
  Future<void> save(StoredSession session) async {
    await _storage.write(key: _baseUrlKey, value: session.baseUrl);
    await _storage.write(key: _tokenKey, value: session.token);
  }

  @override
  Future<void> clear() async {
    await _storage.delete(key: _tokenKey);
  }
}

/// Untuk tes: menyimpan di memori saja.
class MemoryTokenStore implements TokenStore {
  StoredSession? session;

  @override
  Future<StoredSession?> read() async => session;

  @override
  Future<void> save(StoredSession value) async => session = value;

  @override
  Future<void> clear() async => session = null;
}
