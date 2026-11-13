<?php

namespace Tests\Unit;

use App\Enums\Frequency;
use App\Services\Workload\FteCalculator;
use PHPUnit\Framework\TestCase;

class FteCalculatorTest extends TestCase
{
    private FteCalculator $calc;

    protected function setUp(): void
    {
        $this->calc = new FteCalculator(480, 250, 50, 12);
    }

    public function test_effective_minutes_per_year_is_120000(): void
    {
        $this->assertSame(120000, $this->calc->effectiveMinutesPerYear());
    }

    public function test_full_day_every_work_day_is_exactly_one_fte(): void
    {
        $this->assertSame(1.0, $this->calc->fte($this->calc->annualMinutes(Frequency::Daily, 1, 480)));
    }

    public function test_daily_activity_matches_the_example_in_the_brief(): void
    {
        $minutes = $this->calc->annualMinutes(Frequency::Daily, 7, 10);

        $this->assertSame(17500, $minutes);
        $this->assertSame('0.1458', number_format($this->calc->fte($minutes), 4, '.', ''));
    }

    public function test_weekly_uses_fifty_weeks(): void
    {
        $minutes = $this->calc->annualMinutes(Frequency::Weekly, 2, 180);

        $this->assertSame(18000, $minutes);
        $this->assertSame('0.1500', number_format($this->calc->fte($minutes), 4, '.', ''));
    }

    public function test_monthly_uses_twelve_months(): void
    {
        $minutes = $this->calc->annualMinutes(Frequency::Monthly, 4, 900);

        $this->assertSame(43200, $minutes);
        $this->assertSame('0.3600', number_format($this->calc->fte($minutes), 4, '.', ''));
    }

    public function test_assumptions_are_configurable(): void
    {
        $calc = new FteCalculator(420, 240, 48, 12);

        $this->assertSame(100800, $calc->effectiveMinutesPerYear());
        $this->assertSame(14400, $calc->annualMinutes(Frequency::Daily, 1, 60));
    }

    public function test_frequency_labels_are_indonesian(): void
    {
        $this->assertSame('Harian', Frequency::Daily->label());
        $this->assertSame('Mingguan', Frequency::Weekly->label());
        $this->assertSame('Bulanan', Frequency::Monthly->label());
    }
}
