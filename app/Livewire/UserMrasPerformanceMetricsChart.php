<?php

namespace App\Livewire;

use App\Models\Service;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Filament\Support\RawJs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Enums\ApexChartTypeEnum;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Livewire\Attributes\Locked;

class UserMrasPerformanceMetricsChart extends ApexChartWidget
{
    #[Locked]
    public ?int $userId = null;

    protected static bool $isLazy = false;

    protected static ?string $chartId = 'userMrasPerformanceMetricsChart';

    protected static ?string $heading = 'Performance Metrics';

    protected static ?string $subheading = 'MRAS performance comparison for the selected date range.';

    protected static ?int $contentHeight = 420;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    public function mount(?int $userId = null): void
    {
        abort_unless(Auth::check(), 403);

        $this->userId = $userId ?? Auth::id();

        parent::mount();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        $mras = User::query()->find($this->userId);
        $assignedCount = $this->assignedCustomerCount();
        $calledCount = $this->calledCustomerCount();
        $durations = $this->callDurations();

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
                    'data' => [$calledCount],
                ],
                [
                    'name' => 'Calling Average (seconds)',
                    'data' => [$durations['average']],
                ],
                [
                    'name' => 'Overall Called (seconds)',
                    'data' => [$durations['total']],
                ],
                [
                    'name' => 'Overall Remaining Customer',
                    'data' => [max($assignedCount - $calledCount, 0)],
                ],
            ],
            'xaxis' => [
                'categories' => [$mras?->name ?? 'MRAS'],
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
        }
        JS);
    }

    private function assignedCustomerCount(): int
    {
        [$startDate, $endDate] = $this->dateRange();

        return Service::query()
            ->where('assigned_mras_id', $this->userId)
            ->whereBetween('assigned_date', [$startDate, $endDate])
            ->count();
    }

    private function calledCustomerCount(): int
    {
        [$startDate, $endDate] = $this->dateRange();

        return ServiceCallAttempt::query()
            ->where('mras_user_id', $this->userId)
            ->whereBetween('start_call_date', [$startDate, $endDate])
            ->distinct('service_id')
            ->count('service_id');
    }

    /**
     * @return array{total: int, average: int}
     */
    private function callDurations(): array
    {
        [$startDate, $endDate] = $this->dateRange();

        /** @var Collection<int, ServiceCallAttempt> $attempts */
        $attempts = ServiceCallAttempt::query()
            ->where('mras_user_id', $this->userId)
            ->whereBetween('start_call_date', [$startDate, $endDate])
            ->where(function (Builder $query): void {
                $query->whereNotNull('end_call_date')
                    ->orWhereNotNull('ended_at');
            })
            ->get();

        $total = $attempts->sum(fn (ServiceCallAttempt $attempt): int => $attempt->durationInSeconds());

        return [
            'total' => $total,
            'average' => $attempts->isEmpty() ? 0 : (int) round($total / $attempts->count()),
        ];
    }

    /**
     * @return array<int, \Carbon\CarbonInterface>
     */
    private function dateRange(): array
    {
        return [
            now()->startOfMonth()->startOfDay(),
            now()->endOfMonth()->endOfDay(),
        ];
    }
}
