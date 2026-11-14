/// Pengaturan build.
///
/// Build produksi: alamat server dikunci saat build dan wajib HTTPS:
///   flutter build apk --dart-define=API_BASE_URL=https://server-anda.example
///
/// Build demo untuk server lokal: alamat server diisi di layar login dan HTTP diizinkan:
///   flutter build apk --dart-define=DEMO_BUILD=true
class AppConfig {
  const AppConfig({required this.fixedBaseUrl, required this.demoBuild});

  factory AppConfig.fromEnvironment() => const AppConfig(
        fixedBaseUrl: String.fromEnvironment('API_BASE_URL'),
        demoBuild: bool.fromEnvironment('DEMO_BUILD'),
      );

  /// Kosong berarti alamat server diisi di layar login (build demo).
  final String fixedBaseUrl;
  final bool demoBuild;

  bool get serverIsFixed => fixedBaseUrl.isNotEmpty;

  /// HTTP polos hanya untuk build demo; build lain wajib HTTPS supaya token tidak bisa disadap.
  bool get requireHttps => !demoBuild;

  /// Emulator Android menjangkau komputer sendiri lewat 10.0.2.2.
  String get defaultBaseUrl => serverIsFixed ? fixedBaseUrl : 'http://10.0.2.2:8000';
}
