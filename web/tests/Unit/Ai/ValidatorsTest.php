<?php

namespace Tests\Unit\Ai;

use App\Services\Ai\Validation\AnalysisValidator;
use App\Services\Ai\Validation\ConclusionValidator;
use App\Services\Ai\Validation\GroupingValidator;
use PHPUnit\Framework\TestCase;

class ValidatorsTest extends TestCase
{
    private const CODES = ['ACT-0001', 'ACT-0002', 'ACT-0003'];

    /** @return array<string, mixed> */
    private function grouping(array $override = []): array
    {
        return ['groups' => $override ?: [
            ['code' => 'manual_data_entry', 'name' => 'Input data manual', 'description' => 'Mengetik ulang data ke sistem.', 'activity_codes' => ['ACT-0001', 'ACT-0002']],
            ['code' => 'negotiation', 'name' => 'Negosiasi', 'description' => 'Bernegosiasi dengan pihak luar.', 'activity_codes' => ['ACT-0003']],
        ]];
    }

    private function assessment(string $code, string $level = 'high'): array
    {
        return ['activity_code' => $code, 'automation_level' => $level, 'reason' => 'Berulang dan aturannya jelas.', 'recommendation' => 'Gunakan OCR dan integrasi ERP.'];
    }

    /** @return array<string, mixed> */
    private function conclusion(array $override = []): array
    {
        return array_merge([
            'summary' => 'Sebagian besar beban kerja berasal dari input data manual yang berulang dan mudah diotomasi.',
            'priorities' => [['code' => 'ACT-0001', 'reason' => 'Penghematan terbesar dan aturannya jelas.']],
        ], $override);
    }

    public function test_valid_grouping_has_no_errors(): void
    {
        $this->assertSame([], (new GroupingValidator)->validate($this->grouping(), self::CODES));
    }

    public function test_grouping_must_cover_every_activity_exactly_once(): void
    {
        $missing = $this->grouping([
            ['code' => 'manual_data_entry', 'name' => 'Input data', 'description' => 'Mengetik ulang data.', 'activity_codes' => ['ACT-0001', 'ACT-0002']],
        ]);
        $twice = $this->grouping([
            ['code' => 'manual_data_entry', 'name' => 'Input data', 'description' => 'Mengetik ulang data.', 'activity_codes' => ['ACT-0001', 'ACT-0002']],
            ['code' => 'other_work', 'name' => 'Lainnya', 'description' => 'Pekerjaan lain-lain.', 'activity_codes' => ['ACT-0002', 'ACT-0003']],
        ]);
        $unknown = $this->grouping([
            ['code' => 'manual_data_entry', 'name' => 'Input data', 'description' => 'Mengetik ulang data.', 'activity_codes' => ['ACT-0001', 'ACT-0002', 'ACT-0003', 'ACT-9999']],
        ]);

        $this->assertStringContainsString('ACT-0003', implode(' ', (new GroupingValidator)->validate($missing, self::CODES)));
        $this->assertStringContainsString('ACT-0002', implode(' ', (new GroupingValidator)->validate($twice, self::CODES)));
        $this->assertStringContainsString('ACT-9999', implode(' ', (new GroupingValidator)->validate($unknown, self::CODES)));
    }

    public function test_group_codes_must_be_unique_snake_case(): void
    {
        $badFormat = $this->grouping([
            ['code' => 'Manual Data Entry', 'name' => 'Input data', 'description' => 'Mengetik ulang data.', 'activity_codes' => self::CODES],
        ]);
        $duplicate = $this->grouping([
            ['code' => 'data_entry', 'name' => 'Input data', 'description' => 'Mengetik ulang data.', 'activity_codes' => ['ACT-0001']],
            ['code' => 'data_entry', 'name' => 'Input data lain', 'description' => 'Mengetik ulang data lain.', 'activity_codes' => ['ACT-0002', 'ACT-0003']],
        ]);

        $this->assertNotEmpty((new GroupingValidator)->validate($badFormat, self::CODES));
        $this->assertNotEmpty((new GroupingValidator)->validate($duplicate, self::CODES));
        $this->assertNotEmpty((new GroupingValidator)->validate(['kelompok' => []], self::CODES));
    }

    public function test_valid_analysis_has_no_errors(): void
    {
        $json = ['assessments' => [$this->assessment('ACT-0001'), $this->assessment('ACT-0002', 'medium')]];

        $this->assertSame([], (new AnalysisValidator)->validate($json, ['ACT-0001', 'ACT-0002']));
    }

    public function test_analysis_rejects_missing_unknown_and_duplicate_members(): void
    {
        $validator = new AnalysisValidator;

        $this->assertNotEmpty($validator->validate(['assessments' => [$this->assessment('ACT-0001')]], ['ACT-0001', 'ACT-0002']));
        $this->assertNotEmpty($validator->validate(['assessments' => [$this->assessment('ACT-0001'), $this->assessment('ACT-0009')]], ['ACT-0001']));
        $this->assertNotEmpty($validator->validate(['assessments' => [$this->assessment('ACT-0001'), $this->assessment('ACT-0001')]], ['ACT-0001']));
    }

    public function test_analysis_only_allows_three_levels_and_sensible_text(): void
    {
        $validator = new AnalysisValidator;
        $tooShort = $this->assessment('ACT-0001');
        $tooShort['reason'] = 'Mudah';

        $this->assertNotEmpty($validator->validate(['assessments' => [$this->assessment('ACT-0001', 'very_high')]], ['ACT-0001']));
        $this->assertNotEmpty($validator->validate(['assessments' => [$tooShort]], ['ACT-0001']));
    }

    public function test_valid_conclusion_has_no_errors(): void
    {
        $this->assertSame([], (new ConclusionValidator)->validate($this->conclusion(), self::CODES, 3));
    }

    public function test_conclusion_summary_must_not_contain_numbers(): void
    {
        $json = $this->conclusion(['summary' => 'Sekitar 70% pekerjaan bisa diotomasi sehingga hemat 0.5 FTE per tahun bagi tim ini.']);

        $this->assertStringContainsString('angka', implode(' ', (new ConclusionValidator)->validate($json, self::CODES, 3)));
    }

    public function test_conclusion_priorities_use_known_codes_without_duplicates_or_overflow(): void
    {
        $validator = new ConclusionValidator;
        $reason = 'Penghematan terbesar dan aturannya jelas.';

        $unknown = $this->conclusion(['priorities' => [['code' => 'ACT-0999', 'reason' => $reason]]]);
        $duplicate = $this->conclusion(['priorities' => [['code' => 'ACT-0001', 'reason' => $reason], ['code' => 'ACT-0001', 'reason' => $reason]]]);
        $tooMany = $this->conclusion(['priorities' => array_map(fn ($c) => ['code' => $c, 'reason' => $reason], self::CODES)]);
        $empty = $this->conclusion(['priorities' => []]);

        $this->assertNotEmpty($validator->validate($unknown, self::CODES, 3));
        $this->assertNotEmpty($validator->validate($duplicate, self::CODES, 3));
        $this->assertNotEmpty($validator->validate($tooMany, self::CODES, 2));
        $this->assertNotEmpty($validator->validate($empty, self::CODES, 3));
    }
}
