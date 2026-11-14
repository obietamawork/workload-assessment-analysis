<?php

namespace App\Console\Commands;

use App\Enums\AnalysisStatus;
use App\Models\Activity;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Mengukur kualitas AI terhadap label acuan dataset contoh (label yang kita susun sendiri):
 * berapa persen level yang cocok, dan apakah aktivitas kembar lintas departemen
 * benar-benar dikelompokkan bersama. Dijalankan manual setelah analisis.
 */
class EvaluateWorkload extends Command
{
    protected $signature = 'workload:evaluate';

    protected $description = 'Bandingkan hasil analisis AI dengan label acuan dataset contoh (level dan grup kembar)';

    public function handle(): int
    {
        /** @var array<string, array{group: string, level: string}> $key */
        $key = json_decode((string) file_get_contents(database_path('data/label-acuan.json')), true, flags: JSON_THROW_ON_ERROR);

        $activities = Activity::with('analysis')->whereIn('activity_code', array_keys($key))->get()->keyBy('activity_code');
        $assessed = $activities->filter(fn (Activity $a) => $a->analysis?->status === AnalysisStatus::Success);

        if ($assessed->isEmpty()) {
            $this->error('Belum ada hasil analisis. Impor dataset contoh, lalu jalankan analisis AI dulu.');

            return self::FAILURE;
        }

        $mismatches = $assessed->reject(fn (Activity $a) => $a->analysis->automation_level->value === $key[$a->activity_code]['level']);
        [$together, $exact, $twins] = $this->twinGroups($key, $activities);

        $this->table(['Ukuran', 'Hasil'], [
            ['Aktivitas yang sudah dinilai', "{$assessed->count()} dari ".count($key)],
            ['Level cocok dengan label acuan', ($assessed->count() - $mismatches->count())." dari {$assessed->count()} (".$this->percent($assessed->count() - $mismatches->count(), $assessed->count()).')'],
            ['Grup kembar ditemukan utuh', "{$together} dari {$twins} (semua anggota di satu grup AI)"],
            ['Grup kembar yang persis sama', "{$exact} dari {$twins} (tanpa anggota tambahan)"],
            ['Jumlah grup AI / label acuan', $activities->pluck('activity_group_id')->filter()->unique()->count().' / '.collect($key)->pluck('group')->unique()->count()],
        ]);

        if ($mismatches->isNotEmpty()) {
            $this->line('Level yang berbeda dari label acuan:');
            $this->table(['Aktivitas', 'Nama', 'Kunci', 'AI'], $mismatches->map(fn (Activity $a) => [
                $a->activity_code,
                $a->name,
                $key[$a->activity_code]['level'],
                $a->analysis->automation_level->value,
            ])->values()->all());
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, array{group: string, level: string}>  $key
     * @return array{int, int, int} [utuh, persis, jumlah grup kembar]
     */
    private function twinGroups(array $key, Collection $activities): array
    {
        $together = 0;
        $exact = 0;
        $twins = collect($key)->map(fn (array $row, string $code) => [...$row, 'code' => $code])->groupBy('group')->filter(fn (Collection $members) => $members->count() >= 2);

        foreach ($twins as $members) {
            $groupIds = $members->map(fn (array $m) => $activities->get($m['code'])?->activity_group_id)->unique();

            if ($groupIds->count() === 1 && $groupIds->first() !== null) {
                $together++;
                $exact += $activities->where('activity_group_id', $groupIds->first())->count() === $members->count() ? 1 : 0;
            }
        }

        return [$together, $exact, $twins->count()];
    }

    private function percent(int $part, int $whole): string
    {
        return $whole === 0 ? '0%' : number_format($part / $whole * 100, 1, '.', '').'%';
    }
}
