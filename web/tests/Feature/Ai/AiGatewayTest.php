<?php

namespace Tests\Feature\Ai;

use App\Models\AiCacheEntry;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Exceptions\AiCallFailedException;
use App\Services\Ai\Prompt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\FakeOpenRouter;
use Tests\TestCase;

class AiGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.openrouter.api_key' => 'sk-or-v1-kunci-tes', 'ai.simulate_failure_rate' => 0]);
        Http::preventStrayRequests();
        Sleep::fake();
    }

    private function request(array $data = ['x' => 1], ?array $hints = null): mixed
    {
        $validate = fn (array $json) => ($json['ok'] ?? null) === true ? [] : ['field ok harus bernilai true'];

        return app(AiGateway::class)->request(Prompt::load('analysis'), $data, $validate, $hints);
    }

    public function test_the_second_identical_request_comes_from_the_cache(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::reply(['ok' => true])]);

        $first = $this->request();
        $second = $this->request();

        $this->assertSame(['api', 1], [$first->source, $first->apiCalls]);
        $this->assertSame(['cache', 0], [$second->source, $second->apiCalls]);
        $this->assertSame(['ok' => true], $second->data);
        Http::assertSentCount(1);
        $this->assertDatabaseCount('ai_cache', 1);
    }

    public function test_different_data_misses_the_cache_but_hints_do_not(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::reply(['ok' => true])]);

        $this->request(['x' => 1], ['suggested_codes' => ['a']]);
        $this->request(['x' => 1], ['suggested_codes' => ['b']]);
        $this->request(['x' => 2]);

        Http::assertSentCount(2);
    }

    public function test_a_temporary_error_is_retried_after_a_pause(): void
    {
        Http::fake(['openrouter.ai/*' => Http::sequence()
            ->pushStatus(503)
            ->push(FakeOpenRouter::body(['ok' => true]), 200)]);

        $result = $this->request();

        $this->assertSame(['api', 2], [$result->source, $result->apiCalls]);
        Sleep::assertSequence([Sleep::for(10)->seconds()]);
    }

    public function test_retry_after_from_the_server_is_respected(): void
    {
        Http::fake(['openrouter.ai/*' => Http::sequence()
            ->push('', 429, ['Retry-After' => '7'])
            ->push(FakeOpenRouter::body(['ok' => true]), 200)]);

        $this->request();

        Sleep::assertSequence([Sleep::for(7)->seconds()]);
    }

    public function test_gives_up_after_three_retries_and_caches_nothing(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response('', 503)]);

        try {
            $this->request();
            $this->fail('harus menyerah setelah 4 percobaan');
        } catch (AiCallFailedException $e) {
            $this->assertSame(4, $e->apiCalls);
        }

        Http::assertSentCount(4);
        Sleep::assertSequence([Sleep::for(10)->seconds(), Sleep::for(30)->seconds(), Sleep::for(60)->seconds()]);
        $this->assertDatabaseCount('ai_cache', 0);
    }

    public function test_a_permanent_error_is_not_retried(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response(['error' => ['message' => 'No credits']], 402)]);

        try {
            $this->request();
            $this->fail('402 harus langsung gagal');
        } catch (AiCallFailedException $e) {
            $this->assertStringContainsString('402', $e->getMessage());
        }

        Http::assertSentCount(1);
        Sleep::assertNeverSlept();
    }

    public function test_an_invalid_answer_is_re_asked_with_the_list_of_mistakes(): void
    {
        Http::fake(['openrouter.ai/*' => Http::sequence()
            ->push(FakeOpenRouter::body(['ok' => false]), 200)
            ->push(FakeOpenRouter::body(['ok' => true]), 200)]);

        $result = $this->request();

        $this->assertSame(['api', 2], [$result->source, $result->apiCalls]);
        $retry = Http::recorded()[1][0]->data()['messages'];
        $this->assertSame('assistant', $retry[2]['role']);
        $this->assertStringContainsString('field ok harus bernilai true', $retry[3]['content']);
        $this->assertSame(['ok' => true], json_decode(AiCacheEntry::sole()->response, true));
    }

    public function test_three_invalid_answers_fail_and_cache_nothing(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::reply(['ok' => false])]);

        $this->expectException(AiCallFailedException::class);

        try {
            $this->request();
        } finally {
            Http::assertSentCount(3);
            $this->assertDatabaseCount('ai_cache', 0);
        }
    }

    public function test_a_tampered_cache_entry_is_not_trusted(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::reply(['ok' => true])]);
        $this->request();
        AiCacheEntry::query()->update(['response' => json_encode(['ok' => false])]);

        $result = $this->request();

        $this->assertSame('api', $result->source);
        Http::assertSentCount(2);
    }

    public function test_simulated_failures_are_retried_and_not_counted_as_api_calls(): void
    {
        config(['ai.simulate_failure_rate' => 1.0]);
        Http::fake();

        try {
            $this->request();
            $this->fail('simulasi 100% harus gagal');
        } catch (AiCallFailedException $e) {
            $this->assertSame(0, $e->apiCalls);
        }

        Http::assertNothingSent();
        Sleep::assertSleptTimes(3);
    }
}
