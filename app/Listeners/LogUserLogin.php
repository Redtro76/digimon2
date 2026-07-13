<?php

namespace App\Listeners;

use App\Enums\LogActivities;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Cookie;

class LogUserLogin
{
    public const LAST_LOGIN_USER_COOKIE = 'digimon_last_login_user';

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        Cookie::queue(self::LAST_LOGIN_USER_COOKIE, (string) $event->user->getKey(), 60 * 24 * 30);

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
