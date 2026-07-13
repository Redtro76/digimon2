<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardDateRange;
use App\Filament\Widgets\Concerns\ScopesServiceDataToCurrentUser;
use App\Models\ServiceCallAttempt;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Leandrocfe\FilamentApexCharts\Enums\ApexChartTypeEnum;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class UnsuccessfulCallReasonChart extends ApexChartWidget
{
    use InteractsWithDashboardDateRange;
    use InteractsWithPageFilters;
    use ScopesServiceDataToCurrentUser;

    protected static bool $isLazy = false;

    protected static ?int $sort = 11;

    protected static ?string $chartId = 'unsuccessfulCallReasonChart';

    protected static ?string $heading = 'Reason for Unsuccessful Call';

    protected static ?string $subheading = 'Displays the different reasons why calls were unsuccessful, such as busy lines, unreachable numbers, or no response.';

    protected static ?int $contentHeight = 280;

    protected ?string $pollingInterval = null;

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        [$startDate, $endDate] = $this->dashboardDateRange();

        $reasonCounts = $this->scopeServiceCallAttemptQuery(ServiceCallAttempt::query())
            ->join('categories', 'categories.id', '=', 'service_call_attempts.category_id')
            ->where('service_call_attempts.call_result', 'unsuccessful')
            ->whereBetween('service_call_attempts.start_call_date', [$startDate, $endDate])
            ->select('categories.name')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('aggregate')
            ->pluck('aggregate', 'categories.name')
            ->map(fn (mixed $count): int => (int) $count);

        return [
            'chart' => [
                'type' => ApexChartTypeEnum::Pie,
                'height' => 300,
                'toolbar' => [
                    'show' => false,
                ],
            ],
            'series' => $reasonCounts->values()->all(),
            'labels' => $reasonCounts->keys()->all(),
            'legend' => [
                'position' => 'bottom',
                'fontFamily' => 'inherit',
            ],
            'dataLabels' => [
                'enabled' => true,
                'dropShadow' => [
                    'enabled' => true,
                ],
            ],
            'colors' => [
                '#0EA5E9',
                '#F43F5E',
                '#8B5CF6',
                '#F59E0B',
                '#10B981',
            ],
            'stroke' => [
                'colors' => ['#ffffff'],
            ],
        ];
    }
}
