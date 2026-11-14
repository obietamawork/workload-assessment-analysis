import 'package:material_ui/material_ui.dart';
import 'package:http/http.dart' as http;

import 'api/api_client.dart';
import 'auth/token_store.dart';
import 'config.dart';
import 'screens/home_screen.dart';
import 'screens/login_screen.dart';

void main() {
  runApp(WorkloadApp(config: AppConfig.fromEnvironment(), store: SecureTokenStore()));
}

/// Akar aplikasi: memeriksa sesi tersimpan, lalu menampilkan layar login atau beranda.
/// Kalau server menolak token (kedaluwarsa atau dicabut), pengguna dikembalikan ke layar login.
class WorkloadApp extends StatefulWidget {
  const WorkloadApp({super.key, required this.config, required this.store, this.httpClient});

  final AppConfig config;
  final TokenStore store;
  final http.Client? httpClient;

  @override
  State<WorkloadApp> createState() => _WorkloadAppState();
}

class _WorkloadAppState extends State<WorkloadApp> {
  final _navigatorKey = GlobalKey<NavigatorState>();
  late final ApiClient _api = ApiClient(
    store: widget.store,
    requireHttps: widget.config.requireHttps,
    httpClient: widget.httpClient,
    onUnauthorized: _backToLogin,
  );

  bool? _signedIn;

  @override
  void initState() {
    super.initState();
    widget.store.read().then((session) {
      if (mounted) setState(() => _signedIn = session != null);
    });
  }

  void _backToLogin() {
    _navigatorKey.currentState?.popUntil((route) => route.isFirst);
    if (mounted) setState(() => _signedIn = false);
  }

  Future<void> _logout() async {
    await _api.logout();
    _backToLogin();
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      navigatorKey: _navigatorKey,
      title: 'Workload Assessment',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(colorSchemeSeed: const Color(0xFF0F172A), useMaterial3: true),
      home: switch (_signedIn) {
        null => const Scaffold(body: Center(child: CircularProgressIndicator())),
        true => HomeScreen(api: _api, onLogout: _logout),
        false => LoginScreen(
            api: _api,
            config: widget.config,
            onSignedIn: () => setState(() => _signedIn = true),
          ),
      },
    );
  }
}
