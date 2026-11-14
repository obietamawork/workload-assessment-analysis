# Aplikasi Flutter · Workload Assessment

Aplikasi Android yang **hanya membaca** dashboard dan hasil analisis AI lewat API Laravel (`/api/v1`). Impor, analisis, dan export tetap dilakukan di website.

## Layar

- **Login:** alamat server (khusus build demo), email, dan kata sandi.
- **Dashboard:** total FTE, potensi penghematan, perbandingan departemen, sebaran level, grup teratas, dan kesimpulan AI perusahaan.
- **Aktivitas:** daftar dengan pencarian dan filter level, serta detailnya (alasan, rekomendasi, penghematan, model, versi prompt).
- **Grup:** aktivitas serupa lintas departemen, beserta anggotanya.
- **Kesimpulan:** per departemen dan per karyawan, berisi ringkasan, prioritas, dan status "Perlu diperbarui".

## Keamanan

- **Token:** berizin `read`, berlaku 8 jam, dan disimpan di penyimpanan aman perangkat (`flutter_secure_storage`: Android Keystore atau iOS Keychain), bukan penyimpanan biasa.
- **Token ditolak (kedaluwarsa atau dicabut):** sesi dihapus dan pengguna kembali ke layar login. Logout mencabut token di server.
- **Rahasia:** tidak ada rahasia di dalam aplikasi. Kunci AI hanya ada di server.
- **Build produksi:** alamat server dikunci saat build, dan **HTTP polos ditolak**.
- **Build demo:** alamat server diisi di layar login, dan HTTP diizinkan supaya bisa memakai server lokal.
- **Lapisan Android:** HTTP polos hanya diizinkan ke `10.0.2.2` (komputer, dilihat dari emulator), `localhost`, dan `127.0.0.1` (`android/app/src/main/res/xml/network_security_config.xml`). Alamat lain wajib HTTPS, walaupun build demo.
- **Backup dimatikan** (`android:allowBackup="false"`), supaya token tidak ikut tersalin ke perangkat lain.

## Menjalankan

Prasyarat: Flutter 3.50 (Dart 3.14) atau lebih baru, JDK 17 atau lebih baru, dan Android SDK untuk emulator dan APK. Android SDK bisa dipasang lewat Android Studio, atau cukup lewat terminal (lihat di bawah). Website harus sudah berjalan (`docker compose up -d app worker`).

```bash
cd mobile
flutter pub get
flutter analyze                                 # analisis kode: tanpa temuan
flutter test                                    # 18 tes unit dan widget
flutter run --dart-define=DEMO_BUILD=true       # emulator; alamat server: http://10.0.2.2:8000
```

- **Di HP Android (kabel USB):** aktifkan *USB debugging* di HP, jalankan `adb reverse tcp:8000 tcp:8000` di komputer, lalu di layar login isi `http://localhost:8000`. Server tetap hanya terbuka di komputer (`127.0.0.1`), tidak di jaringan Wi-Fi.
- **APK demo:** `flutter build apk --release --dart-define=DEMO_BUILD=true`. Hasilnya ada di `build/app/outputs/flutter-apk/app-release.apk`.
- **Build produksi (wajib HTTPS):** `flutter build apk --release --dart-define=API_BASE_URL=https://server-anda.example`
- **Tanda tangan APK:** build release masih memakai kunci debug bawaan template Flutter. Cukup untuk uji coba dan emulator, tetapi untuk distribusi resmi perlu kunci rilis sendiri.

## Emulator tanpa Android Studio

Cara ini yang dipakai saat pengembangan di Windows. Kebutuhannya hanya JDK, Android command-line tools, dan fitur Windows **Windows Hypervisor Platform** (WHPX) yang aktif, supaya emulator memakai prosesor langsung.

**Persiapan:**
- **Command-line tools:** unduh *Command line tools only* dari halaman unduhan Android Studio (developer.android.com/studio), lalu ekstrak ke `%LOCALAPPDATA%\Android\Sdk\cmdline-tools\latest`.
- **Variabel dan PATH:** isi `ANDROID_HOME` dengan folder SDK dan `JAVA_HOME` dengan folder JDK. Tambahkan juga tiga folder di dalam SDK ke PATH: `cmdline-tools\latest\bin`, `platform-tools`, dan `emulator`.
- **Lisensi:** `android sdk install` otomatis mencatat persetujuan **lisensi Android SDK** dari Google, tanpa bertanya. Dengan menjalankannya, Anda menyetujui lisensi itu.

```powershell
# 1. Paket SDK, dipasang satu per satu. cmdline-tools versi 23 memakai perintah `android sdk`;
#    versi lama memakai `sdkmanager "platform-tools" ...`.
android sdk install platform-tools
android sdk install emulator
android sdk install platforms/android-36
android sdk install build-tools/36.0.0
android sdk install ndk/28.2.13676358
android sdk install system-images/android-36/google_apis/x86_64

# 2. Perangkat virtual Pixel 7 (Android 16), lalu nyalakan
avdmanager create avd -n workload_pixel7 -k "system-images;android-36;google_apis;x86_64" -d pixel_7
emulator -avd workload_pixel7

# 3. Arahkan Flutter ke SDK dan JDK, lalu build dan pasang APK
flutter config --android-sdk "$env:LOCALAPPDATA\Android\Sdk" --jdk-dir "C:\path\ke\jdk"
flutter build apk --release --dart-define=DEMO_BUILD=true
adb install -r build/app/outputs/flutter-apk/app-release.apk
```

Profil Pixel 7 dari `avdmanager` sudah memakai RAM 2 GB. Sebelum emulator pertama kali dinyalakan, ubah dua baris di `%USERPROFILE%\.android\avd\workload_pixel7.avd\config.ini`:
- `hw.keyboard=yes`, supaya bisa mengetik dengan keyboard laptop;
- `hw.gpu.enabled=yes`, supaya tampilan lebih lancar.

**Sudah diuji** di emulator Pixel 7 dengan Android 16 (API 36) pada 14 November 2026. Yang dicoba: login, dashboard, daftar dan detail aktivitas, grup, kesimpulan per departemen dan per karyawan, lalu keluar. Saat keluar, token dicabut di server: tokennya hilang dari database dan log keamanan mencatat `token.revoked`.
