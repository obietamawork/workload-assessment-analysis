<?php

namespace App\Providers;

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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
