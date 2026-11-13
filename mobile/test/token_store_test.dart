import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:workload_mobile/auth/token_store.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('sesi disimpan, dibaca, dan dihapus lewat penyimpanan aman perangkat', () async {
    FlutterSecureStorage.setMockInitialValues({});
    final store = SecureTokenStore();

    expect(await store.read(), isNull);

    await store.save(const StoredSession(baseUrl: 'http://10.0.2.2:8000', token: 'abc'));
    final session = await store.read();
    expect(session?.token, 'abc');
    expect(session?.baseUrl, 'http://10.0.2.2:8000');

    await store.clear();
    expect(await store.read(), isNull);
  });
}
