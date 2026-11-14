import 'dart:convert';

import 'package:flutter/rendering.dart' show RenderParagraph;
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';
import 'package:workload_mobile/api/api_client.dart';
import 'package:workload_mobile/api/models.dart';
import 'package:workload_mobile/auth/token_store.dart';
import 'package:workload_mobile/config.dart';
import 'package:workload_mobile/main.dart';
import 'package:workload_mobile/screens/activities_screen.dart';
import 'package:workload_mobile/screens/groups_screen.dart';
import 'package:workload_mobile/ui/widgets.dart';

/// Klien API yang sudah login, dengan jawaban server palsu per path.
ApiClient apiWith(Map<String, Object> responses) => ApiClient(
      store: MemoryTokenStore()..session = const StoredSession(baseUrl: 'http://10.0.2.2:8000', token: 'tok'),
      requireHttps: false,
      httpClient: MockClient((request) async {
        final body = responses[request.url.path];
        return body == null
            ? http.Response(jsonEncode({'message': 'Tidak ditemukan.'}), 404, headers: {'content-type': 'application/json'})
            : http.Response(jsonEncode(body), 200, headers: {'content-type': 'application/json'});
      }),
    );

/// Layar tinggi supaya seluruh isi halaman detail ikut dibangun tanpa perlu menggulir.
void useTallScreen(WidgetTester tester) {
  tester.view.physicalSize = const Size(1200, 4000);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);
}

const activityJson = {
  'code': 'ACT-0001',
  'name': 'Input invoice supplier ke sistem akuntansi',
  'employee': {'code': 'EMP-001', 'name': 'Fajar'},
  'department': {'id': 1, 'name': 'Finance'},
  'fte': 0.1458,
  'level': 'high',
  'status': 'success',
  'saving': 0.1021,
  'group': {'code': 'manual_data_entry', 'name': 'Input data manual'},
  'description': 'Mengetik ulang data invoice ke sistem akuntansi.',
  'frequency': 'daily',
  'volume': 7,
  'duration_minutes': 10,
  'annual_minutes': 17500,
  'reason': 'Berulang dan aturannya jelas.',
  'recommendation': 'Terapkan OCR dan RPA.',
  'error': null,
  'model': 'deepseek/deepseek-v4.1-flash-1017',
  'prompt_version': 'f8db199a0a69',
  'source': 'cache',
};

void main() {
  testWidgets('detail aktivitas memakai istilah dan format angka yang sama dengan website', (tester) async {
    useTallScreen(tester);
    final api = apiWith({'/api/v1/activities/ACT-0001': activityJson});

    await tester.pumpWidget(MaterialApp(home: ActivityDetailScreen(api: api, code: 'ACT-0001')));
    await tester.pumpAndSettle();

    expect(find.text('Harian'), findsOneWidget);
    expect(find.text('daily'), findsNothing);
    expect(find.text('17 500'), findsOneWidget);
    expect(find.text('0.1021 (dihitung sistem)'), findsOneWidget);
  });

  testWidgets('frekuensi mingguan dan bulanan juga ditulis dalam bahasa Indonesia', (tester) async {
    useTallScreen(tester);
    final api = apiWith({
      '/api/v1/activities/ACT-0002': {...activityJson, 'code': 'ACT-0002', 'frequency': 'weekly'},
      '/api/v1/activities/ACT-0003': {...activityJson, 'code': 'ACT-0003', 'frequency': 'monthly'},
    });

    // Key per kode: tanpa itu Flutter memakai ulang State layar sebelumnya dan tidak memuat aktivitas kedua.
    for (final (code, label) in [('ACT-0002', 'Mingguan'), ('ACT-0003', 'Bulanan')]) {
      await tester.pumpWidget(MaterialApp(home: ActivityDetailScreen(key: ValueKey(code), api: api, code: code)));
      await tester.pumpAndSettle();
      expect(find.text(label), findsOneWidget);
    }
  });

  testWidgets('kesimpulan menyebut bahwa angka penghematan dihitung sistem', (tester) async {
    final conclusion = Conclusion.fromJson({'status': 'fresh', 'summary': 'Ringkasan dari AI.', 'priorities': []});
    final numbers = Numbers.fromJson({'activity_count': 3, 'fte': 0.8458, 'saving': 0.3596, 'saving_percent': 42.5});

    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: ConclusionCard(title: 'Kesimpulan AI', conclusion: conclusion, numbers: numbers)),
    ));

    expect(find.text('Estimasi pengurangan beban kerja (dihitung sistem): 0.3596 FTE dari 0.8458 FTE.'), findsOneWidget);
  });

  testWidgets('detail grup menampilkan nama grup lengkap di isi halaman', (tester) async {
    useTallScreen(tester);
    const name = 'Rekonsiliasi dan pencocokan data keuangan';
    final api = apiWith({
      '/api/v1/groups/reconciliation': {
        'code': 'reconciliation',
        'name': name,
        'description': 'Mencocokkan transaksi antar sumber.',
        'department_count': 4,
        'consistent': true,
        'activity_count': 4,
        'fte': 2.0104,
        'saving': 1.4073,
        'saving_percent': 70.0,
        'members': [],
      },
    });

    await tester.pumpWidget(MaterialApp(home: GroupDetailScreen(api: api, code: 'reconciliation', title: name)));
    await tester.pumpAndSettle();

    // Judul di AppBar terpotong kalau panjang, jadi nama lengkap harus ada juga di isi halaman.
    expect(find.descendant(of: find.byType(ListView), matching: find.text(name)), findsOneWidget);
  });

  testWidgets('petunjuk alamat server terbaca utuh di layar HP', (tester) async {
    // Ukuran layar Pixel 7: 1080 x 2400 piksel, kepadatan 2.625 (sekitar 411 x 914 dp).
    tester.view.physicalSize = const Size(1080, 2400);
    tester.view.devicePixelRatio = 2.625;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(WorkloadApp(
      config: const AppConfig(fixedBaseUrl: '', demoBuild: true),
      store: MemoryTokenStore(),
      httpClient: MockClient((_) async => http.Response('', 404)),
    ));
    await tester.pumpAndSettle();

    // Satu alamat per baris, supaya baris tidak terputus di tengah alamat.
    const hint = 'Emulator: http://10.0.2.2:8000\nHP lewat USB: http://localhost:8000';
    expect(find.text(hint), findsOneWidget);
    // Huruf di tes widget adalah huruf khusus tes (setiap huruf selebar kotak), jadi petunjuk ini butuh 4 baris
    // di sini, sedangkan di HP sungguhan cukup 2 baris (dicek dengan screenshot emulator). Kalau huruf atau
    // bawaan Flutter berubah, tes ini gagal dengan jelas; ia tidak bisa diam-diam lulus saat teksnya terpotong.
    expect(tester.renderObject<RenderParagraph>(find.text(hint)).didExceedMaxLines, isFalse);
  });
}
