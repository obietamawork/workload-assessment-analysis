import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:workload_mobile/api/api_client.dart';
import 'package:workload_mobile/auth/token_store.dart';

http.Response jsonResponse(Object body, int status) =>
    http.Response(jsonEncode(body), status, headers: {'content-type': 'application/json'});

void main() {
  late MemoryTokenStore store;

  setUp(() => store = MemoryTokenStore());

  test('login menyimpan token dan mengirim kredensial ke /api/v1/login', () async {
    http.Request? sent;
    final api = ApiClient(
      store: store,
      requireHttps: false,
      httpClient: MockClient((request) async {
        sent = request;
        return jsonResponse({
          'token': 'token-rahasia',
          'token_type': 'Bearer',
          'user': {'name': 'Demo PT ABC', 'email': 'demo@ptabc.test'},
        }, 201);
      }),
    );

    final name = await api.login(baseUrl: 'http://10.0.2.2:8000', email: 'demo@ptabc.test', password: 'Demo#2026!');

    expect(name, 'Demo PT ABC');
    expect(sent!.url.toString(), 'http://10.0.2.2:8000/api/v1/login');
    expect(jsonDecode(sent!.body)['email'], 'demo@ptabc.test');
    expect(store.session?.token, 'token-rahasia');
  });

  test('login gagal menampilkan pesan server dan tidak menyimpan apa pun', () async {
    final api = ApiClient(
      store: store,
      requireHttps: false,
      httpClient: MockClient((_) async => jsonResponse({'message': 'Email atau password salah.'}, 422)),
    );

    await expectLater(
      api.login(baseUrl: 'http://10.0.2.2:8000', email: 'demo@ptabc.test', password: 'salah'),
      throwsA(isA<ApiException>().having((e) => e.message, 'message', 'Email atau password salah.')),
    );
    expect(store.session, isNull);
  });

  test('token kedaluwarsa (401) menghapus sesi dan memanggil kembali ke layar login', () async {
    store.session = const StoredSession(baseUrl: 'http://10.0.2.2:8000', token: 'kedaluwarsa');
    var signedOut = false;
    final api = ApiClient(
      store: store,
      requireHttps: false,
      onUnauthorized: () => signedOut = true,
      httpClient: MockClient((_) async => jsonResponse({'message': 'Sesi habis atau token tidak valid.'}, 401)),
    );

    await expectLater(api.dashboard(), throwsA(isA<UnauthorizedException>()));
    expect(store.session, isNull);
    expect(signedOut, isTrue);
  });

  test('build non-demo menolak HTTP polos tanpa mengirim apa pun', () async {
    var requests = 0;
    final api = ApiClient(
      store: store,
      requireHttps: true,
      httpClient: MockClient((_) async {
        requests++;
        return jsonResponse({}, 201);
      }),
    );

    await expectLater(
      api.login(baseUrl: 'http://192.168.1.5:8000', email: 'demo@ptabc.test', password: 'x'),
      throwsA(isA<ApiException>()),
    );
    expect(requests, 0);
  });

  test('token dikirim sebagai Bearer dan angka bulat dari JSON tetap terbaca', () async {
    store.session = const StoredSession(baseUrl: 'https://contoh.test', token: 'tok');
    String? authorization;
    final api = ApiClient(
      store: store,
      requireHttps: true,
      httpClient: MockClient((request) async {
        authorization = request.headers['Authorization'];
        return jsonResponse({
          'totals': {'activity_count': 60, 'fte': 16.7836, 'saving': 0, 'saving_percent': 0},
          'level_distribution': {'high': 0, 'medium': 0, 'low': 0, 'unassessed': 60},
          'departments': [],
          'top_groups': [],
          'company_conclusion': {'status': 'waiting', 'summary': null, 'priorities': []},
          'model': 'deepseek/deepseek-v4.1-flash-1017',
        }, 200);
      }),
    );

    final dashboard = await api.dashboard();

    expect(authorization, 'Bearer tok');
    expect(dashboard.totals.fte, 16.7836);
    expect(dashboard.totals.saving, 0.0);
    expect(dashboard.levels['unassessed'], 60);
    expect(dashboard.companyConclusion.statusLabel, 'menunggu analisis selesai');
  });

  test('logout tetap menghapus token walau server tidak terjangkau', () async {
    store.session = const StoredSession(baseUrl: 'http://10.0.2.2:8000', token: 'tok');
    final api = ApiClient(
      store: store,
      requireHttps: false,
      httpClient: MockClient((_) async => throw http.ClientException('offline')),
    );

    await api.logout();

    expect(store.session, isNull);
  });
}
