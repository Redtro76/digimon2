<?php

namespace App\Filament\Widgets\Concerns;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

trait InteractsWithDashboardDateRange
{
    /**
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    protected function dashboardDateRange(): array
    {
        $startDate = $this->pageFilters['startDate'] ?? null;
        $endDate = $this->pageFilters['endDate'] ?? null;

        $start = filled($startDate)
            ? CarbonImmutable::parse($startDate)->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $end = filled($endDate)
            ? CarbonImmutable::parse($endDate)->endOfDay()
            : now()->endOfMonth()->endOfDay();

        return [$start, $end];
    }
}
