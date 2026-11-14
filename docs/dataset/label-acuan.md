# Kunci Jawaban Dataset

File ini untuk pengujian internal kita. Isinya **tidak** masuk ke Excel, tidak diimpor ke aplikasi, dan tidak dikirim ke AI pembuat Excel.

Isinya adalah harapan kita terhadap dataset: grup dan level otomasi yang "seharusnya" muncul, serta FTE hasil rumus. Kunci ini dipakai di dua tempat:

- **Fase 3:** menguji apakah rumus FTE di aplikasi menghasilkan angka yang sama dengan kolom FTE di bawah.
- **Fase 5:** membandingkan hasil grouping dan penilaian AI dengan harapan kita.

## Asumsi FTE saat merancang

- 1 hari kerja = 480 menit (8 jam)
- 1 tahun = 250 hari kerja = 50 minggu kerja = 12 bulan
- Menit kerja setahun = 250 × 480 = 120000

| frequency | Rumus FTE |
|---|---|
| daily | volume × durasi × 250 ÷ 120000 (sama dengan volume × durasi ÷ 480) |
| weekly | volume × durasi × 50 ÷ 120000 |
| monthly | volume × durasi × 12 ÷ 120000 |

Kalau asumsi di README nanti berubah, angka FTE di bawah ikut berubah.

## Pola tugas

Setiap karyawan punya 3 tugas:

- **A**: tugas kembar, tugas administrasi yang juga ada di departemen lain
- **B**: tugas khas departemen
- **C**: tugas sentuhan manusia

## Rincian per aktivitas

