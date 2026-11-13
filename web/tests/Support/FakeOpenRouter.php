<?php

namespace Tests\Support;

use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** Bentuk jawaban OpenRouter palsu untuk tes. Tes tidak pernah memanggil API sungguhan. */
final class FakeOpenRouter
{
    /**
     * AI palsu yang menjawab sesuai isi permintaan, supaya alur lengkap bisa diuji:
     * grouping berdasarkan kata pertama nama aktivitas, level berdasarkan nama,
     * dan kesimpulan yang memprioritaskan item pertama di fakta.
     *
     * @param  (callable(string, array<string, mixed>): ?PromiseInterface)|null  $override
     *                                                                                      jawaban khusus untuk tahap/data tertentu; null berarti pakai jawaban normal
     */
    public static function smart(?callable $override = null): Closure
    {
        return function (Request $request) use ($override) {
            $body = $request->data();
            $stage = $body['response_format']['json_schema']['name'];
            $data = self::sentData($body);

            if ($override !== null && ($custom = $override($stage, $data)) !== null) {
                return $custom;
            }

            return Http::response(self::body(match ($stage) {
                'grouping' => self::groupByFirstWord($data['activities']),
                'analysis' => self::assessByName($data['members']),
                'conclusion' => self::conclude($data),
            }));
        };
    }

    /** @param  list<array<string, string>>  $activities */
    private static function groupByFirstWord(array $activities): array
    {
        $groups = [];

        foreach ($activities as $activity) {
            $word = strtolower(strtok($activity['name'], ' '));
            $code = substr('g_'.preg_replace('/[^a-z0-9]+/', '_', $word), 0, 40);
            $groups[$code] ??= ['code' => $code, 'name' => "Grup {$word}", 'description' => "Aktivitas yang diawali kata {$word}.", 'activity_codes' => []];
            $groups[$code]['activity_codes'][] = $activity['code'];
        }

        return ['groups' => array_values($groups)];
    }

    /** @param  list<array<string, string>>  $members */
    private static function assessByName(array $members): array
    {
        $levels = ['high', 'medium', 'low'];

        return ['assessments' => array_map(fn (array $member) => [
            'activity_code' => $member['code'],
            'automation_level' => $levels[crc32($member['name']) % 3],
            'reason' => "Penilaian uji untuk {$member['code']} sesuai rubrik.",
            'recommendation' => 'Rekomendasi uji: otomasi bertahap dengan sistem.',
        ], $members)];
    }

    /** @param  array<string, mixed>  $data */
    private static function conclude(array $data): array
    {
        return [
            'summary' => 'Potensi otomasi terbesar ada pada pekerjaan administratif yang berulang dan aturannya jelas.',
            'priorities' => [['code' => $data['facts']['items'][0]['code'], 'reason' => 'Penghematan paling besar di lingkup ini.']],
        ];
    }

    /** @param  array<mixed>  $json */
    public static function reply(array $json): PromiseInterface
    {
        return Http::response(self::body($json), 200);
    }

    public static function replyRaw(string $content, string $finishReason = 'stop'): PromiseInterface
    {
        return Http::response(self::bodyRaw($content, $finishReason), 200);
    }

    /**
     * @param  array<mixed>  $json
     * @return array<string, mixed>
     */
    public static function body(array $json): array
    {
        return self::bodyRaw(json_encode($json, JSON_UNESCAPED_UNICODE));
    }

    /** @return array<string, mixed> */
    public static function bodyRaw(string $content, string $finishReason = 'stop'): array
    {
        return [
            'id' => 'gen-tes',
            'model' => 'deepseek/deepseek-v4.1-flash-1017',
            'provider' => 'Penyedia Tes',
            'choices' => [[
                'finish_reason' => $finishReason,
                'message' => ['role' => 'assistant', 'content' => $content],
            ]],
            'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 50],
        ];
    }

    /**
     * Data JSON yang dikirim aplikasi di dalam blok <data> pesan pengguna.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public static function sentData(array $body): array
    {
        $content = $body['messages'][1]['content'];
        preg_match('/<data>\s*(.*?)\s*<\/data>/s', $content, $match);

        return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
    }
}
