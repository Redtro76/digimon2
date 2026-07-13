<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardDateRange;
use App\Filament\Widgets\Concerns\ScopesServiceDataToCurrentUser;
use App\Models\ServiceCallAttempt;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Leandrocfe\FilamentApexCharts\Enums\ApexChartTypeEnum;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class CalledCustomersPerDealerChart extends ApexChartWidget
{
    use InteractsWithDashboardDateRange;
    use InteractsWithPageFilters;
    use ScopesServiceDataToCurrentUser;

    protected static bool $isLazy = false;

    protected static ?int $sort = 21;

    protected static ?string $chartId = 'calledCustomersPerDealerChart';

    protected static ?string $heading = 'Per Dealer';

    protected static ?string $subheading = 'Per dealer customer attempts to call.';

    protected static ?int $contentHeight = 320;

    protected int|string|array $columnSpan = [
        'default' => 1,
        'md' => 1,
        'xl' => 1,
    ];

    protected ?string $pollingInterval = null;

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        [$startDate, $endDate] = $this->dashboardDateRange();

        $dealerCounts = $this->scopeServiceCallAttemptQuery(ServiceCallAttempt::query())
            ->join('users', 'users.id', '=', 'service_call_attempts.mras_user_id')
            ->join('dealers', 'dealers.id', '=', 'users.dealer_id')
            ->whereBetween('service_call_attempts.start_call_date', [$startDate, $endDate])
            ->select('dealers.acronym')
            ->selectRaw('COUNT(DISTINCT service_call_attempts.service_id) as aggregate')
            ->groupBy('dealers.id', 'dealers.acronym')
            ->orderByDesc('aggregate')
            ->pluck('aggregate', 'dealers.acronym')
            ->map(fn (mixed $count): int => (int) $count);

        return [
            'chart' => [
                'type' => ApexChartTypeEnum::Bar,
                'height' => 330,
                'toolbar' => [
                    'show' => true,
                ],
            ],
            'series' => [
                [
                    'name' => 'Called Customers',
                    'data' => $dealerCounts->values()->all(),
                ],
            ],
            'xaxis' => [
                'categories' => $dealerCounts->keys()->all(),
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'yaxis' => [
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'plotOptions' => [
                'bar' => [
                    'horizontal' => false,
                    'columnWidth' => '45%',
                    'borderRadius' => 4,
                    'dataLabels' => [
                        'position' => 'center',
                    ],
                ],
            ],
            'dataLabels' => [
                'enabled' => true,
                'style' => [
                    'fontFamily' => 'inherit',
                    'fontSize' => '12px',
                    'fontWeight' => 700,
                    'colors' => ['#111827'],
                ],
                'background' => [
                    'enabled' => true,
                    'borderRadius' => 3,
                    'opacity' => 0.85,
                    'padding' => 3,
                ],
            ],
            'colors' => [
                '#F59E0B',
            ],
        ];
    }
}
