import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../ui/format.dart';
import '../ui/widgets.dart';
import 'groups_screen.dart';

class DashboardScreen extends StatelessWidget {
  const DashboardScreen({super.key, required this.api});

  final ApiClient api;

  @override
  Widget build(BuildContext context) {
    return AsyncBody<Dashboard>(
      load: api.dashboard,
      builder: (context, data, reload) {
        final theme = Theme.of(context);
        final maxFte = data.departments.fold<double>(0, (max, d) => d.numbers.fte > max ? d.numbers.fte : max);
        final levelTotal = data.levels.values.fold<int>(0, (sum, n) => sum + n);

        return RefreshIndicator(
          onRefresh: reload,
          child: ListView(
            padding: const EdgeInsets.all(12),
            children: [
              GridView.count(
                crossAxisCount: 2,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                childAspectRatio: 1.7,
                children: [
                  StatTile(label: 'Total FTE', value: fte(data.totals.fte)),
                  StatTile(label: 'Potensi hemat', value: fte(data.totals.saving), caption: 'FTE (${percent(data.totals.savingPercent)})'),
                  StatTile(label: 'Aktivitas dinilai', value: '${data.assessedCount}/${data.totals.activityCount}'),
                  StatTile(label: 'Karyawan · Departemen', value: '${data.employeeCount} · ${data.departmentCount}'),
                ],
              ),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Perbandingan departemen', style: theme.textTheme.titleMedium),
                      const SizedBox(height: 4),
                      const Wrap(spacing: 12, children: [
                        _Legend(color: fteColor, label: 'Total FTE'),
                        _Legend(color: savingColor, label: 'Potensi hemat FTE'),
                      ]),
                      for (final department in data.departments)
                        BarRow(label: department.name, fte: department.numbers.fte, saving: department.numbers.saving, max: maxFte),
                    ],
                  ),
                ),
              ),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Sebaran level otomasi', style: theme.textTheme.titleMedium),
                      const SizedBox(height: 8),
                      for (final entry in const {'high': 'High', 'medium': 'Medium', 'low': 'Low', 'unassessed': 'Belum dinilai'}.entries)
                        Padding(
                          padding: const EdgeInsets.symmetric(vertical: 3),
                          child: Row(children: [
                            SizedBox(width: 110, child: Text(entry.value)),
                            Expanded(
                              child: ClipRRect(
                                borderRadius: BorderRadius.circular(4),
                                child: LinearProgressIndicator(
                                  value: levelTotal == 0 ? 0 : (data.levels[entry.key] ?? 0) / levelTotal,
                                  color: fteColor,
                                  backgroundColor: const Color(0xFFF1F5F9),
                                  minHeight: 10,
                                ),
                              ),
                            ),
                            SizedBox(width: 36, child: Text('${data.levels[entry.key] ?? 0}', textAlign: TextAlign.end)),
                          ]),
                        ),
                    ],
                  ),
                ),
              ),
              if (data.topGroups.isNotEmpty)
                Card(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Padding(
                        padding: const EdgeInsets.fromLTRB(16, 16, 16, 4),
                        child: Text('Grup dengan penghematan terbesar', style: theme.textTheme.titleMedium),
                      ),
                      for (final group in data.topGroups)
                        ListTile(
                          title: Text(group.name),
                          subtitle: Text('${group.numbers.activityCount} aktivitas · ${group.departmentCount} departemen'),
                          trailing: Text('${fte(group.numbers.saving)} FTE'),
                          onTap: () => Navigator.of(context).push(MaterialPageRoute(
                            builder: (_) => GroupDetailScreen(api: api, code: group.code, title: group.name),
                          )),
                        ),
                    ],
                  ),
                ),
              ConclusionCard(title: 'Kesimpulan AI untuk perusahaan', conclusion: data.companyConclusion, numbers: data.totals),
              Padding(
                padding: const EdgeInsets.all(8),
                child: Text('Model AI: ${data.model}', style: theme.textTheme.bodySmall, textAlign: TextAlign.center),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _Legend extends StatelessWidget {
  const _Legend({required this.color, required this.label});

  final Color color;
  final String label;

  @override
  Widget build(BuildContext context) => Row(mainAxisSize: MainAxisSize.min, children: [
        Container(width: 12, height: 12, decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(2))),
        const SizedBox(width: 4),
        Text(label, style: Theme.of(context).textTheme.bodySmall),
      ]);
}
