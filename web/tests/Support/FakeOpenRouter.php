<?php

namespace Tests\Support;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Support\Facades\Http;

/** Bentuk jawaban OpenRouter palsu untuk tes. Tes tidak pernah memanggil API sungguhan. */
final class FakeOpenRouter
{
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
