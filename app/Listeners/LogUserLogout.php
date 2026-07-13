<?php

namespace App\Listeners;

use App\Enums\LogActivities;
use App\Models\User;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Cookie;

class LogUserLogout
{
    public function handle(Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        Cookie::queue(LogUserLogin::LAST_LOGIN_USER_COOKIE, (string) $event->user->getKey(), 60 * 24 * 30);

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
