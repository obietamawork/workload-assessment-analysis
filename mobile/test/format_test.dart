import 'package:flutter_test/flutter_test.dart';
import 'package:workload_mobile/ui/format.dart';

void main() {
  test('pemisah ribuan sama dengan website: spasi sempit U+202F, tanpa pemisah di bawah 1000', () {
    const cases = {
      0: '0',
      12: '12',
      999: '999',
      1000: '1 000',
      17500: '17 500',
      100000: '100 000',
      1234567: '1 234 567',
      -1000: '-1 000',
    };

    for (final MapEntry(key: value, value: expected) in cases.entries) {
      expect(thousands(value), expected, reason: 'thousands($value)');
    }
  });

  test('label frekuensi sama dengan website; nilai lain ditampilkan apa adanya', () {
    expect(frequencyLabel('daily'), 'Harian');
    expect(frequencyLabel('weekly'), 'Mingguan');
    expect(frequencyLabel('monthly'), 'Bulanan');
    expect(frequencyLabel('quarterly'), 'quarterly');
  });
}
