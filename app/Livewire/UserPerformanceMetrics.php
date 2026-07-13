<?php

namespace App\Livewire;

use App\Models\Service;
use App\Models\ServiceCallAttempt;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class UserPerformanceMetrics extends Component
{
    #[Locked]
    public ?int $userId = null;

    public function mount(?int $userId = null): void
    {
        abort_unless(Auth::check(), 403);

        $this->userId = $userId ?? Auth::id();
    }

    public function render(): View
    {
        abort_unless(Auth::check(), 403);

        $attempts = ServiceCallAttempt::query()
            ->where('mras_user_id', $this->userId)
            ->whereDate('created_at', today())
            ->get([
                'service_id',
                'started_at',
                'ended_at',
                'start_call_date',
                'end_call_date',
            ]);
        $completedAttempts = $attempts->filter(
            fn (ServiceCallAttempt $attempt): bool => $attempt->end_call_date !== null || $attempt->ended_at !== null,
        );
        $totalCallSeconds = $completedAttempts->sum(
            fn (ServiceCallAttempt $attempt): int => $attempt->durationInSeconds(),
        );

        return view('livewire.user-performance-metrics', [
            'calledCustomerCount' => $attempts->pluck('service_id')->unique()->count(),
            'callingAverage' => $this->averageDuration($completedAttempts, $totalCallSeconds),
            'overallCalled' => $this->durationForHumans($totalCallSeconds),
            'remainingCustomerCount' => Service::query()
                ->whereDoesntHave(
                    'callAttempts',
                    fn (Builder $query): Builder => $query->where('is_final', true),
                )
                ->count(),
        ]);
    }

    /**
     * @param  Collection<int, ServiceCallAttempt>  $completedAttempts
     */
    private function averageDuration(Collection $completedAttempts, int $totalCallSeconds): string
    {
        if ($completedAttempts->isEmpty()) {
            return '0%';
        }

        return $this->durationForHumans((int) round($totalCallSeconds / $completedAttempts->count()));
    }

    private function durationForHumans(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remainingSeconds = $seconds % 60;
        $parts = [];

        if ($hours > 0) {
            $parts[] = sprintf('%d %s', $hours, $hours === 1 ? 'hour' : 'hours');
        }

        if ($minutes > 0) {
            $parts[] = sprintf('%d %s', $minutes, $minutes === 1 ? 'minute' : 'minutes');
        }

        if ($remainingSeconds > 0 || $parts === []) {
            $parts[] = sprintf('%d %s', $remainingSeconds, $remainingSeconds === 1 ? 'second' : 'seconds');
        }

        return implode(' ', $parts);
    }
}
