<?php

namespace App\Providers;

use App\Services\Import\WorkloadSheetValidator;
use App\Services\Import\XlsxReader;
use App\Services\Workload\FteCalculator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FteCalculator::class, fn () => new FteCalculator(
            (int) config('workload.minutes_per_day'),
            (int) config('workload.work_days_per_year'),
            (int) config('workload.work_weeks_per_year'),
            (int) config('workload.months_per_year'),
        ));

        $this->app->bind(XlsxReader::class, fn () => new XlsxReader(
            (int) config('workload.import.max_rows'),
        ));

        $this->app->bind(WorkloadSheetValidator::class, fn () => new WorkloadSheetValidator(
            (int) config('workload.import.max_rows'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
