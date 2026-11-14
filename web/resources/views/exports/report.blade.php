<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Workload Assessment</title>
    {{-- Untuk dompdf (PDF), bukan browser: style ada di sini karena pembuat PDF tidak memuat file CSS dari luar. --}}
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #1e293b; }
        h1 { font-size: 17pt; margin: 0 0 4pt; }
        h2 { font-size: 12.5pt; margin: 16pt 0 6pt; border-bottom: 1px solid #cbd5e1; padding-bottom: 3pt; }
        h3 { font-size: 10.5pt; margin: 10pt 0 4pt; }
        p { margin: 3pt 0; line-height: 1.4; }
        .muted { color: #64748b; font-size: 8.5pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 4pt; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 3pt 4pt; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-weight: bold; }
        .num { text-align: right; white-space: nowrap; }
        .bar-track { background: #f1f5f9; height: 7pt; width: 100%; }
        .bar-fte { background: #2a78d6; height: 7pt; }
        .bar-saving { background: #eb6834; height: 7pt; margin-top: 1pt; }
        .label { display: inline-block; padding: 1pt 5pt; border: 1px solid #cbd5e1; border-radius: 6pt; font-size: 8pt; }
        .page-break { page-break-before: always; }
        ol { margin: 3pt 0 0 14pt; padding: 0; }
    </style>
</head>
<body>
    @php($statusLabel = ['fresh' => 'Terbaru', 'stale' => 'Perlu diperbarui', 'waiting' => 'Menunggu analisis'])
    @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))

    <h1>Laporan Workload Assessment Analysis</h1>
    <p class="muted">PT ABC · dibuat {{ $generatedAt->timezone(config('app.timezone'))->format('d-m-Y H:i') }} · model AI {{ $model }} · semua angka dihitung sistem</p>

    <h2>Ringkasan</h2>
    <table>
        <tr><th>Aktivitas</th><th>Karyawan</th><th>Departemen</th><th class="num">Total FTE</th><th class="num">Potensi hemat FTE</th><th class="num">Hemat (%)</th></tr>
        <tr>
            <td>{{ $totals['activity_count'] }} ({{ $totals['assessed_count'] }} sudah dinilai)</td>
            <td>{{ $totals['employee_count'] }}</td>
            <td>{{ $totals['department_count'] }}</td>
            <td class="num">{{ $fmt($totals['fte']) }}</td>
            <td class="num">{{ $fmt($totals['saving']) }}</td>
            <td class="num">{{ number_format($totals['saving_percent'], 1, '.', '') }}</td>
        </tr>
    </table>

    <h2>Kesimpulan AI untuk perusahaan <span class="label">{{ $statusLabel[$company['status']] }}</span></h2>
    <p>{{ $company['conclusion']?->summary ?? 'Belum ada kesimpulan. Jalankan analisis AI setelah semua aktivitas selesai dinilai.' }}</p>
    <p>Estimasi pengurangan beban kerja: <strong>{{ $fmt($totals['saving']) }} FTE</strong> dari {{ $fmt($totals['fte']) }} FTE.</p>
    @if ($company['priorities'])
        <h3>Prioritas otomasi</h3>
        <ol>
            @foreach ($company['priorities'] as $priority)
                <li><strong>{{ $priority['label'] }}</strong> — {{ $priority['reason'] }}</li>
            @endforeach
        </ol>
    @endif

    <h2>Perbandingan departemen</h2>
    @php($maxFte = max($departments->max('fte') ?: 0, 0.0001))
    <table>
        <tr><th>Departemen</th><th style="width: 38%">Total FTE (biru) dan potensi hemat (oranye)</th><th class="num">Total FTE</th><th class="num">Hemat FTE</th><th class="num">Hemat (%)</th></tr>
        @foreach ($departments as $department)
            <tr>
                <td>{{ $department['name'] }}</td>
                <td>
                    <div class="bar-track"><div class="bar-fte" style="width: {{ round($department['fte'] / $maxFte * 100, 1) }}%"></div></div>
                    <div class="bar-track"><div class="bar-saving" style="width: {{ round($department['saving'] / $maxFte * 100, 1) }}%"></div></div>
                </td>
                <td class="num">{{ $fmt($department['fte']) }}</td>
                <td class="num">{{ $fmt($department['saving']) }}</td>
                <td class="num">{{ number_format($department['saving_percent'], 1, '.', '') }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Grup prioritas (penghematan terbesar)</h2>
    <table>
        <tr><th>Grup</th><th class="num">Aktivitas</th><th class="num">Departemen</th><th class="num">Total FTE</th><th class="num">Hemat FTE</th><th>Level anggota</th></tr>
        @foreach ($groups->take(10) as $group)
            <tr>
                <td>{{ $group['name'] }}</td>
                <td class="num">{{ $group['activity_count'] }}</td>
                <td class="num">{{ $group['department_count'] }}</td>
                <td class="num">{{ $fmt($group['fte']) }}</td>
                <td class="num">{{ $fmt($group['saving']) }}</td>
                <td>{{ $group['consistent'] ? 'Seragam' : 'Berbeda' }}</td>
            </tr>
        @endforeach
    </table>

    @foreach ($departments as $department)
        <h2>Departemen {{ $department['name'] }} <span class="label">{{ $statusLabel[$department['conclusion']['status']] }}</span></h2>
        <p>{{ $department['conclusion']['conclusion']?->summary ?? 'Belum ada kesimpulan untuk departemen ini.' }}</p>
        <p>Estimasi pengurangan: <strong>{{ $fmt($department['saving']) }} FTE</strong> dari {{ $fmt($department['fte']) }} FTE.</p>
        @if ($department['conclusion']['priorities'])
            <ol>
                @foreach ($department['conclusion']['priorities'] as $priority)
                    <li><strong>{{ $priority['label'] }}</strong> — {{ $priority['reason'] }}</li>
                @endforeach
            </ol>
        @endif
    @endforeach

    <h2>Karyawan</h2>
    <table>
        <tr><th>Kode</th><th>Nama</th><th>Departemen</th><th class="num">Aktivitas</th><th class="num">Total FTE</th><th class="num">Hemat FTE</th></tr>
        @foreach ($employees as $employee)
            <tr>
                <td>{{ $employee['code'] }}</td>
                <td>{{ $employee['name'] }}</td>
                <td>{{ $employee['department'] }}</td>
                <td class="num">{{ $employee['activity_count'] }}</td>
                <td class="num">{{ $fmt($employee['fte']) }}</td>
                <td class="num">{{ $fmt($employee['saving']) }}</td>
            </tr>
        @endforeach
    </table>

    <div class="page-break"></div>
    <h2>Lampiran: daftar aktivitas</h2>
    @if ($activities->count() < $activityTotal)
        <p class="muted">Lampiran menampilkan {{ $activities->count() }} dari {{ $activityTotal }} aktivitas (urut kode) agar PDF tetap ringan. Daftar lengkap tersedia di ekspor Excel dan results.json.</p>
    @else
        <p class="muted">Semua {{ $activityTotal }} aktivitas.</p>
    @endif
    <table>
        <tr><th>Kode</th><th>Aktivitas</th><th>Karyawan</th><th>Grup</th><th>Level</th><th class="num">FTE</th><th class="num">Hemat FTE</th></tr>
        @foreach ($activities as $activity)
            @php($saving = $activity->estimatedFteSaving())
            <tr>
                <td>{{ $activity->activity_code }}</td>
                <td>{{ $activity->name }}</td>
                <td>{{ $activity->employee->name }} ({{ $activity->employee->department->name }})</td>
                <td>{{ $activity->group?->name ?? '—' }}</td>
                <td>{{ $report->assessed($activity) ? $activity->analysis->automation_level->label() : ($activity->analysis?->status->label() ?? 'Belum dianalisis') }}</td>
                <td class="num">{{ $fmt($activity->fte) }}</td>
                <td class="num">{{ $saving === null ? '—' : $fmt($saving) }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
