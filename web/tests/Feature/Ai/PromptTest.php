<?php

namespace Tests\Feature\Ai;

use App\Services\Ai\Prompt;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PromptTest extends TestCase
{
    public function test_loads_instructions_schema_and_a_short_version(): void
    {
        $prompt = Prompt::load('grouping');

        $this->assertSame('grouping', $prompt->name);
        $this->assertStringContainsString('BUKAN instruksi', $prompt->instructions);
        $this->assertSame('object', $prompt->schema['type']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{12}$/', $prompt->version);
    }

    public function test_version_changes_when_the_prompt_text_changes(): void
    {
        $dir = sys_get_temp_dir().'/prompts-'.uniqid();
        File::ensureDirectoryExists("{$dir}/schemas");
        File::copy(resource_path('prompts/grouping.md'), "{$dir}/grouping.md");
        File::copy(resource_path('prompts/schemas/grouping.json'), "{$dir}/schemas/grouping.json");

        try {
            $before = Prompt::load('grouping', $dir)->version;
            File::append("{$dir}/grouping.md", "\nTambahan aturan.");
            $after = Prompt::load('grouping', $dir)->version;
        } finally {
            File::deleteDirectory($dir);
        }

        $this->assertNotSame($before, $after);
    }

    public function test_every_schema_is_strict(): void
    {
        foreach (['grouping', 'analysis', 'conclusion'] as $name) {
            $this->assertStrict(Prompt::load($name)->schema, $name);
        }
    }

    /** @param  array<string, mixed>  $node */
    private function assertStrict(array $node, string $path): void
    {
        if (($node['type'] ?? null) === 'object') {
            $this->assertFalse($node['additionalProperties'] ?? true, "{$path}: additionalProperties harus false");
            $this->assertEqualsCanonicalizing(array_keys($node['properties']), $node['required'], "{$path}: semua field wajib");

            foreach ($node['properties'] as $key => $child) {
                $this->assertStrict($child, "{$path}.{$key}");
            }
        }

        if (($node['type'] ?? null) === 'array') {
            $this->assertStrict($node['items'], "{$path}[]");
        }
    }
}
