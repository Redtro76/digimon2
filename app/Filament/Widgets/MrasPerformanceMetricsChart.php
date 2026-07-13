<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithDashboardDateRange;
use App\Filament\Widgets\Concerns\ScopesServiceDataToCurrentUser;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Filament\Support\RawJs;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Leandrocfe\FilamentApexCharts\Enums\ApexChartTypeEnum;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class MrasPerformanceMetricsChart extends ApexChartWidget
{
    use InteractsWithDashboardDateRange;
    use InteractsWithPageFilters;
    use ScopesServiceDataToCurrentUser;

    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    protected static ?string $chartId = 'mrasPerformanceMetricsChart';

    protected static ?string $heading = 'Performance Metrics';

    protected static ?string $subheading = 'MRAS performance comparison for the selected date range.';

    protected static ?int $contentHeight = 420;

    protected int|string|array $columnSpan = 'full';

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
        $durations = $this->getCallDurations($mrasIds);

        return [
            'chart' => [
                'type' => ApexChartTypeEnum::Bar,
                'height' => 420,
                'toolbar' => [
                    'show' => false,
                ],
            ],
            'series' => [
                [
                    'name' => 'Called Customer',
                    'data' => $this->metricData($mrasUsers, $calledCounts),
                ],
                [
                    'name' => 'Calling Average (seconds)',
                    'data' => $this->metricData($mrasUsers, $durations['averages']),
                ],
                [
                    'name' => 'Overall Called (seconds)',
                    'data' => $this->metricData($mrasUsers, $durations['totals']),
                ],
                [
                    'name' => 'Overall Remaining Customer',
                    'data' => $this->remainingCustomerData($mrasUsers, $assignedCounts, $calledCounts),
                ],
            ],
            'xaxis' => [
                'categories' => $mrasUsers->pluck('name')->values()->all(),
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
                        'position' => 'center',
                    ],
                ],
            ],
            'dataLabels' => [
                'enabled' => true,
                'style' => [
                    'fontFamily' => 'inherit',
                    'fontSize' => '12px',
                    'fontWeight' => 600,
                    'colors' => ['#ffffff'],
                ],
            ],
            'legend' => [
                'position' => 'bottom',
                'fontFamily' => 'inherit',
            ],
            'colors' => [
                '#10B981',
                '#F59E0B',
                '#3B82F6',
                '#EF4444',
            ],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
        {
            dataLabels: {
                formatter: function (val, opt) {
                    return Math.round(val)
                },
            },
            tooltip: {
                y: {
                    formatter: function (val, opt) {
                        const formatDuration = function (value) {
                            const seconds = Math.max(0, Math.round(Number(value) || 0))
                            const hours = Math.floor(seconds / 3600)
                            const minutes = Math.floor((seconds % 3600) / 60)
                            const remainingSeconds = seconds % 60
                            const parts = []

                            if (hours > 0) {
                                parts.push(`${hours}h`)
                            }

                            if (minutes > 0) {
                                parts.push(`${minutes}m`)
                            }

                            if (remainingSeconds > 0 || parts.length === 0) {
                                parts.push(`${remainingSeconds}s`)
                            }

                            return parts.join(' ')
                        }

                        const formatCustomers = function (value) {
                            const count = Math.round(Number(value) || 0)

                            return `${count} ${count === 1 ? 'customer' : 'customers'}`
                        }

                        if ([1, 2].includes(opt.seriesIndex)) {
                            return formatDuration(val)
                        }

                        if (opt.seriesIndex === 3) {
                            return formatCustomers(val)
                        }

                        return Math.round(val)
                    },
                },
            },
        }
        JS);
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
     * @param  Collection<int, int>  $mrasIds
     * @return array{totals: Collection<int, int>, averages: Collection<int, int>}
     */
    private function getCallDurations(Collection $mrasIds): array
    {
        [$startDate, $endDate] = $this->dashboardDateRange();

        $attempts = $this->scopeServiceCallAttemptQuery(ServiceCallAttempt::query())
            ->whereIn('mras_user_id', $mrasIds)
            ->whereBetween('start_call_date', [$startDate, $endDate])
            ->where(function (Builder $query): void {
                $query->whereNotNull('end_call_date')
                    ->orWhereNotNull('ended_at');
            })
            ->get()
            ->groupBy('mras_user_id');

        $totals = $attempts->map(fn (Collection $attempts): int => $attempts->sum(
            fn (ServiceCallAttempt $attempt): int => $attempt->durationInSeconds(),
        ));

        $averages = $attempts->map(fn (Collection $attempts): int => (int) round(
            $attempts->average(fn (ServiceCallAttempt $attempt): int => $attempt->durationInSeconds()) ?? 0,
        ));

        return [
            'totals' => $totals,
            'averages' => $averages,
        ];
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
     * @return array<int, int>
     */
    private function remainingCustomerData(Collection $mrasUsers, Collection $assignedCounts, Collection $calledCounts): array
    {
        return $mrasUsers
            ->map(function (User $mras) use ($assignedCounts, $calledCounts): int {
                $assignedCount = $assignedCounts->get($mras->getKey(), 0);
                $calledCount = $calledCounts->get($mras->getKey(), 0);

                return max($assignedCount - $calledCount, 0);
            })
            ->values()
            ->all();
    }
}
