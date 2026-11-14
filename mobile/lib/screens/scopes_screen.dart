import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../ui/format.dart';
import '../ui/widgets.dart';
import 'activities_screen.dart';

/// Kesimpulan AI per departemen dan per karyawan.
class ScopesScreen extends StatefulWidget {
  const ScopesScreen({super.key, required this.api});

  final ApiClient api;

  @override
  State<ScopesScreen> createState() => _ScopesScreenState();
}

class _ScopesScreenState extends State<ScopesScreen> {
  bool _departments = true;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(12),
          child: SegmentedButton<bool>(
            segments: const [
              ButtonSegment(value: true, label: Text('Departemen')),
              ButtonSegment(value: false, label: Text('Karyawan')),
            ],
            selected: {_departments},
            onSelectionChanged: (value) => setState(() => _departments = value.first),
          ),
        ),
        Expanded(
          child: AsyncBody<List<ScopeSummary>>(
            key: ValueKey(_departments),
            load: _departments ? widget.api.departments : widget.api.employees,
            builder: (context, items, reload) => RefreshIndicator(
              onRefresh: reload,
              child: ListView.separated(
                itemCount: items.length,
                separatorBuilder: (_, __) => const Divider(height: 1),
                itemBuilder: (context, index) {
                  final item = items[index];
                  return ListTile(
                    title: Text(item.name),
                    subtitle: Text('${item.subtitle}\nFTE ${fte(item.numbers.fte)} · hemat ${fte(item.numbers.saving)}'),
                    isThreeLine: true,
                    trailing: Text(conclusionStatusLabel(item.conclusionStatus), style: Theme.of(context).textTheme.bodySmall),
                    onTap: () => Navigator.of(context).push(MaterialPageRoute(
                      builder: (_) => ScopeDetailScreen(api: widget.api, department: _departments, scopeKey: item.key, title: item.name),
                    )),
                  );
                },
              ),
            ),
          ),
        ),
      ],
    );
  }
}

class ScopeDetailScreen extends StatelessWidget {
  const ScopeDetailScreen({
    super.key,
    required this.api,
    required this.department,
    required this.scopeKey,
    required this.title,
  });

  final ApiClient api;
  final bool department;
  final String scopeKey;
  final String title;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: AsyncBody<ScopeDetail>(
        load: () => department ? api.department(int.parse(scopeKey)) : api.employee(scopeKey),
        builder: (context, scope, _) {
          return ListView(
            padding: const EdgeInsets.all(12),
            children: [
              Text(scope.subtitle, style: Theme.of(context).textTheme.bodyMedium),
              const SizedBox(height: 8),
              GridView.count(
                crossAxisCount: 2,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                childAspectRatio: 1.9,
                children: [
                  StatTile(label: 'Total FTE', value: fte(scope.numbers.fte)),
                  StatTile(label: 'Potensi hemat', value: fte(scope.numbers.saving), caption: percent(scope.numbers.savingPercent)),
                ],
              ),
              ConclusionCard(title: 'Kesimpulan AI', conclusion: scope.conclusion, numbers: scope.numbers),
              for (final person in scope.people)
                ListTile(
                  title: Text(person.name),
                  subtitle: Text('FTE ${fte(person.numbers.fte)} · hemat ${fte(person.numbers.saving)}'),
                  onTap: () => Navigator.of(context).push(MaterialPageRoute(
                    builder: (_) => ScopeDetailScreen(api: api, department: false, scopeKey: person.key, title: person.name),
                  )),
                ),
              for (final activity in scope.activities)
                ListTile(
                  title: Text('${activity.code} · ${activity.name}'),
                  subtitle: Text('FTE ${fte(activity.fte)}${activity.saving == null ? '' : ' · hemat ${fte(activity.saving!)}'}'),
                  trailing: LevelChip(level: activity.level, status: activity.status),
                  onTap: () => Navigator.of(context).push(MaterialPageRoute(
                    builder: (_) => ActivityDetailScreen(api: api, code: activity.code),
                  )),
                ),
            ],
          );
        },
      ),
    );
  }
}
