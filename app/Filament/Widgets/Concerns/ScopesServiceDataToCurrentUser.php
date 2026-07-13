<?php

namespace App\Filament\Widgets\Concerns;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait ScopesServiceDataToCurrentUser
{
    /**
     * @return Builder<Service>
     */
    protected function visibleServiceQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        return Service::query()->visibleTo($user);
    }

    /**
     * @param  Builder  $query
     * @return Builder
     */
    protected function scopeServiceCallAttemptQuery(Builder $query): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $query->whereHas(
            'service',
            fn (Builder $query): Builder => $query->visibleTo($user),
        );
    }
}
