<?php

namespace App\Observers;

use App\Enums\LogActivities;
use App\Models\ServiceCallAttempt;
use Illuminate\Database\Eloquent\Builder;

class ServiceCallAttemptActivityObserver
{
    public function created(ServiceCallAttempt $serviceCallAttempt): void
    {
        $serviceCallAttempt->loadMissing(['mrasUser', 'service']);

        $this->logIdleActivity($serviceCallAttempt);

        activity('vehicle-operations')
            ->causedBy($serviceCallAttempt->mrasUser)
            ->performedOn($serviceCallAttempt)
            ->event(LogActivities::ServiceCallStarted->value)
            ->withProperties($this->properties($serviceCallAttempt))
            ->log(sprintf(
                'Started calling Customer Service to Plate No.#%s — %s',
                $this->plateNumber($serviceCallAttempt),
                $serviceCallAttempt->attemptLabel(),
            ));
    }

    private function logIdleActivity(ServiceCallAttempt $serviceCallAttempt): void
    {
        $startedAt = $serviceCallAttempt->start_call_date ?? $serviceCallAttempt->started_at ?? $serviceCallAttempt->created_at;
        $previousAttempt = ServiceCallAttempt::query()
            ->where('mras_user_id', $serviceCallAttempt->mras_user_id)
            ->whereKeyNot($serviceCallAttempt->getKey())
            ->where(function (Builder $query) use ($startedAt): void {
                $query->where('end_call_date', '<', $startedAt)
                    ->orWhere(function (Builder $query) use ($startedAt): void {
                        $query->whereNull('end_call_date')
                            ->where('ended_at', '<', $startedAt);
                    });
            })
            ->orderByRaw('COALESCE(end_call_date, ended_at) DESC')
            ->first();

        $idleStartedAt = $previousAttempt?->end_call_date ?? $previousAttempt?->ended_at;

        if ($idleStartedAt === null || $startedAt === null || $idleStartedAt->greaterThanOrEqualTo($startedAt)) {
            return;
        }

        $idleSeconds = (int) $idleStartedAt->diffInSeconds($startedAt);
        $idleDuration = $this->idleDurationLabel($idleSeconds);

        activity('vehicle-operations')
            ->causedBy($serviceCallAttempt->mrasUser)
            ->event(LogActivities::Idle->value)
            ->withProperties([
                'idle_duration' => $idleDuration,
                'idle_seconds' => $idleSeconds,
                'started_at' => $idleStartedAt->toIso8601String(),
                'ended_at' => $startedAt->toIso8601String(),
            ])
            ->log(sprintf(
                '%s has been idle for %s, indicating a period of inactivity since their last action.',
                $serviceCallAttempt->mrasUser->name,
                $idleDuration,
            ));
    }

    public function updated(ServiceCallAttempt $serviceCallAttempt): void
    {
        if (! $serviceCallAttempt->wasChanged('end_call_date') || $serviceCallAttempt->end_call_date === null) {
            return;
        }

        $serviceCallAttempt->loadMissing(['mrasUser', 'service']);

        activity('vehicle-operations')
            ->causedBy($serviceCallAttempt->mrasUser)
            ->performedOn($serviceCallAttempt)
            ->event(LogActivities::ServiceCallCompleted->value)
            ->withProperties([
                ...$this->properties($serviceCallAttempt),
                'duration' => $this->durationLabel($serviceCallAttempt),
            ])
            ->log(sprintf(
                'Ended the call with Customer Service regarding Plate No.#%s (⏱:%s) — %s',
                $this->plateNumber($serviceCallAttempt),
                $this->durationLabel($serviceCallAttempt),
                $serviceCallAttempt->attemptLabel(),
            ));
    }

    /**
     * @return array<string, int|string|null>
     */
    private function properties(ServiceCallAttempt $serviceCallAttempt): array
    {
        return [
            'service_id' => $serviceCallAttempt->service_id,
            'attempt' => $serviceCallAttempt->attempt,
            'call_result' => $serviceCallAttempt->call_result,
            'vehicle_plate_number' => $serviceCallAttempt->service->vehicle_plate_number,
            'customer_name' => $serviceCallAttempt->service->customer_full_name,
        ];
    }

    private function plateNumber(ServiceCallAttempt $serviceCallAttempt): string
    {
        return $serviceCallAttempt->service->vehicle_plate_number
            ?? 'N/A';
    }

    private function durationLabel(ServiceCallAttempt $serviceCallAttempt): string
    {
        return $this->humanDuration($serviceCallAttempt->durationInSeconds());
    }

    private function humanDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours > 0) {
            return sprintf('%dh %dm', $hours, $minutes);
        }

        if ($minutes > 0) {
            return sprintf('%dm', $minutes);
        }

        return sprintf('%ds', $seconds);
    }

    private function idleDurationLabel(int $seconds): string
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
