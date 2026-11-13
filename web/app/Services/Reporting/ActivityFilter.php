<?php

namespace App\Services\Reporting;

use App\Enums\AnalysisStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Filter daftar aktivitas, dipakai website dan API. Isi filter dari URL tidak dipercaya:
 * dipotong panjangnya, dan nilai yang tidak dikenal diabaikan.
 */
final class ActivityFilter
{
    private const LEVELS = ['high', 'medium', 'low'];

    /** @return array{department: ?int, level: string, status: string, group: string, q: string} */
    public static function fromRequest(Request $request): array
    {
        $text = function (string $key, int $max) use ($request): string {
            $value = $request->query($key);

            return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
        };

        $department = $text('department', 10);
        $level = $text('level', 10);

        return [
            'department' => ctype_digit($department) ? (int) $department : null,
            'level' => in_array($level, self::LEVELS, true) ? $level : '',
            'status' => AnalysisStatus::tryFrom($text('status', 12))?->value ?? '',
            'group' => $text('group', 50),
            'q' => $text('q', 100),
        ];
    }

    /** @param  array{department: ?int, level: string, status: string, group: string, q: string}  $filters */
    public static function apply(Builder $query, array $filters): Builder
    {
        if ($filters['department'] !== null) {
            $query->whereHas('employee', fn (Builder $q) => $q->where('department_id', $filters['department']));
        }

        if ($filters['level'] !== '') {
            $query->whereHas('analysis', fn (Builder $q) => $q->where('status', AnalysisStatus::Success)->where('automation_level', $filters['level']));
        }

        if ($filters['status'] === AnalysisStatus::Pending->value) {
            $query->where(fn (Builder $q) => $q->whereDoesntHave('analysis')->orWhereHas('analysis', fn (Builder $a) => $a->where('status', AnalysisStatus::Pending)));
        } elseif ($filters['status'] !== '') {
            $query->whereHas('analysis', fn (Builder $q) => $q->where('status', $filters['status']));
        }

        if ($filters['group'] !== '') {
            $query->whereHas('group', fn (Builder $q) => $q->where('code', $filters['group']));
        }

        if ($filters['q'] !== '') {
            $like = '%'.$filters['q'].'%';
            $query->where(fn (Builder $q) => $q->where('activity_code', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('description', 'like', $like));
        }

        return $query;
    }
}
