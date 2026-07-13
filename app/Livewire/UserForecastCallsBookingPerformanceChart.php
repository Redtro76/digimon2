<?php

namespace App\Livewire;

use App\Models\Service;
use App\Models\ServiceCallAttempt;
use Illuminate\Support\Facades\Auth;
use Leandrocfe\FilamentApexCharts\Enums\ApexChartTypeEnum;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Livewire\Attributes\Locked;

class UserForecastCallsBookingPerformanceChart extends ApexChartWidget
{
    #[Locked]
    public ?int $userId = null;

    private const string DlrSapSource = 'DLR SAP (TMP GENERATED)';

    private const string DealerInternalSource = 'Dealer Internal Forecast';

    private const string BookedCategory = 'Booked for Appointment';

    protected static bool $isLazy = false;

    protected static ?string $chartId = 'userForecastCallsBookingPerformanceChart';

    protected static ?string $heading = 'Forecast, Calls, and Booking Performance';

    protected static ?string $subheading = 'Compares generated forecast, call attempts, successful calls, and booking outcomes for the selected date range.';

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
        $metrics = $this->metrics();

        return [
            'chart' => [
                'type' => ApexChartTypeEnum::Bar,
                'height' => 420,
                'stacked' => true,
                'toolbar' => [
                    'show' => true,
                ],
            ],
            'series' => $this->series($metrics),
            'xaxis' => [
                'categories' => [
                    'General Forecast',
                    'MRS Target',
                    'Call Attempt',
                    'Successful Calls',
                    'MRS Booked',
                    'MRS Show-Up',
                ],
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
                    'columnWidth' => '35%',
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
                'position' => 'right',
                'fontFamily' => 'inherit',
            ],
            'colors' => [
                '#8B5CF6',
                '#0EA5E9',
                '#C45100',
                '#2563EB',
                '#06B6D4',
                '#6B7280',
                '#EC4899',
                '#0D9488',
                '#84CC16',
                '#7DD3FC',
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function metrics(): array
    {
        [$startDate, $endDate] = $this->dateRange();

        $forecastQuery = Service::query()
            ->where('assigned_mras_id', $this->userId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('source');

        $dlrSapForecast = (clone $forecastQuery)
            ->where('source', 'like', '%DLR SAP%')
            ->count();
        $dealerInternalForecast = (clone $forecastQuery)
            ->where('source', 'like', '%Dealer Internal Forecast%')
            ->count();
        $mrsTarget = $dlrSapForecast + $dealerInternalForecast;

        $calledAttempt = ServiceCallAttempt::query()
            ->where('mras_user_id', $this->userId)
            ->whereBetween('start_call_date', [$startDate, $endDate])
            ->distinct('service_id')
            ->count('service_id');

        $successfulCalled = ServiceCallAttempt::query()
            ->where('mras_user_id', $this->userId)
            ->whereBetween('start_call_date', [$startDate, $endDate])
            ->where('call_result', 'successful')
            ->distinct('service_id')
            ->count('service_id');

        $unsuccessfulCalled = ServiceCallAttempt::query()
            ->where('mras_user_id', $this->userId)
            ->whereBetween('start_call_date', [$startDate, $endDate])
            ->where('call_result', 'unsuccessful')
            ->distinct('service_id')
            ->count('service_id');

        $bookedForAppointment = ServiceCallAttempt::query()
            ->join('categories', 'categories.id', '=', 'service_call_attempts.category_id')
            ->where('service_call_attempts.mras_user_id', $this->userId)
            ->whereBetween('service_call_attempts.start_call_date', [$startDate, $endDate])
            ->where('service_call_attempts.call_result', 'successful')
            ->where('categories.name', self::BookedCategory)
            ->distinct('service_call_attempts.service_id')
            ->count('service_call_attempts.service_id');

        $unsuccessfulAppointment = ServiceCallAttempt::query()
            ->join('categories', 'categories.id', '=', 'service_call_attempts.category_id')
            ->where('service_call_attempts.mras_user_id', $this->userId)
            ->whereBetween('service_call_attempts.start_call_date', [$startDate, $endDate])
            ->where('service_call_attempts.call_result', 'successful')
            ->where('categories.name', '!=', self::BookedCategory)
            ->distinct('service_call_attempts.service_id')
            ->count('service_call_attempts.service_id');

        $mrasShowUp = Service::query()
            ->where('assigned_mras_id', $this->userId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('forecast_status', 'arrived')
            ->count();

        return [
            'dlrSapForecast' => $dlrSapForecast,
            'dealerInternalForecast' => $dealerInternalForecast,
            'mrsTarget' => $mrsTarget,
            'calledAttempt' => $calledAttempt,
            'targetRemaining' => max($mrsTarget - $calledAttempt, 0),
            'successfulCalled' => $successfulCalled,
            'unsuccessfulCalled' => $unsuccessfulCalled,
            'bookedForAppointment' => $bookedForAppointment,
            'unsuccessfulAppointment' => $unsuccessfulAppointment,
            'mrasShowUp' => $mrasShowUp,
        ];
    }

    /**
     * @param  array<string, int>  $metrics
     * @return array<int, array{name: string, data: array<int, int>}>
     */
    private function series(array $metrics): array
    {
        return [
            [
                'name' => self::DlrSapSource,
                'data' => [$metrics['dlrSapForecast'], 0, 0, 0, 0, 0],
            ],
            [
                'name' => self::DealerInternalSource,
                'data' => [$metrics['dealerInternalForecast'], 0, 0, 0, 0, 0],
            ],
            [
                'name' => 'MRS Target',
                'data' => [0, $metrics['mrsTarget'], 0, 0, 0, 0],
            ],
            [
                'name' => 'Called Attempt',
                'data' => [0, 0, $metrics['calledAttempt'], 0, 0, 0],
            ],
            [
                'name' => 'Target Remaining',
                'data' => [0, 0, $metrics['targetRemaining'], 0, 0, 0],
            ],
            [
                'name' => 'Customer Successfully Called',
                'data' => [0, 0, 0, $metrics['successfulCalled'], 0, 0],
            ],
            [
                'name' => 'Customer Unsuccessful Called',
                'data' => [0, 0, 0, $metrics['unsuccessfulCalled'], 0, 0],
            ],
            [
                'name' => 'Booked for Appointment',
                'data' => [0, 0, 0, 0, $metrics['bookedForAppointment'], 0],
            ],
            [
                'name' => 'Unsuccessful Appointment',
                'data' => [0, 0, 0, 0, $metrics['unsuccessfulAppointment'], 0],
            ],
            [
                'name' => 'MRS Show-Up',
                'data' => [0, 0, 0, 0, 0, $metrics['mrasShowUp']],
            ],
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
