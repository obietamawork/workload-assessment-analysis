@props(['activity'])
{{-- Level hanya ditampilkan kalau analisis berhasil; selain itu tampil statusnya. Labelnya teks, bukan warna saja. --}}
@php($analysis = $activity->analysis)
@if ($analysis?->status === \App\Enums\AnalysisStatus::Success && $analysis->automation_level)
    <span @class([
        'inline-block rounded-full px-2 py-0.5 text-xs font-medium',
        'bg-slate-900 text-white' => $analysis->automation_level === \App\Enums\AutomationLevel::High,
        'bg-slate-200 text-slate-900' => $analysis->automation_level === \App\Enums\AutomationLevel::Medium,
        'border border-slate-300 text-slate-700' => $analysis->automation_level === \App\Enums\AutomationLevel::Low,
    ])>{{ $analysis->automation_level->label() }}</span>
@else
    <span class="text-xs text-slate-600">{{ $analysis?->status->label() ?? 'Belum dianalisis' }}</span>
@endif
