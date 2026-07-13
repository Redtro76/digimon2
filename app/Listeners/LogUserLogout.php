<?php

namespace App\Listeners;

use App\Enums\LogActivities;
use App\Models\User;
use Illuminate\Auth\Events\Logout;

class LogUserLogout
{
    public function handle(Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        activity('authentication')
            ->causedBy($event->user)
            ->event(LogActivities::Logout->value)
            ->withProperties([
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ])
            ->log(LogActivities::Logout->description());
    }
}
