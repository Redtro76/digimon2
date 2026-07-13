<?php

namespace App\Filament\Resources\Services\Widgets;

use App\Models\Service;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class MrasAnalytics extends BaseWidget
{
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'MRAS Analytics';

    protected ?string $description = 'An overview of MRAS called analytics.';

    public static function canView(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return (bool) $user?->hasAnyRole(['Manager', 'Service Admin', 'Super Admin']);
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $mrasUsers = $this->getVisibleMrasUsers();

        if ($mrasUsers->isEmpty()) {
            return [
                Stat::make('No MRAS users found', 0)
                    ->description('No MRAS users are available for this scope.')
                    ->descriptionColor('gray')
                    ->icon('heroicon-o-user'),
            ];
        }

        $mrasIds = $mrasUsers->pluck('id');
        $assignedCounts = $this->getAssignedServiceCounts($mrasIds);
        $calledTodayCounts = $this->getCalledTodayCounts($mrasIds);

        return $mrasUsers
            ->map(function (User $mras) use ($assignedCounts, $calledTodayCounts): Stat {
                $assignedCount = $assignedCounts->get($mras->getKey(), 0);
                $calledTodayCount = $calledTodayCounts->get($mras->getKey(), 0);
                $average = $assignedCount > 0
                    ? round(($calledTodayCount / $assignedCount) * 100, 2)
                    : 0.0;

                return Stat::make($this->mrasLabel($mras), number_format($assignedCount))
                    ->description("has {$calledTodayCount} called for today, with an average of {$average}%")
                    ->descriptionIcon('heroicon-m-arrow-trending-up', IconPosition::Before)
                    ->descriptionColor('success')
                    ->icon('heroicon-o-user');
            })
            ->all();
    }

    /**
     * @return Collection<int, User>
     */
    private function getVisibleMrasUsers(): Collection
    {
        /** @var User|null $user */
        $user = auth()->user();

        $query = User::query()
            ->with('dealer')
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'Mras'))
            ->orderBy('name');

        if ($user?->hasAnyRole(['Manager', 'Super Admin'])) {
            return $query->get();
        }

        if ($user?->hasRole('Service Admin')) {
            $query->where('dealer_id', $user->dealer_id);
        }

        return $query->get();
    }

    /**
     * @param  Collection<int, int>  $mrasIds
     * @return Collection<int, int>
     */
    private function getAssignedServiceCounts(Collection $mrasIds): Collection
    {
        return Service::query()
            ->whereIn('assigned_mras_id', $mrasIds)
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
    private function getCalledTodayCounts(Collection $mrasIds): Collection
    {
        return ServiceCallAttempt::query()
            ->whereIn('mras_user_id', $mrasIds)
            ->whereDate('created_at', today())
            ->select('mras_user_id')
            ->selectRaw('COUNT(DISTINCT service_id) as aggregate')
            ->groupBy('mras_user_id')
            ->pluck('aggregate', 'mras_user_id')
            ->map(fn (mixed $count): int => (int) $count);
    }

    private function mrasLabel(User $mras): string
    {
        if ($mras->dealer?->acronym) {
            return "{$mras->name} ({$mras->dealer->acronym})";
        }

        return $mras->name;
    }
}
