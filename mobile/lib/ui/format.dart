/// Angka FTE selalu 4 desimal dengan titik, sama seperti website.
String fte(double value) => value.toStringAsFixed(4);

String percent(double value) => '${value.toStringAsFixed(1)}%';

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
