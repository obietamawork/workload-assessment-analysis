<?php

namespace App\Services\Analysis;

use App\Enums\AnalysisStatus;
use App\Enums\AuditEvent;
use App\Enums\RunPhase;
use App\Enums\RunStatus;
use App\Models\Activity;
use App\Models\ActivityAnalysis;
use App\Models\ActivityGroup;
use App\Models\AnalysisRun;
use App\Models\Conclusion;
use App\Models\Department;
use App\Models\Employee;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiResult;
use App\Services\Ai\Exceptions\AiCallFailedException;
use App\Services\Ai\Prompt;
use App\Services\Ai\Validation\AnalysisValidator;
use App\Services\Ai\Validation\ConclusionValidator;
use App\Services\Ai\Validation\GroupingValidator;
use App\Services\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Satu run analisis dalam tiga tahap:
 *   A. grouping: 1 panggilan untuk semua aktivitas;
 *   B. analisis: 1 panggilan per grup (kegagalan satu grup tidak menghentikan yang lain);
 *   C. kesimpulan: 1 panggilan per karyawan, per departemen, dan untuk perusahaan.
 * Yang tidak berubah diambil dari cache, jadi run ulang hanya memproses yang baru, berubah, atau gagal.
 */
class AnalysisRunner
{
    /**
     * Pemutus: setelah sekian langkah gagal berturut-turut (atau satu gagal permanen),
     * sisa langkah dihentikan supaya pengguna tidak menunggu lama saat layanan AI bermasalah.
     */
    private const MAX_CONSECUTIVE_FAILURES = 3;

    private int $consecutiveFailures = 0;

    private ?string $haltReason = null;

