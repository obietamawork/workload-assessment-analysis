import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../ui/format.dart';
import '../ui/widgets.dart';

class ActivitiesScreen extends StatefulWidget {
  const ActivitiesScreen({super.key, required this.api});

  final ApiClient api;

  @override
  State<ActivitiesScreen> createState() => _ActivitiesScreenState();
}

class _ActivitiesScreenState extends State<ActivitiesScreen> {
  final _search = TextEditingController();
  final List<ActivitySummary> _items = [];
  String? _level;
  int _page = 0;
  int _lastPage = 1;
  int _total = 0;
  bool _loading = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load(reset: true);
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load({bool reset = false}) async {
    if (_loading) return;
    setState(() {
      _loading = true;
      _error = null;
      if (reset) {
        _items.clear();
        _page = 0;
      }
    });

    try {
      final page = await widget.api.activities(level: _level, search: _search.text, page: _page + 1);
      setState(() {
        _items.addAll(page.items);
        _page = page.currentPage;
        _lastPage = page.lastPage;
        _total = page.total;
      });
    } on UnauthorizedException {
      // Ditangani di akar aplikasi: pengguna dikembalikan ke layar login.
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(12, 12, 12, 4),
          child: TextField(
            controller: _search,
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(
              hintText: 'Cari kode, nama, atau deskripsi',
              prefixIcon: const Icon(Icons.search),
              border: const OutlineInputBorder(),
              isDense: true,
              suffixIcon: IconButton(icon: const Icon(Icons.clear), onPressed: () {
                _search.clear();
                _load(reset: true);
              }),
            ),
            onSubmitted: (_) => _load(reset: true),
          ),
        ),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 12),
          child: Row(
            children: [
              for (final (value, label) in const [(null, 'Semua'), ('high', 'High'), ('medium', 'Medium'), ('low', 'Low')])
                Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(label),
                    selected: _level == value,
                    onSelected: (_) {
                      setState(() => _level = value);
                      _load(reset: true);
                    },
                  ),
                ),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12),
          child: Align(alignment: Alignment.centerLeft, child: Text('$_total aktivitas', style: Theme.of(context).textTheme.bodySmall)),
        ),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.all(12),
            child: Column(children: [
              Text(_error!),
              OutlinedButton(onPressed: () => _load(reset: _items.isEmpty), child: const Text('Coba lagi')),
            ]),
          ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => _load(reset: true),
            child: ListView.separated(
              itemCount: _items.length + 1,
              separatorBuilder: (_, __) => const Divider(height: 1),
              itemBuilder: (context, index) {
                if (index == _items.length) {
                  if (_loading) return const Padding(padding: EdgeInsets.all(16), child: Center(child: CircularProgressIndicator()));
                  if (_page < _lastPage) {
                    return Padding(
                      padding: const EdgeInsets.all(12),
                      child: OutlinedButton(onPressed: _load, child: const Text('Muat lebih banyak')),
                    );
                  }
                  return const SizedBox(height: 24);
                }

                final item = _items[index];
                return ListTile(
                  title: Text('${item.code} · ${item.name}'),
                  subtitle: Text('${item.employeeName} · ${item.departmentName}\nFTE ${fte(item.fte)}'
                      '${item.saving == null ? '' : ' · hemat ${fte(item.saving!)}'}'),
                  isThreeLine: true,
                  trailing: LevelChip(level: item.level, status: item.status),
                  onTap: () => Navigator.of(context).push(MaterialPageRoute(
                    builder: (_) => ActivityDetailScreen(api: widget.api, code: item.code),
                  )),
                );
              },
            ),
          ),
        ),
      ],
    );
  }
}

class ActivityDetailScreen extends StatelessWidget {
  const ActivityDetailScreen({super.key, required this.api, required this.code});

  final ApiClient api;
  final String code;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(code)),
      body: AsyncBody<ActivityDetail>(
        load: () => api.activity(code),
        builder: (context, a, _) {
          final theme = Theme.of(context);

          Widget row(String label, String value) => Padding(
                padding: const EdgeInsets.symmetric(vertical: 4),
                child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  SizedBox(width: 140, child: Text(label, style: theme.textTheme.bodySmall)),
                  Expanded(child: Text(value)),
                ]),
              );

          return ListView(
            padding: const EdgeInsets.all(12),
            children: [
              Text(a.name, style: theme.textTheme.titleLarge),
              const SizedBox(height: 4),
              Text(a.description),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text('Data dan beban kerja', style: theme.textTheme.titleMedium),
                    row('Karyawan', '${a.employeeName} · ${a.departmentName}'),
                    row('Frekuensi', frequencyLabel(a.frequency)),
                    row('Volume × durasi', '${a.volume} × ${a.durationMinutes} menit'),
                    row('Menit per tahun', thousands(a.annualMinutes)),
                    row('FTE', fte(a.fte)),
                  ]),
                ),
              ),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Row(children: [
                      Expanded(child: Text('Penilaian AI', style: theme.textTheme.titleMedium)),
                      LevelChip(level: a.level, status: a.status),
                    ]),
                    if (a.level != null) ...[
                      row('Alasan', a.reason ?? '—'),
                      row('Rekomendasi', a.recommendation ?? '—'),
                      row('Penghematan FTE', '${a.saving == null ? '—' : fte(a.saving!)} (dihitung sistem)'),
                    ] else if (a.error != null)
                      row('Pesan', a.error!),
                    const Divider(),
                    row('Grup', a.groupName ?? '—'),
                    row('Model', a.model ?? '—'),
                    row('Versi prompt', a.promptVersion ?? '—'),
                    row('Asal jawaban', switch (a.source) { 'api' => 'Panggilan API', 'cache' => 'Cache (tanpa biaya)', _ => '—' }),
                  ]),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}