| activity_id | Karyawan | Departemen | Jenis | Grup yang diharapkan | Level yang diharapkan | FTE |
|---|---|---|---|---|---|---|
| ACT-0001 | Fajar | Finance | A | manual_data_entry | high | 0.1458 |
| ACT-0002 | Fajar | Finance | B | payment_processing | medium | 0.6250 |
| ACT-0003 | Fajar | Finance | C | stakeholder_negotiation | low | 0.0750 |
| ACT-0004 | Fitri | Finance | A | report_compilation | high | 0.1500 |
| ACT-0005 | Fitri | Finance | B | approval_review | medium | 0.5000 |
| ACT-0006 | Fitri | Finance | C | coordination_meeting | low | 0.1000 |
| ACT-0007 | Fadli | Finance | A | data_reconciliation | high | 0.6250 |
| ACT-0008 | Fadli | Finance | B | tax_reporting | medium | 0.3600 |
| ACT-0009 | Fadli | Finance | C | presentation | low | 0.0600 |
| ACT-0010 | Farah | Finance | A | document_archiving | medium | 0.4167 |
| ACT-0011 | Farah | Finance | B | cash_flow_forecasting | medium | 0.2000 |
| ACT-0012 | Farah | Finance | C | audit_support | low | 0.1200 |
| ACT-0013 | Ferdi | Finance | A | routine_correspondence | medium | 0.3125 |
| ACT-0014 | Ferdi | Finance | B | approval_review | medium | 0.3750 |
| ACT-0015 | Ferdi | Finance | C | stakeholder_negotiation | low | 0.1250 |
| ACT-0016 | Surya | Sales | A | manual_data_entry | high | 0.5625 |
| ACT-0017 | Surya | Sales | B | returns_processing | medium | 0.3125 |
| ACT-0018 | Surya | Sales | C | complaint_handling | low | 0.1667 |
| ACT-0019 | Siti | Sales | A | report_compilation | high | 0.3125 |
| ACT-0020 | Siti | Sales | B | price_quotation | medium | 0.2000 |
| ACT-0021 | Siti | Sales | C | training_coaching | low | 0.3000 |
| ACT-0022 | Sandi | Sales | A | data_reconciliation | high | 0.4688 |
| ACT-0023 | Sandi | Sales | B | scheduling | high | 0.1500 |
| ACT-0024 | Sandi | Sales | C | stakeholder_negotiation | low | 0.1500 |
| ACT-0025 | Sinta | Sales | A | document_archiving | medium | 0.2083 |
| ACT-0026 | Sinta | Sales | B | promo_planning | medium | 0.0960 |
| ACT-0027 | Sinta | Sales | C | field_visit | low | 0.5000 |
| ACT-0028 | Sari | Sales | A | routine_correspondence | medium | 0.5833 |
| ACT-0029 | Sari | Sales | B | approval_review | medium | 0.3750 |
| ACT-0030 | Sari | Sales | C | presentation | low | 0.1250 |
| ACT-0031 | Pandu | Purchasing | A | manual_data_entry | high | 0.3125 |
| ACT-0032 | Pandu | Purchasing | B | supplier_comparison | medium | 0.3750 |
| ACT-0033 | Pandu | Purchasing | C | stakeholder_negotiation | low | 0.1500 |
| ACT-0034 | Putri | Purchasing | A | report_compilation | high | 0.1440 |
| ACT-0035 | Putri | Purchasing | B | stock_monitoring | high | 0.5000 |
| ACT-0036 | Putri | Purchasing | C | field_visit | low | 0.1440 |
| ACT-0037 | Prasetyo | Purchasing | A | data_reconciliation | high | 0.6667 |
| ACT-0038 | Prasetyo | Purchasing | B | purchase_planning | medium | 0.2500 |
| ACT-0039 | Prasetyo | Purchasing | C | coordination_meeting | low | 0.1000 |
| ACT-0040 | Puspita | Purchasing | A | document_archiving | medium | 0.3125 |
| ACT-0041 | Puspita | Purchasing | B | sample_inspection | low | 0.2000 |
| ACT-0042 | Puspita | Purchasing | C | supplier_sourcing | low | 0.2000 |
| ACT-0043 | Prita | Purchasing | A | routine_correspondence | medium | 0.4167 |
| ACT-0044 | Prita | Purchasing | B | import_documentation | medium | 0.2500 |
| ACT-0045 | Prita | Purchasing | C | coordination_meeting | low | 0.1000 |
| ACT-0046 | Hadi | HR | A | manual_data_entry | high | 0.2500 |
| ACT-0047 | Hadi | HR | B | contract_preparation | medium | 0.1500 |
| ACT-0048 | Hadi | HR | C | candidate_interview | low | 0.3750 |
| ACT-0049 | Hana | HR | A | report_compilation | high | 0.2400 |
| ACT-0050 | Hana | HR | B | payroll_calculation | high | 0.4800 |
| ACT-0051 | Hana | HR | C | training_coaching | low | 0.2250 |
| ACT-0052 | Hendra | HR | A | data_reconciliation | high | 0.2500 |
| ACT-0053 | Hendra | HR | B | scheduling | high | 0.3000 |
| ACT-0054 | Hendra | HR | C | complaint_handling | low | 0.1875 |
| ACT-0055 | Hesti | HR | A | document_archiving | medium | 0.1875 |
| ACT-0056 | Hesti | HR | B | cv_screening | medium | 0.3333 |
| ACT-0057 | Hesti | HR | C | employee_onboarding | low | 0.1875 |
| ACT-0058 | Hasan | HR | A | routine_correspondence | medium | 0.3333 |
| ACT-0059 | Hasan | HR | B | benefits_claims | medium | 0.3125 |
| ACT-0060 | Hasan | HR | C | presentation | low | 0.1500 |

Sebaran level yang diharapkan: 16 high, 23 medium, 21 low.

## Total FTE per karyawan

| Karyawan | Departemen | Total FTE |
|---|---|---|
| EMP-001 Fajar | Finance | 0.8458 |
| EMP-002 Fitri | Finance | 0.7500 |
| EMP-003 Fadli | Finance | 1.0450 |
| EMP-004 Farah | Finance | 0.7367 |
| EMP-005 Ferdi | Finance | 0.8125 |
| EMP-006 Surya | Sales | 1.0417 |
| EMP-007 Siti | Sales | 0.8125 |
| EMP-008 Sandi | Sales | 0.7688 |
| EMP-009 Sinta | Sales | 0.8043 |
| EMP-010 Sari | Sales | 1.0833 |
| EMP-011 Pandu | Purchasing | 0.8375 |
| EMP-012 Putri | Purchasing | 0.7880 |
| EMP-013 Prasetyo | Purchasing | 1.0167 |
| EMP-014 Puspita | Purchasing | 0.7125 |
| EMP-015 Prita | Purchasing | 0.7667 |
| EMP-016 Hadi | HR | 0.7750 |
| EMP-017 Hana | HR | 0.9450 |
| EMP-018 Hendra | HR | 0.7375 |
| EMP-019 Hesti | HR | 0.7083 |
| EMP-020 Hasan | HR | 0.7958 |

