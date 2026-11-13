@props(['activity'])
{{-- Level hanya ditampilkan kalau analisis berhasil; selain itu tampil statusnya. Labelnya teks, bukan warna saja. --}}
@php($analysis = $activity->analysis)
@if ($analysis?->status === \App\Enums\AnalysisStatus::Success && $analysis->automation_level)
    <span @class([
        'inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold text-ink',
        'bg-hemat' => $analysis->automation_level === \App\Enums\AutomationLevel::High,
        'bg-hemat-soft' => $analysis->automation_level === \App\Enums\AutomationLevel::Medium,
        'border border-line bg-white text-ink-soft' => $analysis->automation_level === \App\Enums\AutomationLevel::Low,
    ])>{{ $analysis->automation_level->label() }}</span>
@else
    <span class="text-xs text-muted">{{ $analysis?->status->label() ?? 'Belum dianalisis' }}</span>
@endif
