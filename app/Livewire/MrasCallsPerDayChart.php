<?php

namespace App\Livewire;

use App\Models\ServiceCallAttempt;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class MrasCallsPerDayChart extends Component
{
    #[Locked]
    public ?int $userId = null;

    #[Locked]
    public string $month;

    public function mount(?int $userId = null, ?string $month = null): void
    {
        abort_unless(Auth::check(), 403);

        $this->userId = $userId ?? Auth::id();
        $this->month = $month ?? now()->format('Y-m');
    }

    public function render(): View
    {
        abort_unless(Auth::check(), 403);

        $user = User::query()->findOrFail($this->userId);

        $isMras = $user->hasRole('Mras');

        return view('livewire.mras-calls-per-day-chart', [
            'isMras' => $isMras,
            'chart' => $isMras ? $this->chartData($user->getFilamentName()) : null,
        ]);
    }

    /**
     * @return array{
     *     monthLabel: string,
     *     labels: array<int, string>,
     *     values: array<int, int>,
     *     pointData: array<int, array{x: float, y: float, label: string, value: int}>,
     *     points: string,
     *     path: string,
     *     yAxis: array<int, array{label: string, y: float}>,
     *     seriesLabel: string,
     *     chartWidth: int,
     *     chartHeight: int,
     *     plotLeft: int,
     *     plotRight: int,
     *     plotTop: int,
     *     plotBottom: int,
     *     totalCalls: int,
     *     peakCalls: int
     * }
     */
    public function chartData(?string $seriesLabel = null): array
    {
        $monthStart = Carbon::createFromFormat('Y-m', $this->month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $countsByDate = ServiceCallAttempt::query()
            ->where('mras_user_id', $this->userId)
            ->whereBetween('start_call_date', [
                $monthStart->copy()->startOfDay(),
                $monthEnd->copy()->endOfDay(),
            ])
            ->get(['start_call_date'])
            ->groupBy(fn (ServiceCallAttempt $attempt): string => $attempt->start_call_date->toDateString())
            ->map(fn ($attempts): int => $attempts->count());

        $labels = [];
        $values = [];

        foreach (range(1, $monthStart->daysInMonth) as $day) {
            $date = $monthStart->copy()->day($day);

            $labels[] = 'Day '.$day;
            $values[] = $countsByDate->get($date->toDateString(), 0);
        }

        return $this->buildChartPayload($monthStart, $labels, $values, $seriesLabel ?? 'MRAS');
    }

    /**
     * @param  array<int, string>  $labels
     * @param  array<int, int>  $values
     * @return array{
     *     monthLabel: string,
     *     labels: array<int, string>,
     *     values: array<int, int>,
     *     pointData: array<int, array{x: float, y: float, label: string, value: int}>,
     *     points: string,
     *     path: string,
     *     yAxis: array<int, array{label: string, y: float}>,
     *     seriesLabel: string,
     *     chartWidth: int,
     *     chartHeight: int,
     *     plotLeft: int,
     *     plotRight: int,
     *     plotTop: int,
     *     plotBottom: int,
     *     totalCalls: int,
     *     peakCalls: int
     * }
     */
    private function buildChartPayload(Carbon $monthStart, array $labels, array $values, string $seriesLabel): array
    {
        $chartWidth = 760;
        $chartHeight = 300;
        $plotLeft = 52;
        $plotRight = 22;
        $plotTop = 20;
        $plotBottom = 72;
        $plotWidth = $chartWidth - $plotLeft - $plotRight;
        $plotHeight = $chartHeight - $plotTop - $plotBottom;
        $peakCalls = max($values ?: [0]);
        $chartMax = max(5, (int) ceil($peakCalls / 5) * 5);
        $dayCount = count($values);
        $xStep = $dayCount > 1 ? $plotWidth / ($dayCount - 1) : 0;

        $pointData = collect($values)
            ->map(function (int $value, int $index) use ($labels, $plotLeft, $plotTop, $plotHeight, $xStep, $chartMax): array {
                $x = $plotLeft + ($xStep * $index);
                $y = $plotTop + $plotHeight - (($value / $chartMax) * $plotHeight);

                return [
                    'x' => round($x, 2),
                    'y' => round($y, 2),
                    'label' => $labels[$index],
                    'value' => $value,
                ];
            })
            ->all();

        $points = collect($pointData)
            ->map(fn (array $point): string => $point['x'].','.$point['y'])
            ->implode(' ');

        $yAxis = collect([1, 0.75, 0.5, 0.25, 0])
            ->map(fn (float $position): array => [
                'label' => (string) (int) round($chartMax * (1 - $position)),
                'y' => $plotTop + ($plotHeight * $position),
            ])
            ->all();

        return [
            'monthLabel' => $monthStart->format('F Y'),
            'labels' => $labels,
            'values' => $values,
            'pointData' => $pointData,
            'points' => $points,
            'path' => $this->smoothPath($pointData),
            'yAxis' => $yAxis,
            'seriesLabel' => $seriesLabel,
            'chartWidth' => $chartWidth,
            'chartHeight' => $chartHeight,
            'plotLeft' => $plotLeft,
            'plotRight' => $plotRight,
            'plotTop' => $plotTop,
            'plotBottom' => $plotBottom,
            'totalCalls' => array_sum($values),
            'peakCalls' => $peakCalls,
        ];
    }

    /**
     * @param  array<int, array{x: float, y: float, label: string, value: int}>  $points
     */
    private function smoothPath(array $points): string
    {
        if ($points === []) {
            return '';
        }

        $path = 'M '.$points[0]['x'].' '.$points[0]['y'];

        foreach ($points as $index => $point) {
            if ($index === 0) {
                continue;
            }

            $previous = $points[$index - 1];
            $controlX = round(($previous['x'] + $point['x']) / 2, 2);

            $path .= sprintf(
                ' C %s %s, %s %s, %s %s',
                $controlX,
                $previous['y'],
                $controlX,
                $point['y'],
                $point['x'],
                $point['y'],
            );
        }

        return $path;
    }
}
