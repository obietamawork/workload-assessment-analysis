import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../ui/format.dart';
import '../ui/widgets.dart';
import 'activities_screen.dart';

class GroupsScreen extends StatelessWidget {
  const GroupsScreen({super.key, required this.api});

  final ApiClient api;

  @override
  Widget build(BuildContext context) {
    return AsyncBody<List<GroupSummary>>(
      load: api.groups,
      builder: (context, groups, reload) {
        if (groups.isEmpty) {
          return const Center(child: Padding(
            padding: EdgeInsets.all(24),
            child: Text('Belum ada grup. Jalankan analisis AI dari website.', textAlign: TextAlign.center),
          ));
        }

        return RefreshIndicator(
          onRefresh: reload,
          child: ListView.separated(
            itemCount: groups.length,
            separatorBuilder: (_, __) => const Divider(height: 1),
            itemBuilder: (context, index) {
              final group = groups[index];
              return ListTile(
                title: Text(group.name),
                subtitle: Text('${group.numbers.activityCount} aktivitas · ${group.departmentCount} departemen · '
                    'FTE ${fte(group.numbers.fte)}${group.consistent ? '' : ' · level berbeda'}'),
                trailing: Text('hemat\n${fte(group.numbers.saving)}', textAlign: TextAlign.end),
                onTap: () => Navigator.of(context).push(MaterialPageRoute(
                  builder: (_) => GroupDetailScreen(api: api, code: group.code, title: group.name),
                )),
              );
            },
          ),
        );
      },
    );
  }
}

class GroupDetailScreen extends StatelessWidget {
  const GroupDetailScreen({super.key, required this.api, required this.code, required this.title});

  final ApiClient api;
  final String code;
  final String title;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: AsyncBody<GroupDetail>(
        load: () => api.group(code),
        builder: (context, group, _) {
          final summary = group.summary;

          return ListView(
            padding: const EdgeInsets.all(12),
            children: [
              // Judul di AppBar terpotong kalau panjang; nama lengkap tetap terbaca di sini.
              Text(summary.name, style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: 4),
              Text(summary.description),
              const SizedBox(height: 8),
              GridView.count(
                crossAxisCount: 2,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                childAspectRatio: 1.9,
                children: [
                  StatTile(label: 'Total FTE', value: fte(summary.numbers.fte)),
                  StatTile(label: 'Potensi hemat FTE', value: fte(summary.numbers.saving)),
                  StatTile(label: 'Aktivitas', value: '${summary.numbers.activityCount}'),
                  StatTile(label: 'Departemen', value: '${summary.departmentCount}'),
                ],
              ),
              if (!summary.consistent)
                const Card(child: Padding(
                  padding: EdgeInsets.all(12),
                  child: Text('Anggota grup ini mendapat level berbeda. Buka setiap aktivitas untuk melihat alasannya.'),
                )),
              for (final member in group.members)
                ListTile(
                  title: Text('${member.code} · ${member.name}'),
                  subtitle: Text('${member.employeeName} · ${member.departmentName}'),
                  trailing: LevelChip(level: member.level, status: member.status),
                  onTap: () => Navigator.of(context).push(MaterialPageRoute(
                    builder: (_) => ActivityDetailScreen(api: api, code: member.code),
                  )),
                ),
            ],
          );
        },
      ),
    );
  }
}
