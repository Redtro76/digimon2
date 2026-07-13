<?php

namespace App\Listeners;

use App\Enums\LogActivities;
use App\Models\User;
use Illuminate\Auth\Events\Login;

class LogUserLogin
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        activity('authentication')
            ->causedBy($event->user)
            ->event(LogActivities::Login->value)
            ->withProperties([
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ])
            ->log(LogActivities::Login->description());
    }
}
