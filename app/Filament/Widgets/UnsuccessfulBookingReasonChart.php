<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardDateRange;
use App\Filament\Widgets\Concerns\ScopesServiceDataToCurrentUser;
use App\Models\ServiceCallAttempt;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Leandrocfe\FilamentApexCharts\Enums\ApexChartTypeEnum;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class UnsuccessfulBookingReasonChart extends ApexChartWidget
{
    use InteractsWithDashboardDateRange;
    use InteractsWithPageFilters;
    use ScopesServiceDataToCurrentUser;

    protected static bool $isLazy = false;

    protected static ?int $sort = 12;

    protected static ?string $chartId = 'unsuccessfulBookingReasonChart';

    protected static ?string $heading = 'Reason For Unsuccessful Booking';

    protected static ?string $subheading = 'Displays the various reasons customers provided when booking, such as early or late schedules, or other timing conflicts.';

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
            ->where('service_call_attempts.call_result', 'successful')
            ->where('categories.name', '!=', 'Booked for Appointment')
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
                '#F59E0B',
                '#F43F5E',
                '#8B5CF6',
                '#0EA5E9',
                '#10B981',
                '#06B6D4',
                '#EF4444',
                '#6366F1',
                '#84CC16',
                '#F97316',
            ],
            'stroke' => [
                'colors' => ['#ffffff'],
            ],
        ];
    }
}
