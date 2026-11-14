import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:workload_mobile/auth/token_store.dart';
import 'package:workload_mobile/config.dart';
import 'package:workload_mobile/main.dart';

http.Response jsonResponse(Object body, int status) =>
    http.Response(jsonEncode(body), status, headers: {'content-type': 'application/json'});

const demoConfig = AppConfig(fixedBaseUrl: '', demoBuild: true);

final dashboardJson = {
  'totals': {'activity_count': 60, 'assessed_count': 60, 'employee_count': 20, 'department_count': 4, 'fte': 16.7836, 'saving': 8.1828, 'saving_percent': 48.8},
  'level_distribution': {'high': 26, 'medium': 13, 'low': 21, 'unassessed': 0},
  'departments': [
    {'id': 1, 'name': 'Finance', 'employee_count': 5, 'activity_count': 15, 'fte': 4.19, 'saving': 2.195, 'saving_percent': 52.4},
  ],
  'top_groups': [
    {'code': 'manual_data_entry', 'name': 'Input data manual', 'description': 'Mengetik ulang data.', 'department_count': 4, 'consistent': true, 'activity_count': 4, 'fte': 1.2708, 'saving': 0.8896, 'saving_percent': 70.0},
  ],
  'company_conclusion': {
    'status': 'stale',
    'summary': 'Potensi otomasi terbesar ada pada pekerjaan administratif yang berulang.',
    'priorities': [
      {'code': 'manual_data_entry', 'label': 'Input data manual', 'reason': 'Penghematan besar dan aturannya jelas.'},
    ],
  },
  'latest_run': null,
  'model': 'deepseek/deepseek-v4.1-flash-1017',
};

/// Server palsu: login, dashboard, dan daftar kosong untuk tab lain.
MockClient fakeServer({int loginStatus = 201}) => MockClient((request) async {
      switch (request.url.path) {
        case '/api/v1/login':
          return loginStatus == 201
              ? jsonResponse({'token': 'tok', 'token_type': 'Bearer', 'user': {'name': 'Demo PT ABC', 'email': 'demo@ptabc.test'}}, 201)
              : jsonResponse({'message': 'Email atau kata sandi salah.'}, loginStatus);
        case '/api/v1/dashboard':
          return jsonResponse(dashboardJson, 200);
        default:
          return jsonResponse({'data': [], 'meta': {'current_page': 1, 'last_page': 1, 'per_page': 20, 'total': 0}}, 200);
      }
    });

Future<void> signIn(WidgetTester tester, {String password = 'Demo#2026!'}) async {
  await tester.enterText(find.byKey(const Key('email')), 'demo@ptabc.test');
  await tester.enterText(find.byKey(const Key('password')), password);
  await tester.tap(find.text('Masuk'));
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('login yang salah menampilkan pesan dari server', (tester) async {
    await tester.pumpWidget(WorkloadApp(config: demoConfig, store: MemoryTokenStore(), httpClient: fakeServer(loginStatus: 422)));
    await tester.pumpAndSettle();

    expect(find.text('Kata sandi'), findsOneWidget);

    await signIn(tester, password: 'salah');

    expect(find.text('Email atau kata sandi salah.'), findsOneWidget);
    expect(find.text('Masuk'), findsOneWidget);
  });

  testWidgets('login berhasil membuka dashboard dengan angka dan kesimpulan dari server', (tester) async {
    final store = MemoryTokenStore();
    await tester.pumpWidget(WorkloadApp(config: demoConfig, store: store, httpClient: fakeServer()));
    await tester.pumpAndSettle();

    await signIn(tester);

    expect(store.session?.token, 'tok');
    expect(find.text('16.7836'), findsOneWidget);
    // Kartu kesimpulan ada di bawah layar. ListView hanya membangun bagian yang terlihat, jadi gulir dulu seperti pengguna.
    await tester.scrollUntilVisible(find.text('Perlu diperbarui'), 300, scrollable: find.byType(Scrollable).first);
    expect(find.text('Perlu diperbarui'), findsOneWidget);
    expect(find.textContaining('Potensi otomasi terbesar'), findsOneWidget);
  });

  testWidgets('token kedaluwarsa membawa pengguna kembali ke layar login', (tester) async {
    final store = MemoryTokenStore()..session = const StoredSession(baseUrl: 'http://10.0.2.2:8000', token: 'lama');
    final client = MockClient((_) async => jsonResponse({'message': 'Sesi habis atau token tidak valid.'}, 401));

    await tester.pumpWidget(WorkloadApp(config: demoConfig, store: store, httpClient: client));
    await tester.pumpAndSettle();

    expect(find.text('Masuk'), findsOneWidget);
    expect(store.session, isNull);
  });

  testWidgets('build produksi menyembunyikan isian alamat server', (tester) async {
    const production = AppConfig(fixedBaseUrl: 'https://server.contoh.test', demoBuild: false);

    await tester.pumpWidget(WorkloadApp(config: production, store: MemoryTokenStore(), httpClient: fakeServer()));
    await tester.pumpAndSettle();

    expect(find.text('Alamat server'), findsNothing);
  });
}
