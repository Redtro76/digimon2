<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardDateRange;
use App\Filament\Widgets\Concerns\ScopesServiceDataToCurrentUser;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Leandrocfe\FilamentApexCharts\Enums\ApexChartTypeEnum;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class MrasServicePerformanceChart extends ApexChartWidget
{
    use InteractsWithDashboardDateRange;
    use InteractsWithPageFilters;
    use ScopesServiceDataToCurrentUser;

    protected static bool $isLazy = false;

    protected static ?int $sort = 31;

    protected static ?string $chartId = 'mrasServicePerformanceChart';

    protected static ?string $heading = 'Per MRAS Called Statistics & Assigned';

    protected static ?string $subheading = 'Displays the number of calls made per MRAS and the total customers assigned to each.';

    protected static ?int $contentHeight = 420;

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

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        $mrasUsers = $this->getMrasUsers();
        $mrasIds = $mrasUsers->pluck('id');
        $assignedCounts = $this->getAssignedCustomerCounts($mrasIds);
        $calledCounts = $this->getCalledCustomerCounts($mrasIds);

        return [
            'chart' => [
                'type' => ApexChartTypeEnum::Bar,
                'height' => 420,
                'stacked' => true,
                'toolbar' => [
                    'show' => true,
                ],
            ],
            'series' => [
                [
                    'name' => 'Called Customer',
                    'data' => $this->metricData($mrasUsers, $calledCounts),
                ],
                [
                    'name' => 'Assigned',
                    'data' => $this->metricData($mrasUsers, $assignedCounts),
                ],
            ],
            'xaxis' => [
                'categories' => $this->mrasLabels($mrasUsers, $assignedCounts, $calledCounts),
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
                    'columnWidth' => '65%',
                    'borderRadius' => 4,
                    'dataLabels' => [
                        'position' => 'top',
                    ],
                ],
            ],
            'dataLabels' => [
                'enabled' => true,
                'style' => [
                    'fontFamily' => 'inherit',
                    'fontSize' => '12px',
                    'fontWeight' => 600,
                    'colors' => ['#111827'],
                ],
                'background' => [
                    'enabled' => true,
                    'borderRadius' => 3,
                    'opacity' => 0.75,
                    'padding' => 3,
                ],
            ],
            'legend' => [
                'position' => 'bottom',
                'fontFamily' => 'inherit',
            ],
            'colors' => [
                '#8B5CF6',
                '#10B981',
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
     * @return Collection<int, int>
     */
    private function getAssignedCustomerCounts(Collection $mrasIds): Collection
    {
        [$startDate, $endDate] = $this->dashboardDateRange();

        return $this->visibleServiceQuery()
            ->whereIn('assigned_mras_id', $mrasIds)
            ->whereBetween('assigned_date', [$startDate, $endDate])
            ->select('assigned_mras_id')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('assigned_mras_id')
            ->pluck('aggregate', 'assigned_mras_id')
            ->map(fn (mixed $count): int => (int) $count);
    }

    /**
     * @param  Collection<int, int>  $mrasIds
     * @return Collection<int, int>
     */
    private function getCalledCustomerCounts(Collection $mrasIds): Collection
    {
        [$startDate, $endDate] = $this->dashboardDateRange();

        return $this->scopeServiceCallAttemptQuery(ServiceCallAttempt::query())
            ->whereIn('mras_user_id', $mrasIds)
            ->whereBetween('start_call_date', [$startDate, $endDate])
            ->select('mras_user_id')
            ->selectRaw('COUNT(DISTINCT service_id) as aggregate')
            ->groupBy('mras_user_id')
            ->pluck('aggregate', 'mras_user_id')
            ->map(fn (mixed $count): int => (int) $count);
    }

    /**
     * @param  Collection<int, User>  $mrasUsers
     * @param  Collection<int, int>  $metrics
     * @return array<int, int>
     */
    private function metricData(Collection $mrasUsers, Collection $metrics): array
    {
        return $mrasUsers
            ->map(fn (User $mras): int => $metrics->get($mras->getKey(), 0))
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, User>  $mrasUsers
     * @param  Collection<int, int>  $assignedCounts
     * @param  Collection<int, int>  $calledCounts
     * @return array<int, string>
     */
    private function mrasLabels(Collection $mrasUsers, Collection $assignedCounts, Collection $calledCounts): array
    {
        return $mrasUsers
            ->map(function (User $mras) use ($assignedCounts, $calledCounts): string {
                $assignedCount = $assignedCounts->get($mras->getKey(), 0);
                $calledCount = $calledCounts->get($mras->getKey(), 0);
                $percentage = $assignedCount > 0
                    ? round(($calledCount / $assignedCount) * 100, 1)
                    : 0;

                return "{$mras->name} ({$percentage}%)";
            })
            ->values()
            ->all();
    }
}
