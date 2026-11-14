# Workload Assessment Analysis · PT ABC

Aplikasi web Laravel 13 yang menghitung beban kerja karyawan dalam satuan FTE (*full time equivalent*), lalu memakai AI untuk menjawab tiga pertanyaan bisnis PT ABC:

1. **Bagaimana AI menilai setiap aktivitas?** Level otomasi (high/medium/low), alasan, dan rekomendasi.
2. **Berapa beban kerja yang bisa dikurangi?** Estimasi penghematan FTE.
3. **Apa yang sebaiknya diotomasi lebih dulu?** Prioritas per karyawan, per departemen, dan untuk perusahaan.

Dua prinsip dipegang di seluruh aplikasi:

- **AI menilai, program menghitung.** AI hanya memberi penilaian dan narasi. Semua angka (FTE, penghematan, total) dihitung oleh kode.
- **Security first dan zero trust.** Tidak ada permintaan, isi Excel, maupun jawaban AI yang dipercaya begitu saja. Detailnya ada di bagian [Keamanan](#keamanan).

---

## Panduan cepat

**Kebutuhan:** Docker Desktop (dengan Docker Compose). PHP, Composer, dan Node tidak perlu dipasang di komputer; semuanya berjalan di dalam container. API key AI **tidak** diperlukan untuk mencoba aplikasi.

Jalankan perintah berikut berurutan dari folder utama project:

```bash
docker compose build
docker compose run --rm app composer install
docker compose run --rm app php -r "file_exists('.env') || copy('.env.example', '.env');"
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate --seed
docker compose run --rm node install
docker compose run --rm node run build
docker compose up -d app worker
```

Tunggu beberapa detik sampai server siap, lalu buka http://localhost:8000 dan masuk dengan akun demo:

| Email | Password |
|---|---|
| `demo@ptabc.test` | `Demo#2026!` |

Akun demo hanya dibuat di lingkungan lokal (`APP_ENV=local`).

**Langkah mencoba dari nol sampai hasil AI:**

1. **Impor:** buka menu **Impor data**, lalu klik **Gunakan dataset contoh** (60 aktivitas, 20 karyawan, 4 departemen).
2. **Analisis AI:** buka menu **Analisis AI**, lalu klik **Jalankan analisis AI** (tombol yang sama juga ada di dashboard). Progres diperbarui otomatis sampai "Selesai".
3. Lihat hasil di **Aktivitas**, **Grup**, **Departemen**, dan **Karyawan**.
4. Unduh `results.json`, Excel, dan PDF dari menu **Ekspor laporan**.

**Hasil AI tanpa API key.** Jawaban AI dari run asli (model `deepseek/deepseek-v4.1-flash-1017`, 13 November 2026) disertakan sebagai snapshot cache di `web/database/data/ai-cache-snapshot.json` dan dimuat oleh seeder. Setelah dataset contoh diimpor, tombol analisis mengambil semua jawaban dari cache: 0 panggilan API, tanpa biaya, dan tanpa key. Ini sekaligus menunjukkan cache bekerja.

---

## Memakai API key sendiri (opsional)

1. Isi `OPENROUTER_API_KEY=...` di `web/.env`, lalu jalankan `docker compose restart app worker`. Server web dan worker membaca `.env` hanya saat mulai.
2. Untuk menganalisis ulang dari nol, kosongkan dulu cache-nya:
   ```bash
   docker compose exec app php artisan tinker --execute "App\Models\AiCacheEntry::query()->delete();"
   ```
3. Satu run penuh untuk dataset contoh terdiri dari 56 panggilan dan biayanya sekitar **US$0,02**.
4. Analisis juga bisa dijalankan dari terminal, tanpa worker: `docker compose exec app php artisan workload:analyze`.
5. **Demo retry:** isi `AI_SIMULATE_FAILURE_RATE=0.3` di `web/.env`, lalu restart worker. Sekitar 30% panggilan akan pura-pura gagal sementara, sehingga retry terlihat. Simulasi hanya berlaku untuk panggilan API, jadi kosongkan cache dulu.

---

## Fitur

| Kebutuhan | Di aplikasi |
|---|---|
| 1. Login | Login dengan batas percobaan, pesan error umum, dan sesi baru setiap login. Akun demo tercantum di atas. |
| 2. Import Excel | Halaman **Impor data**: unggah `.xlsx` atau gunakan dataset contoh. Impor bersifat semua-atau-tidak-sama-sekali, dengan pesan error per baris. Dua cara impor: **Gabungkan** (bentrok ID dengan data lama ditolak) atau **Ganti semua data** (dengan konfirmasi). Lihat [Impor beberapa file](#impor-beberapa-file). |
| 3. Analisis AI | Level, alasan, dan rekomendasi per aktivitas, di halaman **Aktivitas** dan detailnya. Menu **Analisis AI** menjelaskan tiga tahap kerjanya dan menampilkan status serta riwayat analisis. |
| 4. Kesimpulan AI | Ringkasan dan prioritas per karyawan, per departemen, dan untuk perusahaan, dengan estimasi pengurangan FTE yang dihitung sistem. |
| 5. Dashboard | Total FTE, potensi penghematan, grafik perbandingan departemen, sebaran level, grup prioritas, dan detail aktivitas. |
| 6. Grouping | Halaman **Grup**: aktivitas serupa lintas karyawan dan departemen, beserta total FTE, penghematan, dan tanda konsistensi level. |
| 7. Export | `results.json`, laporan Excel (4 sheet), dan laporan PDF. |
| Nilai plus: Flutter | Aplikasi Android di folder `mobile/` (lihat [`mobile/README.md`](mobile/README.md)), memakai API v1 hanya-baca dengan token Sanctum. Lihat [API](#api-untuk-aplikasi-flutter). |

Semua daftar (Aktivitas, Grup, Departemen, Karyawan, dan Log keamanan) bisa diurutkan dengan mengeklik judul kolom. Kecuali Departemen, daftar juga bisa dicari atau difilter dan dibagi per halaman (25 baris, diatur di `workload.lists.per_page`).

ERD database ada di [`docs/erd/erd.png`](docs/erd/erd.png). Sumber Mermaid-nya ada di `docs/erd/erd.mmd`.

---

## Pendekatan

### Alur

```
Excel ──► impor + validasi ──► hitung FTE ............................ program
      ──► Tahap A  grouping: kelompokkan aktivitas serupa (1 panggilan) ... AI
      ──► Tahap B  penilaian per grup: level, alasan, rekomendasi ........ AI
      ──► hitung penghematan FTE ...................................... program
      ──► Tahap C  kesimpulan per karyawan, departemen, perusahaan ...... AI (narasi) + program (angka)
      ──► dashboard, export PDF/Excel, results.json, API
```

Analisis berjalan di **worker** (queue database), jadi website tetap bisa dipakai selama analisis berlangsung. Hanya satu run yang boleh aktif dalam satu waktu.

**Kenapa analisis tidak berjalan otomatis saat impor?** Tahap A mengelompokkan aktivitas serupa dari **seluruh data sekaligus**. Kalau AI dijalankan per file, aktivitas serupa yang ada di file berbeda tidak akan pernah masuk satu grup, dan setiap file memicu run berbayar sendiri. Karena itu impor dan analisis dipisah: impor semua file lebih dulu, lalu jalankan analisis sekali dari menu **Analisis AI**.

### Impor beberapa file

| Cara | Yang terjadi |
|---|---|
| **Gabungkan** (bawaan) | `activity_id` baru ditambahkan, dan yang sudah ada diperbarui (kalau nama atau deskripsinya berubah, aktivitas itu dinilai ulang). Data lain tetap. Beda huruf besar/kecil atau spasi pada nama karyawan dan departemen dianggap sama, dan data yang tersimpan tidak diubah. Impor **ditolak seluruhnya** kalau sebuah `activity_id` sudah dipakai karyawan lain, atau `employee_id` sudah terdaftar dengan nama atau departemen lain. Pesannya menyebut baris dan pemilik lamanya, jadi tidak ada data yang tertimpa diam-diam. Ini sesuai aturan "activity_id unik sesuai dataset". |
| **Ganti semua data** (wajib dikonfirmasi) | Aktivitas, karyawan, departemen, hasil analisis, grup, dan kesimpulan dihapus, lalu diganti isi file, dalam **satu transaksi**. Kalau file gagal divalidasi, data lama utuh. Riwayat impor, riwayat analisis, log keamanan, dan **cache AI** tetap disimpan, jadi data yang sama tidak dianalisis dan dibayar ulang. |

- **Dataset contoh** tidak pernah dicampur dengan data lain. Kalau sudah ada data, dataset contoh menggantikannya setelah dikonfirmasi.
- **Selama analisis AI berjalan, impor ditolak.** Impor dan tombol analisis memakai kunci yang sama, jadi analisis juga tidak bisa dimulai di tengah impor.

### Rumus FTE

```
menit_per_tahun      = volume × duration_minutes × periode_per_tahun
                       (daily = 250 hari, weekly = 50 minggu, monthly = 12 bulan)
FTE                  = menit_per_tahun ÷ 120.000     (250 hari kerja × 480 menit)
estimated_fte_saving = FTE × persentase_penghematan[level]
```

Contoh ACT-0001: 7 invoice × 10 menit per hari × 250 hari = 17.500 menit per tahun. 17.500 ÷ 120.000 = **0,1458 FTE**. Levelnya high, jadi penghematannya 0,1458 × 70% = **0,1021 FTE**.

Angka disimpan tanpa pembulatan dan baru dibulatkan 4 desimal saat ditampilkan atau diekspor. Total dihitung dari angka yang belum dibulatkan. Penghematan dihitung saat dibaca dan tidak disimpan, jadi selalu mengikuti volume dan level terbaru. Asumsinya bisa diubah di `web/config/workload.php`.

### Kriteria high, medium, low dan asumsi pengurangan FTE

| Level | Ciri utama | Contoh solusi | Pengurangan FTE |
|---|---|---|---|
| **High** | Berulang, aturannya jelas, datanya terstruktur atau bisa didigitalkan, hampir tanpa keputusan manusia. | RPA, OCR, integrasi sistem, laporan otomatis, chatbot berbasis data. | **70%** |
| **Medium** | Sebagian langkah bisa otomatis, tetapi masih perlu pemeriksaan, penanganan pengecualian, atau persetujuan manusia. | AI menyiapkan draf atau rekomendasi, alur persetujuan digital. | **40%** |
| **Low** | Inti pekerjaannya pertimbangan, negosiasi, empati, hubungan, kreativitas, atau kehadiran fisik. | Alat bantu kecil, seperti penjadwalan atau notulen otomatis. | **10%** |

Persentase sengaja tidak 100% atau 0%. Otomasi level high tetap menyisakan pengawasan dan penanganan pengecualian. Pekerjaan level low pun masih bisa dibantu alat kecil.

### Model AI

- **Layanan:** OpenRouter, dengan model **`deepseek/deepseek-v4.1-flash-1017`** (versi dikunci). Model ini dipilih karena mendukung *structured output* (JSON Schema), `seed`, dan `temperature`, serta cepat dan murah: sekitar 3 detik per panggilan, sekitar US$0,02 per run penuh.
- **Setiap permintaan memakai:**
  - `response_format` bertipe `json_schema` dengan `strict: true`;
  - `temperature` 0 dan `seed` tetap;
  - mode "berpikir" dimatikan, supaya cepat dan hemat;
  - `provider.require_parameters: true`, jadi hanya penyedia yang mendukung semua pengaturan itu yang dipakai;
  - `provider.data_collection: "deny"`, jadi hanya penyedia yang tidak menyimpan atau memakai data kita untuk melatih model.
- **Prompt di file terpisah:** `web/resources/prompts/grouping.md`, `analysis.md`, dan `conclusion.md`, dengan "formulir" jawabannya di `web/resources/prompts/schemas/*.json`. **Versi prompt** adalah 12 karakter pertama sha256 dari isi prompt dan schema. Mengubah prompt otomatis membuat versi baru, dan jawaban lama di cache tidak dipakai lagi.

### Validasi, retry, dan cache

**Jawaban AI selalu divalidasi program sebelum dipakai:**
- setiap aktivitas masuk tepat satu grup dan dinilai tepat sekali, tanpa kode asing;
- level hanya high, medium, atau low;
- panjang alasan dan rekomendasi masuk akal;
- prioritas hanya boleh berisi kode yang diberikan;
- ringkasan kesimpulan tidak boleh berisi angka, karena angka milik program.

Jawaban yang tidak valid diminta ulang, paling banyak 2 kali, dengan menyebutkan kesalahannya. Ini benar-benar terjadi pada run asli: satu jawaban penilaian ditolak validator, lalu diperbaiki AI.

**Gangguan sementara** (koneksi, 408, 429, 5xx) dicoba lagi 3 kali dengan jeda 10, 30, lalu 60 detik, dan header `Retry-After` dipatuhi. **Gagal permanen** (key salah, kredit habis, model tidak ada) tidak dicoba lagi.

**Pemutus.** Kalau gagalnya berlaku untuk semua panggilan, atau 3 langkah gagal berturut-turut, sisa langkah dihentikan supaya pengguna tidak menunggu lama. Kegagalan satu grup (misalnya ditolak moderasi) tidak menghentikan grup lain.

**Cache.** Kuncinya adalah sha256 dari tahap, model, versi prompt, dan data. Hanya jawaban valid yang disimpan, dan isi cache divalidasi ulang sebelum dipakai. Akibatnya:

| Kejadian | Panggilan AI |
|---|---|
| Analisis ulang tanpa perubahan | 0 |
| Volume satu aktivitas berubah | penilaian 0; hanya kesimpulan yang angkanya berubah |
| Deskripsi satu aktivitas berubah | grouping, grup yang terkena, dan kesimpulan yang terkena |

### Konsistensi untuk aktivitas serupa

1. Grouping dilakukan dalam satu panggilan, jadi AI melihat semua aktivitas sekaligus.
2. Penilaian dilakukan per grup, jadi aktivitas serupa dinilai bersama dalam satu jawaban.
3. `temperature` 0, `seed` tetap, versi model dikunci, dan cache dipakai.
4. Grup yang anggotanya mendapat level berbeda diberi tanda "level seragam: tidak" di halaman Grup.

### Hasil evaluasi terhadap label acuan

Perintah `docker compose exec app php artisan workload:evaluate` membandingkan hasil AI dengan label acuan dataset contoh (`web/database/data/label-acuan.json`): level dan grup yang kami susun sendiri untuk mengukur akurasi. Hasil run asli:

| Ukuran | Hasil |
|---|---|
| Level yang cocok | 47 dari 60 (78,3%) |
| Grup kembar ditemukan utuh | 9 dari 13 |
| Jumlah grup AI / label acuan | 30 / 32 |

Selisih level hampir semuanya di batas medium/high. AI menilai pengarsipan dan email rutin sebagai high, sedangkan label acuan menilainya medium.

Empat grup kembar yang dipecah AI punya solusi otomasi yang berbeda, dan itu sesuai aturan grouping di prompt:
- email keluar terjadwal dipisah dari menjawab pertanyaan masuk;
- presentasi ke direksi dan pelanggan dipisah dari sosialisasi kebijakan;
- reimbursement dan diskon dipisah dari limit kredit;
- kunjungan toko dipisah dari audit pabrik supplier.

---

## results.json

- **Format sesuai spesifikasi:** `{"activities": [...]}`, dengan field `activity_id`, `automation_level`, `reason`, `recommendation`, `group_id`, `fte`, `estimated_fte_saving`, dan `status`.
- **Isi:** semua aktivitas, diurutkan menurut `activity_id`. `fte` dan `estimated_fte_saving` berupa angka yang dihitung program dan dibulatkan 4 desimal.
- **Aktivitas yang belum berhasil dianalisis** (`failed` atau `pending`): field hasil AI dan `estimated_fte_saving` bernilai `null`. `group_id` tetap terisi kalau grouping sudah berhasil.
- **Cara membuat:** melalui tombol di menu **Ekspor laporan**, atau perintah `docker compose exec app php artisan workload:export-results`. Salinannya disimpan di `web/storage/app/private/exports/results.json`. File ini selalu dibuat aplikasi, tidak pernah ditulis manual.

## Export Excel dan PDF

- **Excel** berisi sheet Aktivitas, Grup, Karyawan, dan Departemen, termasuk kesimpulan dan prioritas. Semua teks ditulis sebagai teks. Teks yang diawali `=`, `+`, `-`, atau `@` diberi *quote prefix*, jadi tidak pernah dijalankan sebagai rumus (aman dari *formula injection*).
- **PDF** berisi:
  - ringkasan dan kesimpulan perusahaan;
  - perbandingan departemen dalam bentuk grafik batang;
  - grup prioritas;
  - kesimpulan per departemen;
  - tabel karyawan;
  - lampiran aktivitas, paling banyak 300 baris supaya tetap ringan. Daftar lengkap ada di Excel.

  Pembuat PDF tidak bisa mengambil URL luar, menjalankan PHP atau JavaScript, maupun membaca file di luar folder template.

---

## API untuk aplikasi Flutter

Semua endpoint ada di bawah `/api/v1` dan selalu menjawab dalam JSON.

| Endpoint | Keterangan |
|---|---|
| `POST /login` | `email`, `password`, `device_name` (opsional). Memberi token **hanya-baca** (ability `read`) yang berlaku **8 jam**. |
| `POST /logout` | Mencabut token yang sedang dipakai. |
| `GET /me` | Nama dan email. |
| `GET /dashboard` | Total, sebaran level, perbandingan departemen, grup teratas, kesimpulan perusahaan, run terakhir. |
| `GET /activities` | Filter `department`, `level`, `status`, `group`, `q`; halaman `per_page` maksimal 50. |
| `GET /activities/{code}` | Detail, termasuk alasan, rekomendasi, model, dan versi prompt. |
| `GET /groups`, `GET /groups/{code}` | Daftar grup, dan detailnya beserta anggota. |
| `GET /departments`, `GET /departments/{id}` | Angka, kesimpulan, prioritas, dan karyawan. |
| `GET /employees`, `GET /employees/{code}` | Angka, kesimpulan, prioritas, dan aktivitas. |

- Tidak ada endpoint untuk impor, analisis, atau export; semua itu hanya lewat website.
- Login dibatasi 5 percobaan per email+IP.
- Error berbentuk JSON dengan pesan umum, tanpa nama kelas atau detail internal.

---

## Keamanan

Prinsip *zero trust* (NIST SP 800-207) diterapkan **di tingkat aplikasi**, ditambah satu hal khusus untuk aplikasi AI: isi Excel dan jawaban AI juga dianggap tidak tepercaya. Setiap klaim di bawah dibuktikan oleh tes otomatis.

| Prinsip | Penerapan |
|---|---|
| **Selalu verifikasi** | Semua halaman dan endpoint wajib login atau token, kecuali halaman login. Tes otomatis memeriksa setiap route, jadi route baru yang lupa dilindungi langsung ketahuan. Token API dicek izin dan masa berlakunya di setiap permintaan. |
| **Hak akses minimum** | Token Flutter hanya bisa membaca. Container berjalan sebagai user biasa, dan port hanya terbuka untuk `127.0.0.1`. Route SPA bawaan Sanctum yang tidak dipakai dimatikan. |
| **Anggap sudah dibobol** | Rahasia hanya ada di `.env`, yang tidak pernah di-commit. Token punya masa berlaku dan bisa dicabut. Log keamanan mencatat siapa melakukan apa. Data yang dikirim ke AI seminimal mungkin: nama karyawan tidak pernah dikirim. |
| **Jangan percaya data maupun AI** | Impor divalidasi ketat. Jawaban AI wajib mengikuti schema dan divalidasi ulang, termasuk jawaban yang diambil dari cache. Semua teks di-escape saat ditampilkan, dan rumus dinetralkan saat export. |

**Ancaman dan penangkalnya:**

| Ancaman | Penangkal |
|---|---|
| **Prompt injection dari isi Excel** | Data dikirim dalam blok `<data>` yang terpisah dari instruksi, dengan tanda `<` dan `>` di-escape, sehingga teks Excel tidak bisa menutup blok data. Schema strict dan level hanya boleh tiga nilai. |
| **XSS lewat jawaban AI** | Escaping Blade, `textContent` di JavaScript, dan Content-Security-Policy yang hanya mengizinkan script dari server sendiri dengan nonce. |
| **File berbahaya** | Hanya `.xlsx`, maksimal 2 MB dan 2.000 baris. Zip bomb dicek dari ukuran setelah dibuka. Sel berisi rumus ditolak, dan ID hanya boleh berisi karakter aman. File unggahan langsung dihapus setelah diproses. |
| **Brute force dan penyalahgunaan biaya AI** | Batas login per email+IP dan per IP. Tombol analisis maksimal 3 kali per menit, dengan kunci supaya hanya ada satu run aktif. Setiap fitur punya penghitung batas sendiri. |
| **API key bocor** | Key tidak pernah masuk log, pesan error, maupun database. ZIP dibuat dengan `git archive`, jadi `.env` tidak ikut. |
| **Kebocoran informasi lewat error** | `APP_DEBUG=false` sebagai bawaan, dan pesan error dibuat umum. |

**Yang sengaja tidak dilakukan:**
- **HTTPS lokal**, karena sertifikat buatan sendiri merepotkan pemakaian lokal dan emulator. Untuk produksi, wajib pasang HTTPS di depan aplikasi.
- **Certificate pinning di Flutter**, karena berlebihan untuk aplikasi demo tanpa server publik.
- **Autentikasi dua faktor dan pembagian peran**, karena hanya ada satu pengguna demo.

Audit dependensi sebelum pengumpulan: `composer audit` tidak menemukan advisori, dan `npm audit` menemukan 0 kerentanan.

---

## Pengujian

```bash
docker compose exec app php artisan test
```

Ada 231 tes otomatis, mencakup:
- rumus FTE dengan angka acuan;
- impor, file berbahaya, dan bentrok data antar-file;
- klien AI, validator, retry, cache, dan pemutus;
- alur analisis lengkap dengan AI palsu yang menjawab sesuai isi permintaan;
- semua halaman (termasuk cari, filter, urutan, dan halaman), ekspor, dan API;
- tes keamanan.

Tes **tidak pernah** memanggil API AI sungguhan, karena semua panggilan dipalsukan (`Http::fake`), jadi aman dari biaya.

Aplikasi Flutter punya 18 tes sendiri (klien API, penyimpanan token, alur layar dengan server palsu, serta istilah dan format angka yang sama dengan website). Semuanya lulus di Flutter 3.50, dan `flutter analyze` tidak menemukan masalah. APK-nya juga sudah dicoba di emulator Android 16 (lihat `mobile/README.md`):

```bash
cd mobile && flutter test && flutter analyze
```

---

## Batasan yang diketahui

- **Grouping memakai satu panggilan AI untuk semua aktivitas.** Sudah teruji untuk 60 aktivitas. Untuk ratusan aktivitas atau lebih, jawaban AI bisa melebihi batas panjang. Kalau itu terjadi, run berhenti dengan pesan yang jelas.
- **Server web dan worker membaca kode dan `.env` hanya saat mulai.** Setelah mengubah kode PHP, view, atau `.env`, jalankan `docker compose restart app worker`, lalu tunggu beberapa detik sampai server siap. Ini sengaja: folder kode di-mount dari komputer, dan di Windows setiap akses file lewat mount itu lambat (sekitar 4 ms per cek). Karena itu server memakai OPcache tanpa cek ulang file, cache konfigurasi, dan view hasil kompilasi di folder Linux, dengan beberapa proses sekaligus. Hasilnya, halaman terbuka dalam 0,1–0,3 detik, bukan 2–5 detik. Rinciannya ada di `docker/php/serve.sh`. Tes dan perintah artisan tidak terpengaruh.
- **Mengubah pengaturan model** (misalnya mode berpikir atau `seed`) tidak membuat cache basi. Kosongkan cache untuk menganalisis ulang.
- **Mengubah huruf besar/kecil atau spasi** pada nama atau deskripsi tetap memicu panggilan AI baru, walaupun penilaian lamanya dipertahankan.
- **Hanya file `.xlsx`** yang didukung, dengan satu pengguna demo tanpa pembagian peran.
- **ID membedakan huruf besar/kecil.** `act-0001` dan `ACT-0001` dianggap dua aktivitas berbeda. ID sengaja tidak diubah, supaya `results.json` memakai ID persis seperti di file.
- **Setelah "Ganti semua data", ID departemen berubah.** Tautan lama seperti `/departments/3` atau layar aplikasi HP yang masih terbuka perlu dimuat ulang dari daftar. Aktivitas, karyawan, dan grup memakai kode, jadi tautannya tetap.

---

## Struktur folder

```
compose.yaml, docker/       Docker (PHP 8.4, user non-root, worker queue, server cepat di serve.sh)
web/                        Aplikasi Laravel 13
  app/Services/Ai/          Klien OpenRouter, gateway (cache + retry), validator jawaban
  app/Services/Analysis/    Runner tiga tahap, fakta kesimpulan, starter run
  app/Services/Import/      Pembaca .xlsx, validator, importer
  app/Services/Reporting/   Rekap angka, results.json, Excel, PDF
  resources/prompts/        Prompt AI dan JSON Schema-nya
  database/data/            Dataset Excel (workload_assessment_dataset.xlsx), label acuan, snapshot jawaban AI
  tests/                    231 tes otomatis
mobile/                     Aplikasi Flutter (Android) yang membaca API Laravel; cara menjalankan di mobile/README.md
docs/erd/                   ERD (PNG dan Mermaid)
```
