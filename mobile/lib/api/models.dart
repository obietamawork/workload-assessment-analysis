// Model data dari API. Semua angka dihitung server (program), aplikasi hanya menampilkan.
// Angka dibaca lewat `num` karena JSON bisa mengirim 0 sebagai int, bukan double.

double _d(Object? value) => value is num ? value.toDouble() : 0.0;
int _i(Object? value) => value is num ? value.toInt() : 0;
String _s(Object? value) => value is String ? value : '';
String? _sn(Object? value) => value is String && value.isNotEmpty ? value : null;
Map<String, dynamic> _m(Object? value) => value is Map<String, dynamic> ? value : const <String, dynamic>{};
List<Map<String, dynamic>> _l(Object? value) => value is List ? value.whereType<Map<String, dynamic>>().toList() : const [];

/// Angka ringkasan: FTE, penghematan, dan persentasenya.
class Numbers {
  const Numbers({required this.activityCount, required this.fte, required this.saving, required this.savingPercent});

  factory Numbers.fromJson(Map<String, dynamic> json) => Numbers(
        activityCount: _i(json['activity_count']),
        fte: _d(json['fte']),
        saving: _d(json['saving']),
        savingPercent: _d(json['saving_percent']),
      );

  final int activityCount;
  final double fte;
  final double saving;
  final double savingPercent;
}

class Priority {
  const Priority({required this.code, required this.label, required this.reason});

  factory Priority.fromJson(Map<String, dynamic> json) =>
      Priority(code: _s(json['code']), label: _s(json['label']), reason: _s(json['reason']));

  final String code;
  final String label;
  final String reason;
}

/// Kesimpulan AI. status: fresh, stale ("perlu diperbarui"), atau waiting ("menunggu analisis selesai").
class Conclusion {
  const Conclusion({required this.status, required this.summary, required this.priorities});

  factory Conclusion.fromJson(Map<String, dynamic> json) => Conclusion(
        status: _s(json['status']).isEmpty ? 'waiting' : _s(json['status']),
        summary: _sn(json['summary']),
        priorities: _l(json['priorities']).map(Priority.fromJson).toList(),
      );

  final String status;
  final String? summary;
  final List<Priority> priorities;

  String? get statusLabel => switch (status) {
        'stale' => 'perlu diperbarui',
        'waiting' => 'menunggu analisis selesai',
        _ => null,
      };
}

class DepartmentBar {
  const DepartmentBar({required this.id, required this.name, required this.numbers});

  factory DepartmentBar.fromJson(Map<String, dynamic> json) =>
      DepartmentBar(id: _i(json['id']), name: _s(json['name']), numbers: Numbers.fromJson(json));

  final int id;
  final String name;
  final Numbers numbers;
}

class Dashboard {
  const Dashboard({
    required this.totals,
    required this.employeeCount,
    required this.departmentCount,
    required this.assessedCount,
    required this.levels,
    required this.departments,
    required this.topGroups,
    required this.companyConclusion,
    required this.model,
  });

  factory Dashboard.fromJson(Map<String, dynamic> json) {
    final totals = _m(json['totals']);
    final levels = _m(json['level_distribution']);

    return Dashboard(
      totals: Numbers.fromJson(totals),
      employeeCount: _i(totals['employee_count']),
      departmentCount: _i(totals['department_count']),
      assessedCount: _i(totals['assessed_count']),
      levels: {for (final key in const ['high', 'medium', 'low', 'unassessed']) key: _i(levels[key])},
      departments: _l(json['departments']).map(DepartmentBar.fromJson).toList(),
      topGroups: _l(json['top_groups']).map(GroupSummary.fromJson).toList(),
      companyConclusion: Conclusion.fromJson(_m(json['company_conclusion'])),
      model: _s(json['model']),
    );
  }

  final Numbers totals;
  final int employeeCount;
  final int departmentCount;
  final int assessedCount;
  final Map<String, int> levels;
  final List<DepartmentBar> departments;
  final List<GroupSummary> topGroups;
  final Conclusion companyConclusion;
  final String model;
}

class ActivitySummary {
  const ActivitySummary({
    required this.code,
    required this.name,
    required this.employeeName,
    required this.departmentName,
    required this.fte,
    required this.level,
    required this.status,
    required this.saving,
    required this.groupName,
  });

  factory ActivitySummary.fromJson(Map<String, dynamic> json) => ActivitySummary(
        code: _s(json['code']),
        name: _s(json['name']),
        employeeName: _s(_m(json['employee'])['name']),
        departmentName: _s(_m(json['department'])['name']),
        fte: _d(json['fte']),
        level: _sn(json['level']),
        status: _s(json['status']),
        saving: json['saving'] is num ? _d(json['saving']) : null,
        groupName: _sn(_m(json['group'])['name']),
      );

  final String code;
  final String name;
  final String employeeName;
  final String departmentName;
  final double fte;
  final String? level;
  final String status;
  final double? saving;
  final String? groupName;
}

class ActivityDetail extends ActivitySummary {
  const ActivityDetail({
    required super.code,
    required super.name,
    required super.employeeName,
    required super.departmentName,
    required super.fte,
    required super.level,
    required super.status,
    required super.saving,
    required super.groupName,
    required this.description,
    required this.frequency,
    required this.volume,
    required this.durationMinutes,
    required this.annualMinutes,
    required this.reason,
    required this.recommendation,
    required this.error,
    required this.model,
    required this.promptVersion,
    required this.source,
  });

