import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import 'format.dart';

/// Warna yang sama dengan grafik website (palet tervalidasi aman untuk buta warna).
const fteColor = Color(0xFF2A78D6);
const savingColor = Color(0xFFEB6834);

/// Memuat data dengan tanda loading, pesan error, dan tombol coba lagi.
class AsyncBody<T> extends StatefulWidget {
  const AsyncBody({super.key, required this.load, required this.builder});

  final Future<T> Function() load;
  final Widget Function(BuildContext context, T data, Future<void> Function() reload) builder;

  @override
  State<AsyncBody<T>> createState() => _AsyncBodyState<T>();
}

class _AsyncBodyState<T> extends State<AsyncBody<T>> {
  late Future<T> _future = widget.load();

  Future<void> _reload() async {
    final next = widget.load();
    setState(() => _future = next);
    await next.then((_) {}, onError: (_) {});
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<T>(
      future: _future,
      builder: (context, snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const Center(child: CircularProgressIndicator());
        }
        if (snapshot.hasError) {
          final error = snapshot.error;
          final message = error is ApiException ? error.message : 'Terjadi kesalahan. Coba lagi.';
          return Center(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(message, textAlign: TextAlign.center),
                  const SizedBox(height: 12),
                  OutlinedButton(onPressed: _reload, child: const Text('Coba lagi')),
                ],
              ),
            ),
          );
        }
        return widget.builder(context, snapshot.data as T, _reload);
      },
    );
  }
}

class StatTile extends StatelessWidget {
  const StatTile({super.key, required this.label, required this.value, this.caption});

  final String label;
  final String value;
  final String? caption;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(label, style: theme.textTheme.bodySmall),
            const SizedBox(height: 4),
            Text(value, style: theme.textTheme.titleLarge),
            if (caption != null) Text(caption!, style: theme.textTheme.bodySmall),
          ],
        ),
      ),
    );
  }
}

/// Level ditampilkan sebagai teks (bukan warna saja), dan hanya kalau analisisnya berhasil.
class LevelChip extends StatelessWidget {
  const LevelChip({super.key, required this.level, required this.status});

  final String? level;
  final String status;

  @override
  Widget build(BuildContext context) {
    if (level == null) {
      return Text(statusLabel(status), style: Theme.of(context).textTheme.bodySmall);
    }
    final strong = level == 'high';
    return Chip(
      label: Text(levelLabel(level)),
      visualDensity: VisualDensity.compact,
      backgroundColor: strong ? const Color(0xFF0F172A) : null,
      labelStyle: strong ? const TextStyle(color: Colors.white) : null,
    );
  }
}

/// Batang perbandingan sederhana (FTE dan potensi hemat), dengan angka tertulis di sampingnya.
class BarRow extends StatelessWidget {
  const BarRow({super.key, required this.label, required this.fte, required this.saving, required this.max});

  final String label;
  final double fte;
  final double saving;
  final double max;

  @override
  Widget build(BuildContext context) {
    double share(double value) => max <= 0 ? 0 : (value / max).clamp(0.0, 1.0);

    Widget bar(double value, Color color) => Row(
          children: [
            Expanded(
              child: ClipRRect(
                borderRadius: BorderRadius.circular(4),
                child: LinearProgressIndicator(value: share(value), color: color, backgroundColor: const Color(0xFFF1F5F9), minHeight: 10),
              ),
            ),
            SizedBox(width: 64, child: Text(fte4(value), textAlign: TextAlign.end)),
          ],
        );

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [Text(label), const SizedBox(height: 4), bar(fte, fteColor), const SizedBox(height: 2), bar(saving, savingColor)],
      ),
    );
  }
}

String fte4(double value) => fte(value);

/// Kesimpulan AI: narasi dan prioritas dari AI, angka dari program.
class ConclusionCard extends StatelessWidget {
  const ConclusionCard({super.key, required this.title, required this.conclusion, required this.numbers});

  final String title;
  final Conclusion conclusion;
  final Numbers numbers;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final status = conclusion.statusLabel;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(child: Text(title, style: theme.textTheme.titleMedium)),
                if (status != null) Chip(label: Text(status), visualDensity: VisualDensity.compact),
              ],
            ),
            const SizedBox(height: 8),
            Text(conclusion.summary ?? 'Belum ada kesimpulan. Kesimpulan ditulis setelah semua aktivitas di lingkup ini selesai dinilai AI.'),
            const SizedBox(height: 8),
            Text(
              'Estimasi pengurangan beban kerja (dihitung program): ${fte(numbers.saving)} FTE dari ${fte(numbers.fte)} FTE.',
              style: theme.textTheme.bodySmall,
            ),
            if (conclusion.priorities.isNotEmpty) ...[
              const SizedBox(height: 12),
              Text('Prioritas otomasi', style: theme.textTheme.titleSmall),
              const SizedBox(height: 4),
              for (final (index, priority) in conclusion.priorities.indexed)
                Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Text('${index + 1}. ${priority.label} — ${priority.reason}'),
                ),
            ],
          ],
        ),
      ),
    );
  }
}
