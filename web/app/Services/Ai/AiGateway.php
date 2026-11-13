<?php

namespace App\Services\Ai;

use App\Models\AiCacheEntry;
use App\Services\Ai\Exceptions\AiCallFailedException;
use App\Services\Ai\Exceptions\AiInvalidResponseException;
use App\Services\Ai\Exceptions\AiPermanentException;
use App\Services\Ai\Exceptions\AiSimulatedFailureException;
use App\Services\Ai\Exceptions\AiTransientException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

/**
 * Pintu satu-satunya ke AI: cek cache dulu, lalu panggil API dengan retry,
 * validasi jawabannya, dan simpan hanya jawaban yang valid.
 */
class AiGateway
{
    public function __construct(private readonly OpenRouterClient $client) {}

    /**
     * @param  array<string, mixed>  $data  input yang dinilai; menentukan kunci cache
     * @param  callable(array<mixed>): list<string>  $validate  daftar kesalahan, kosong berarti valid
     * @param  array<string, mixed>|null  $hints  saran tambahan; tidak ikut kunci cache
     */
    public function request(Prompt $prompt, array $data, callable $validate, ?array $hints = null): AiResult
    {
        $model = $this->client->model();
        $cacheKey = $this->cacheKey($prompt, $model, $data);

        $cached = $this->fromCache($cacheKey, $prompt, $validate);
        if ($cached !== null) {
            return new AiResult($cached, 'cache', 0, $model, $prompt->version);
        }

        $backoff = array_values((array) config('ai.retry.backoff_seconds'));
        $maxInvalidRetries = (int) config('ai.retry.invalid_response_retries');
        $apiCalls = 0;
        $transientRetries = 0;
        $invalidRetries = 0;
        $retry = null;

        while (true) {
            try {
                $completion = $this->client->complete($prompt, $data, $hints, $retry);
                $apiCalls++;
                $errors = $validate($completion->data);

                if ($errors === []) {
                    $this->remember($cacheKey, $prompt, $model, $completion);

                    return new AiResult($completion->data, 'api', $apiCalls, $model, $prompt->version);
                }

                $raw = $completion->raw;
            } catch (AiTransientException $e) {
                $apiCalls += $e instanceof AiSimulatedFailureException ? 0 : 1;

                if ($transientRetries >= count($backoff)) {
                    throw new AiCallFailedException('Layanan AI tetap gagal setelah '.($transientRetries + 1).' percobaan. '.$e->getMessage(), $apiCalls);
                }

                $wait = $e->retryAfter !== null
                    ? min($e->retryAfter, (int) config('ai.retry.max_retry_after_seconds'))
                    : $backoff[$transientRetries];
                $transientRetries++;
                Log::warning('Panggilan AI dicoba lagi', ['prompt' => $prompt->name, 'percobaan_ulang' => $transientRetries, 'jeda_detik' => $wait, 'alasan' => $e->getMessage()]);
                Sleep::for($wait)->seconds();

                continue;
            } catch (AiPermanentException $e) {
                throw new AiCallFailedException($e->getMessage(), $apiCalls + ($e->requestSent ? 1 : 0), permanent: $e->affectsAllCalls);
            } catch (AiInvalidResponseException $e) {
                $apiCalls++;
                $errors = [$e->getMessage()];
                $raw = $e->raw;
            }

            if ($invalidRetries >= $maxInvalidRetries) {
                throw new AiCallFailedException('Jawaban AI tetap tidak valid setelah '.($invalidRetries + 1).' percobaan: '.implode('; ', array_slice($errors, 0, 3)), $apiCalls);
            }

            $invalidRetries++;
            Log::warning('Jawaban AI tidak valid, diminta ulang', ['prompt' => $prompt->name, 'jumlah_kesalahan' => count($errors)]);
            $retry = ['previous' => $raw, 'errors' => array_slice($errors, 0, 20)];
        }
    }

    private function cacheKey(Prompt $prompt, string $model, array $data): string
    {
        return hash('sha256', json_encode(
            [$prompt->name, $model, $prompt->version, self::canonical($data)],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ));
    }

    /** Urutan kunci objek diseragamkan supaya data yang sama selalu menghasilkan kunci yang sama. */
    private static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::canonical(...), $value);
    }

    /** Jawaban dari cache tetap divalidasi ulang: cache juga tidak dipercaya begitu saja. */
    private function fromCache(string $cacheKey, Prompt $prompt, callable $validate): ?array
    {
        $entry = AiCacheEntry::where('cache_key', $cacheKey)->first();
        if ($entry === null) {
            return null;
        }

        $data = json_decode($entry->response, true);
        if (is_array($data) && $validate($data) === []) {
            return $data;
        }

        Log::warning('Entri cache AI tidak lolos validasi dan dibuang', ['prompt' => $prompt->name]);
        $entry->delete();

        return null;
    }

    private function remember(string $cacheKey, Prompt $prompt, string $model, AiCompletion $completion): void
    {
        AiCacheEntry::updateOrCreate(['cache_key' => $cacheKey], [
            'stage' => $prompt->name,
            'model' => $model,
            'prompt_version' => $prompt->version,
            'response' => json_encode($completion->data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'prompt_tokens' => $completion->promptTokens,
            'completion_tokens' => $completion->completionTokens,
        ]);
    }
}
