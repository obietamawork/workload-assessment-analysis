import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import 'activities_screen.dart';
import 'dashboard_screen.dart';
import 'groups_screen.dart';
import 'scopes_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key, required this.api, required this.onLogout});

  final ApiClient api;
  final Future<void> Function() onLogout;

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _tab = 0;

  static const _titles = ['Dashboard', 'Aktivitas', 'Grup', 'Kesimpulan'];

  @override
  Widget build(BuildContext context) {
    final pages = [
      DashboardScreen(api: widget.api),
      ActivitiesScreen(api: widget.api),
      GroupsScreen(api: widget.api),
      ScopesScreen(api: widget.api),
    ];

    return Scaffold(
      appBar: AppBar(
        title: Text(_titles[_tab]),
        actions: [
          IconButton(tooltip: 'Keluar', icon: const Icon(Icons.logout), onPressed: widget.onLogout),
        ],
      ),
      body: IndexedStack(index: _tab, children: pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (index) => setState(() => _tab = index),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.dashboard_outlined), label: 'Dashboard'),
          NavigationDestination(icon: Icon(Icons.list_alt), label: 'Aktivitas'),
          NavigationDestination(icon: Icon(Icons.hub_outlined), label: 'Grup'),
          NavigationDestination(icon: Icon(Icons.insights_outlined), label: 'Kesimpulan'),
        ],
      ),
    );
  }
}