    public function __construct(
        private readonly AiGateway $gateway,
        private readonly GroupingValidator $groupingValidator,
        private readonly AnalysisValidator $analysisValidator,
        private readonly ConclusionValidator $conclusionValidator,
        private readonly ConclusionFacts $facts,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function run(AnalysisRun $run): AnalysisRun
    {
        $this->consecutiveFailures = 0;
        $this->haltReason = null;

        // Penghitung diisi eksplisit: nilai bawaan kolom di database tidak ikut terbaca
        // ke objek yang baru dibuat, jadi tanpa ini failed_steps bernilai null, bukan 0.
        $run->update([
            'status' => RunStatus::Running,
            'phase' => RunPhase::Grouping,
            'started_at' => now(),
            'total_steps' => 1,
            'done_steps' => 0,
            'api_calls' => 0,
            'cache_hits' => 0,
            'failed_steps' => 0,
            'message' => null,
        ]);

        try {
            $activities = Activity::orderBy('activity_code')->get();

            if ($activities->isEmpty()) {
                return $this->finish($run, RunStatus::Failed, 'Belum ada aktivitas. Impor file Excel terlebih dahulu.');
            }

            try {
                $this->group($run, $activities);
            } catch (AiCallFailedException $e) {
                $run->increment('api_calls', $e->apiCalls);
                $run->increment('failed_steps');

                return $this->finish($run, RunStatus::Failed, 'Pengelompokan aktivitas gagal. '.$e->getMessage());
            }

            $groups = ActivityGroup::with(['activities' => fn ($query) => $query->orderBy('activity_code')])->orderBy('code')->get();
            $scopes = 1 + Department::has('employees.activities')->count() + Employee::has('activities')->count();
            $run->update(['total_steps' => 1 + $groups->count() + $scopes]);

            $this->assess($run, $groups);
            $this->conclude($run);
        } catch (Throwable $e) {
            report($e);

            return $this->finish($run, RunStatus::Failed, 'Terjadi kesalahan tak terduga saat analisis. Detailnya tercatat di log aplikasi.');
        }

        if ($run->failed_steps === 0) {
            return $this->finish($run, RunStatus::Succeeded, null);
        }

        $anySuccess = ActivityAnalysis::where('status', AnalysisStatus::Success)->exists();

        if ($this->haltReason !== null) {
            return $this->finish(
                $run,
                $anySuccess ? RunStatus::Partial : RunStatus::Failed,
                'Analisis dihentikan lebih awal karena layanan AI bermasalah. '.$this->haltReason.' Coba lagi nanti; hasil yang sudah berhasil tersimpan di cache.',
            );
        }

        return $this->finish(
            $run,
            $anySuccess ? RunStatus::Partial : RunStatus::Failed,
            "{$run->failed_steps} langkah gagal. Tekan \"Jalankan analisis AI\" lagi untuk mengulang yang gagal; hasil yang sudah berhasil diambil dari cache tanpa biaya.",
        );
    }

    private function group(AnalysisRun $run, Collection $activities): void
    {
        $codes = $activities->pluck('activity_code')->all();
        $previousCodes = ActivityGroup::orderBy('code')->pluck('code')->all();

        $result = $this->gateway->request(
            Prompt::load('grouping'),
            ['activities' => $this->describe($activities)],
            fn (array $json) => $this->groupingValidator->validate($json, $codes),
            $previousCodes === [] ? null : ['suggested_codes' => $previousCodes],
        );
        $this->countCall($run, $result);

        DB::transaction(function () use ($result) {
            $kept = [];

            foreach ($result->data['groups'] as $group) {
                $model = ActivityGroup::updateOrCreate(
                    ['code' => $group['code']],
                    ['name' => trim($group['name']), 'description' => trim($group['description'])],
                );
                Activity::whereIn('activity_code', $group['activity_codes'])->update(['activity_group_id' => $model->id]);
                $kept[] = $model->id;
            }

            ActivityGroup::whereNotIn('id', $kept)->delete();
        });

        $run->increment('done_steps');
    }

    private function assess(AnalysisRun $run, Collection $groups): void
    {
        $run->update(['phase' => RunPhase::Analysis]);
        $prompt = Prompt::load('analysis');

        foreach ($groups as $group) {
            $members = $group->activities;

            if ($this->haltReason !== null) {
                $this->mark($members, AnalysisStatus::Failed, 'Tidak diproses karena analisis dihentikan: layanan AI sedang bermasalah.');
                $run->increment('done_steps');

                continue;
            }

            $codes = $members->pluck('activity_code')->all();
            $this->mark($members, AnalysisStatus::Processing);

            try {
                // Hanya anggota yang dikirim (tanpa nama grup), jadi cache tetap berlaku
                // walaupun nama grup berubah setelah grouping ulang.
                $result = $this->gateway->request(
                    $prompt,
                    ['members' => $this->describe($members)],
                    fn (array $json) => $this->analysisValidator->validate($json, $codes),
                );
                $this->countCall($run, $result);
                $this->saveAssessments($members, $result);
                $this->consecutiveFailures = 0;
            } catch (AiCallFailedException $e) {
                $this->recordFailure($run, $e);
                $this->mark($members, AnalysisStatus::Failed, $e->getMessage());
            }

            $run->increment('done_steps');
        }
    }

    private function conclude(AnalysisRun $run): void
    {
        $run->update(['phase' => RunPhase::Conclusion]);
        $prompt = Prompt::load('conclusion');

        foreach ($this->facts->all() as $scope) {
            // Kesimpulan hanya ditulis kalau semua aktivitas di lingkup itu sudah berhasil dinilai,
            // dan tidak dicoba sama sekali kalau analisis sudah dihentikan pemutus.
            if ($scope->complete && $this->haltReason === null) {
                try {
                    $result = $this->gateway->request(
                        $prompt,
                        $scope->data,
                        fn (array $json) => $this->conclusionValidator->validate($json, $scope->allowedCodes, $scope->scope->maxPriorities()),
                    );
                    $this->countCall($run, $result);
                    $this->saveConclusion($scope, $result);
                    $this->consecutiveFailures = 0;
                } catch (AiCallFailedException $e) {
                    $this->recordFailure($run, $e);
                }
            }

            $run->increment('done_steps');
        }
    }

    /** @return list<array{code: string, name: string, description: string}> */
    private function describe(Collection $activities): array
    {
        return $activities->map(fn (Activity $a) => [
            'code' => $a->activity_code,
            'name' => $a->name,
            'description' => $a->description,
        ])->values()->all();
    }

    private function mark(Collection $activities, AnalysisStatus $status, ?string $error = null): void
    {
        foreach ($activities as $activity) {
            ActivityAnalysis::updateOrCreate(
                ['activity_id' => $activity->id],
                ['status' => $status, 'error' => $error === null ? null : Str::limit($error, 490)],
            );
        }
    }

    private function saveAssessments(Collection $members, AiResult $result): void
    {
        $byCode = $members->keyBy('activity_code');

        foreach ($result->data['assessments'] as $item) {
            ActivityAnalysis::updateOrCreate(['activity_id' => $byCode[$item['activity_code']]->id], [
                'status' => AnalysisStatus::Success,
                'automation_level' => $item['automation_level'],
                'reason' => trim($item['reason']),
                'recommendation' => trim($item['recommendation']),
                'error' => null,
                'model' => $result->model,
                'prompt_version' => $result->promptVersion,
                'source' => $result->source,
                'analyzed_at' => now(),
            ]);
        }
    }

    private function saveConclusion(ScopeFacts $scope, AiResult $result): void
    {
        Conclusion::updateOrCreate(['scope_key' => $scope->key], [
            'scope_type' => $scope->scope,
            'scope_id' => $scope->id,
            'summary' => trim($result->data['summary']),
            'priorities' => array_map(
                fn (array $priority) => ['code' => $priority['code'], 'reason' => trim($priority['reason'])],
                $result->data['priorities'],
            ),
            'facts_hash' => $scope->hash,
            'source' => $result->source,
            'model' => $result->model,
            'prompt_version' => $result->promptVersion,
            'generated_at' => now(),
        ]);
    }

    private function recordFailure(AnalysisRun $run, AiCallFailedException $e): void
    {
        $run->increment('api_calls', $e->apiCalls);
        $run->increment('failed_steps');
        $this->consecutiveFailures++;

        if ($e->permanent) {
            $this->haltReason = $e->getMessage();
        } elseif ($this->consecutiveFailures >= self::MAX_CONSECUTIVE_FAILURES) {
            $this->haltReason = 'Layanan AI gagal '.self::MAX_CONSECUTIVE_FAILURES.' langkah berturut-turut. '.$e->getMessage();
        }
    }

    private function countCall(AnalysisRun $run, AiResult $result): void
    {
        $result->fromCache() ? $run->increment('cache_hits') : $run->increment('api_calls', $result->apiCalls);
    }

    private function finish(AnalysisRun $run, RunStatus $status, ?string $message): AnalysisRun
    {
        $run->update([
            'status' => $status,
            'phase' => null,
            'message' => $message === null ? null : Str::limit($message, 490),
            'finished_at' => now(),
        ]);

        $this->auditLogger->record(AuditEvent::AnalysisFinished, $run->user, [
            'run_id' => $run->id,
            'status' => $status->value,
            'api_calls' => $run->api_calls,
            'cache_hits' => $run->cache_hits,
            'failed_steps' => $run->failed_steps,
        ]);

        return $run;
    }
}
