# Aplikasi Flutter · Workload Assessment

Aplikasi Android yang **hanya membaca** dashboard dan hasil analisis AI lewat API Laravel (`/api/v1`). Impor, analisis, dan export tetap dilakukan di website.

## Layar

- **Login:** alamat server (khusus build demo), email, dan password.
- **Dashboard:** total FTE, potensi penghematan, perbandingan departemen, sebaran level, grup teratas, dan kesimpulan AI perusahaan.
- **Aktivitas:** daftar dengan pencarian dan filter level, serta detailnya (alasan, rekomendasi, penghematan, model, versi prompt).
- **Grup:** aktivitas serupa lintas departemen, beserta anggotanya.
- **Kesimpulan:** per departemen dan per karyawan, berisi ringkasan, prioritas, dan status "perlu diperbarui".

## Keamanan

- **Token:** berizin `read`, berlaku 8 jam, dan disimpan di penyimpanan aman perangkat (`flutter_secure_storage`: Android Keystore atau iOS Keychain), bukan penyimpanan biasa.
- **Token ditolak (kedaluwarsa atau dicabut):** sesi dihapus dan pengguna kembali ke layar login. Logout mencabut token di server.
- **Rahasia:** tidak ada rahasia di dalam aplikasi. Kunci AI hanya ada di server.
- **Build produksi:** alamat server dikunci saat build, dan **HTTP polos ditolak**.
- **Build demo:** alamat server diisi di layar login, dan HTTP diizinkan supaya bisa memakai server lokal.
- **Lapisan Android:** HTTP polos hanya diizinkan ke `10.0.2.2` (komputer, dilihat dari emulator), `localhost`, dan `127.0.0.1` (`android/app/src/main/res/xml/network_security_config.xml`). Alamat lain wajib HTTPS, walaupun build demo.
- **Backup dimatikan** (`android:allowBackup="false"`), supaya token tidak ikut tersalin ke perangkat lain.

## Menjalankan

Prasyarat: Flutter 3.50 (Dart 3.14) atau lebih baru, dan Android SDK (lewat Android Studio) untuk emulator dan APK. Website harus sudah berjalan (`docker compose up -d app worker`).

```bash
cd mobile
flutter pub get
flutter analyze                                 # analisis kode: tanpa temuan
flutter test                                    # 11 tes unit dan widget
flutter run --dart-define=DEMO_BUILD=true       # emulator; alamat server: http://10.0.2.2:8000
```

- **Di HP Android (kabel USB):** aktifkan *USB debugging* di HP, jalankan `adb reverse tcp:8000 tcp:8000` di komputer, lalu di layar login isi `http://localhost:8000`. Server tetap hanya terbuka di komputer (`127.0.0.1`), tidak di jaringan Wi-Fi.
- **APK demo:** `flutter build apk --release --dart-define=DEMO_BUILD=true`. Hasilnya ada di `build/app/outputs/flutter-apk/app-release.apk`.
- **Build produksi (wajib HTTPS):** `flutter build apk --release --dart-define=API_BASE_URL=https://server-anda.example`