  factory ActivityDetail.fromJson(Map<String, dynamic> json) {
    final summary = ActivitySummary.fromJson(json);

    return ActivityDetail(
      code: summary.code,
      name: summary.name,
      employeeName: summary.employeeName,
      departmentName: summary.departmentName,
      fte: summary.fte,
      level: summary.level,
      status: summary.status,
      saving: summary.saving,
      groupName: summary.groupName,
      description: _s(json['description']),
      frequency: _s(json['frequency']),
      volume: _i(json['volume']),
      durationMinutes: _i(json['duration_minutes']),
      annualMinutes: _i(json['annual_minutes']),
      reason: _sn(json['reason']),
      recommendation: _sn(json['recommendation']),
      error: _sn(json['error']),
      model: _sn(json['model']),
      promptVersion: _sn(json['prompt_version']),
      source: _sn(json['source']),
    );
  }

  final String description;
  final String frequency;
  final int volume;
  final int durationMinutes;
  final int annualMinutes;
  final String? reason;
  final String? recommendation;
  final String? error;
  final String? model;
  final String? promptVersion;
  final String? source;
}

class ActivityPage {
  const ActivityPage({required this.items, required this.currentPage, required this.lastPage, required this.total});

  factory ActivityPage.fromJson(Map<String, dynamic> json) {
    final meta = _m(json['meta']);

    return ActivityPage(
      items: _l(json['data']).map(ActivitySummary.fromJson).toList(),
      currentPage: _i(meta['current_page']),
      lastPage: _i(meta['last_page']),
      total: _i(meta['total']),
    );
  }

  final List<ActivitySummary> items;
  final int currentPage;
  final int lastPage;
  final int total;
}

class GroupSummary {
  const GroupSummary({
    required this.code,
    required this.name,
    required this.description,
    required this.departmentCount,
    required this.consistent,
    required this.numbers,
  });

  factory GroupSummary.fromJson(Map<String, dynamic> json) => GroupSummary(
        code: _s(json['code']),
        name: _s(json['name']),
        description: _s(json['description']),
        departmentCount: _i(json['department_count']),
        consistent: json['consistent'] == true,
        numbers: Numbers.fromJson(json),
      );

  final String code;
  final String name;
  final String description;
  final int departmentCount;
  final bool consistent;
  final Numbers numbers;
}

class GroupDetail {
  const GroupDetail({required this.summary, required this.members});

  factory GroupDetail.fromJson(Map<String, dynamic> json) => GroupDetail(
        summary: GroupSummary.fromJson(json),
        members: _l(json['members']).map(ActivitySummary.fromJson).toList(),
      );

  final GroupSummary summary;
  final List<ActivitySummary> members;
}

/// Satu departemen atau satu karyawan di daftar.
class ScopeSummary {
  const ScopeSummary({
    required this.key,
    required this.name,
    required this.subtitle,
    required this.numbers,
    required this.conclusionStatus,
  });

  factory ScopeSummary.fromDepartmentJson(Map<String, dynamic> json) => ScopeSummary(
        key: '${_i(json['id'])}',
        name: _s(json['name']),
        subtitle: '${_i(json['employee_count'])} karyawan',
        numbers: Numbers.fromJson(json),
        conclusionStatus: _s(json['conclusion_status']),
      );

  factory ScopeSummary.fromEmployeeJson(Map<String, dynamic> json) => ScopeSummary(
        key: _s(json['code']),
        name: _s(json['name']),
        subtitle: '${_s(json['code'])} · ${_s(_m(json['department'])['name'])}',
        numbers: Numbers.fromJson(json),
        conclusionStatus: _s(json['conclusion_status']),
      );

  /// id departemen atau kode karyawan, untuk membuka detail.
  final String key;
  final String name;
  final String subtitle;
  final Numbers numbers;
  final String conclusionStatus;
}

/// Detail departemen atau karyawan: angka, kesimpulan AI, dan daftar di bawahnya.
class ScopeDetail {
  const ScopeDetail({
    required this.name,
    required this.subtitle,
    required this.numbers,
    required this.conclusion,
    required this.activities,
    required this.people,
  });

  factory ScopeDetail.fromDepartmentJson(Map<String, dynamic> json) => ScopeDetail(
        name: _s(json['name']),
        subtitle: '${_i(json['employee_count'])} karyawan',
        numbers: Numbers.fromJson(json),
        conclusion: Conclusion.fromJson(_m(json['conclusion'])),
        activities: const [],
        people: _l(json['employees']).map(ScopeSummary.fromEmployeeJson).toList(),
      );

  factory ScopeDetail.fromEmployeeJson(Map<String, dynamic> json) => ScopeDetail(
        name: _s(json['name']),
        subtitle: '${_s(json['code'])} · ${_s(_m(json['department'])['name'])}',
        numbers: Numbers.fromJson(json),
        conclusion: Conclusion.fromJson(_m(json['conclusion'])),
        activities: _l(json['activities']).map(ActivitySummary.fromJson).toList(),
        people: const [],
      );

  final String name;
  final String subtitle;
  final Numbers numbers;
  final Conclusion conclusion;
  final List<ActivitySummary> activities;
  final List<ScopeSummary> people;
}
