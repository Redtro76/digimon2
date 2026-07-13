<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardDateRange;
use App\Filament\Widgets\Concerns\ScopesServiceDataToCurrentUser;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Leandrocfe\FilamentApexCharts\Enums\ApexChartTypeEnum;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class MrasMonthlyCallsChart extends ApexChartWidget
{
    use InteractsWithDashboardDateRange;
    use InteractsWithPageFilters;
    use ScopesServiceDataToCurrentUser;

    protected static bool $isLazy = false;

    protected static ?int $sort = 20;

    protected static ?string $chartId = 'mrasMonthlyCallsChart';

    protected static ?string $subheading = 'Daily call activity for the selected month, showing total MRAS calls per day.';

    protected static ?int $contentHeight = 360;

    protected int|string|array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 2,
    ];

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return (bool) $user?->hasAnyRole(['Manager', 'Super Admin']);
    }

    protected function getHeading(): null|string|Htmlable|View
    {
        [$startDate, $endDate] = $this->dashboardDateRange();

        if ($startDate->isSameMonth($endDate)) {
            return 'MRAS Calls - '.$startDate->format('F Y');
        }

        return 'MRAS Calls - '.$startDate->format('M j, Y').' to '.$endDate->format('M j, Y');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        [$startDate, $endDate] = $this->dashboardDateRange();
        $mrasUsers = $this->getMrasUsers();
        $dailyCounts = $this->getDailyCallCounts($mrasUsers->pluck('id'), $startDate, $endDate);
        $dates = $this->datesBetween($startDate, $endDate);

        return [
            'chart' => [
                    'type' => ApexChartTypeEnum::Line,
                    'height' => 360,
                'toolbar' => [
                    'show' => false,
                ],
                'zoom' => [
                    'enabled' => false,
                ],
            ],
            'series' => $mrasUsers
                ->map(fn (User $mras): array => [
                    'name' => $mras->name,
                    'data' => $this->dailySeries($dailyCounts, $mras->getKey(), $dates),
                ])
                ->values()
                ->all(),
            'xaxis' => [
                'categories' => $this->dayLabels($dates),
                'labels' => [
                    'rotate' => -45,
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
            'stroke' => [
                'curve' => 'smooth',
                'width' => 3,
            ],
            'markers' => [
                'size' => 4,
                'strokeWidth' => 2,
                'hover' => [
                    'size' => 6,
                ],
            ],
            'dataLabels' => [
                'enabled' => false,
            ],
            'legend' => [
                'position' => 'bottom',
                'fontFamily' => 'inherit',
            ],
            'colors' => [
                '#2563EB',
                '#F59E0B',
                '#10B981',
                '#F43F5E',
                '#8B5CF6',
                '#06B6D4',
            ],
        ];
    }

    /**
     * @return Collection<int, User>
     */
    private function getMrasUsers(): Collection
    {
        return User::query()
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'Mras'))
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  Collection<int, int>  $mrasIds
     * @return Collection<int, Collection<int, int>>
     */
    private function getDailyCallCounts(Collection $mrasIds, CarbonInterface $startDate, CarbonInterface $endDate): Collection
    {
        return $this->scopeServiceCallAttemptQuery(ServiceCallAttempt::query())
            ->whereIn('mras_user_id', $mrasIds)
            ->whereBetween('start_call_date', [
                $startDate,
                $endDate,
            ])
            ->get(['mras_user_id', 'start_call_date'])
            ->groupBy('mras_user_id')
            ->map(fn (Collection $attempts): Collection => $attempts
                ->groupBy(fn (ServiceCallAttempt $attempt): string => $attempt->start_call_date->toDateString())
                ->map(fn (Collection $dayAttempts): int => $dayAttempts->count()));
    }

    /**
     * @param  Collection<int, Collection<int, int>>  $dailyCounts
     * @param  array<int, CarbonInterface>  $dates
     * @return array<int, int>
     */
    private function dailySeries(Collection $dailyCounts, int $mrasId, array $dates): array
    {
        $mrasCounts = $dailyCounts->get($mrasId, collect());

        return collect($dates)
            ->map(fn (CarbonInterface $date): int => $mrasCounts->get($date->toDateString(), 0))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, CarbonInterface>  $dates
     * @return array<int, string>
     */
    private function dayLabels(array $dates): array
    {
        return collect($dates)
            ->map(fn (CarbonInterface $date): string => 'Day '.$date->day)
            ->all();
    }

    /**
     * @return array<int, CarbonInterface>
     */
    private function datesBetween(CarbonInterface $startDate, CarbonInterface $endDate): array
    {
        $dates = [];
        $date = Carbon::parse($startDate)->startOfDay();
        $lastDate = Carbon::parse($endDate)->startOfDay();

        while ($date->lte($lastDate)) {
            $dates[] = $date->copy();
            $date->addDay();
        }

        return $dates;
    }
}
