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
- **Build demo** untuk penguji: alamat server diisi di layar login, dan HTTP diizinkan supaya bisa memakai server lokal.

## Menjalankan

Prasyarat: Flutter SDK dan Android Studio (untuk emulator). Website harus sudah berjalan (`docker compose up -d app worker`).

```bash
cd mobile
flutter pub get
flutter test                                    # tes unit dan widget
flutter run --dart-define=DEMO_BUILD=true       # emulator; alamat server: http://10.0.2.2:8000
```

- **Di HP Android:** HP dan komputer harus satu Wi-Fi. Ubah `APP_BIND=0.0.0.0` di file `.env` di folder utama project (bukan `web/.env`), lalu jalankan ulang `docker compose up -d app`. Di layar login, isi `http://IP-komputer:8000`.
- **APK demo:** `flutter build apk --release --dart-define=DEMO_BUILD=true`. Hasilnya ada di `build/app/outputs/flutter-apk/app-release.apk`.
- **Build produksi (wajib HTTPS):** `flutter build apk --release --dart-define=API_BASE_URL=https://server-anda.example`
