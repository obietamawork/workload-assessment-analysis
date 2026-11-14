/// Angka FTE selalu 4 desimal dengan titik, sama seperti website.
String fte(double value) => value.toStringAsFixed(4);

String percent(double value) => '${value.toStringAsFixed(1)}%';

/// Bilangan bulat dengan pemisah ribuan spasi sempit (U+202F), sama seperti website: 17 500.
String thousands(int value) {
  final digits = value.abs().toString();
  final buffer = StringBuffer(value < 0 ? '-' : '');
  for (var i = 0; i < digits.length; i++) {
    if (i > 0 && (digits.length - i) % 3 == 0) {
      buffer.write(' ');
    }
    buffer.write(digits[i]);
  }
  return buffer.toString();
}

/// Frekuensi dari file Excel (daily/weekly/monthly) dengan label yang sama seperti website.
String frequencyLabel(String frequency) => switch (frequency) {
      'daily' => 'Harian',
      'weekly' => 'Mingguan',
      'monthly' => 'Bulanan',
      _ => frequency,
    };

String levelLabel(String? level) => switch (level) {
      'high' => 'High',
      'medium' => 'Medium',
      'low' => 'Low',
      _ => '—',
    };

String statusLabel(String status) => switch (status) {
      'success' => 'Berhasil',
      'failed' => 'Gagal',
      'processing' => 'Diproses',
      _ => 'Belum dianalisis',
    };

String conclusionStatusLabel(String status) => switch (status) {
      'fresh' => 'Terbaru',
      'stale' => 'Perlu diperbarui',
      _ => 'Menunggu analisis',
    };