Empat karyawan sengaja dibuat sedikit overload (di atas 1.0): Fadli, Surya, Sari, dan Prasetyo.

## Total FTE per departemen

| Departemen | Total FTE |
|---|---|
| Finance | 4.1900 |
| Sales | 4.5106 |
| Purchasing | 4.1213 |
| HR | 3.9617 |
| **Semua** | **16.7836** |

## Ringkasan grup

13 grup berisi lebih dari satu aktivitas:

| Grup | Level | Anggota | Total FTE |
|---|---|---|---|
| manual_data_entry | high | ACT-0001 Fajar, ACT-0016 Surya, ACT-0031 Pandu, ACT-0046 Hadi | 1.2708 |
| report_compilation | high | ACT-0004 Fitri, ACT-0019 Siti, ACT-0034 Putri, ACT-0049 Hana | 0.8465 |
| data_reconciliation | high | ACT-0007 Fadli, ACT-0022 Sandi, ACT-0037 Prasetyo, ACT-0052 Hendra | 2.0104 |
| document_archiving | medium | ACT-0010 Farah, ACT-0025 Sinta, ACT-0040 Puspita, ACT-0055 Hesti | 1.1250 |
| routine_correspondence | medium | ACT-0013 Ferdi, ACT-0028 Sari, ACT-0043 Prita, ACT-0058 Hasan | 1.6458 |
| stakeholder_negotiation | low | ACT-0003 Fajar, ACT-0015 Ferdi, ACT-0024 Sandi, ACT-0033 Pandu | 0.5000 |
| approval_review | medium | ACT-0005 Fitri, ACT-0014 Ferdi, ACT-0029 Sari | 1.2500 |
| presentation | low | ACT-0009 Fadli, ACT-0030 Sari, ACT-0060 Hasan | 0.3350 |
| coordination_meeting | low | ACT-0006 Fitri, ACT-0039 Prasetyo, ACT-0045 Prita | 0.3000 |
| scheduling | high | ACT-0023 Sandi, ACT-0053 Hendra | 0.4500 |
| complaint_handling | low | ACT-0018 Surya, ACT-0054 Hendra | 0.3542 |
| training_coaching | low | ACT-0021 Siti, ACT-0051 Hana | 0.5250 |
| field_visit | low | ACT-0027 Sinta, ACT-0036 Putri | 0.6440 |

Lima grup pertama adalah **grup kembar**. Masing-masing berisi satu tugas dari setiap departemen, dan inilah ujian utama grouping: kedua puluh tugas itu harus masuk ke lima grup yang benar.

19 aktivitas lainnya unik dan membentuk grupnya sendiri: ACT-0002, ACT-0008, ACT-0011, ACT-0012, ACT-0017, ACT-0020, ACT-0026, ACT-0032, ACT-0035, ACT-0038, ACT-0041, ACT-0042, ACT-0044, ACT-0047, ACT-0048, ACT-0050, ACT-0056, ACT-0057, ACT-0059.

## Variasi yang masih wajar

AI bisa saja mengelompokkan sedikit berbeda dari kunci ini. Variasi berikut masih masuk akal dan tidak dianggap salah:

- `presentation` dan `coordination_meeting` digabung, karena keduanya berupa pertemuan.
- `employee_onboarding` masuk ke `training_coaching`.
- `supplier_sourcing` masuk ke `field_visit` atau `stakeholder_negotiation`.
- `cash_flow_forecasting`, `purchase_planning`, dan `promo_planning` digabung menjadi grup perencanaan.
- Level `scheduling` keluar sebagai medium, atau level `routine_correspondence` keluar sebagai high.

Yang **tidak** boleh meleset: kelima grup kembar.
