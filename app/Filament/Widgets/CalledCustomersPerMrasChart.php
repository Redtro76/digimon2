<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardDateRange;
use App\Filament\Widgets\Concerns\ScopesServiceDataToCurrentUser;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;
use Leandrocfe\FilamentApexCharts\Enums\ApexChartTypeEnum;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class CalledCustomersPerMrasChart extends ApexChartWidget
{
    use InteractsWithDashboardDateRange;
    use InteractsWithPageFilters;
    use ScopesServiceDataToCurrentUser;

    protected static bool $isLazy = false;

    protected static ?int $sort = 30;

    protected static ?string $chartId = 'calledCustomersPerMrasChart';

    protected static ?string $heading = 'Per MRAS';

    protected static ?string $subheading = 'Overview of customer call activities handled by MRAS representatives for service reminders and booking follow-ups.';

    protected static ?int $contentHeight = 280;

    protected int|string|array $columnSpan = [
        'default' => 1,
        'md' => 1,
        'xl' => 1,
    ];

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return (bool) $user?->hasAnyRole(['Manager', 'Super Admin']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        [$startDate, $endDate] = $this->dashboardDateRange();

        $calledCounts = $this->scopeServiceCallAttemptQuery(ServiceCallAttempt::query())
            ->join('users', 'users.id', '=', 'service_call_attempts.mras_user_id')
            ->whereHas('mrasUser.roles', fn (Builder $query): Builder => $query->where('name', 'Mras'))
            ->whereBetween('service_call_attempts.start_call_date', [$startDate, $endDate])
            ->select('users.name')
            ->selectRaw('COUNT(DISTINCT service_call_attempts.service_id) as aggregate')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('aggregate')
            ->pluck('aggregate', 'users.name')
            ->map(fn (mixed $count): int => (int) $count);

        return [
            'chart' => [
                'type' => ApexChartTypeEnum::Donut,
                'height' => 300,
                'toolbar' => [
                    'show' => false,
                ],
            ],
            'series' => $calledCounts->values()->all(),
            'labels' => $calledCounts->keys()->all(),
            'legend' => [
                'position' => 'right',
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
                '#10B981',
                '#F59E0B',
                '#F43F5E',
                '#8B5CF6',
                '#06B6D4',
            ],
            'stroke' => [
                'colors' => ['#ffffff'],
            ],
        ];
    }
}
