<?php

namespace App\Enums;

enum LogActivities: string
{
    case Login = 'login';
    case Logout = 'logout';
    case Idle = 'idle';
    case ServiceCallStarted = 'service_call_started';
    case ServiceCallCompleted = 'service_call_completed';
    case ServiceStatusUpdated = 'service_status_updated';

    public function description(): string
    {
        return match ($this) {
            self::Login => 'Signed in',
            self::Logout => 'Signed out',
            self::Idle => 'Idle',
            self::ServiceCallStarted => 'Started a vehicle service call',
            self::ServiceCallCompleted => 'Completed a vehicle service call',
            self::ServiceStatusUpdated => 'Updated a vehicle service status',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Login => 'success',
            self::Logout => 'gray',
            self::Idle => 'info',
            self::ServiceCallStarted => 'warning',
            self::ServiceCallCompleted => 'info',
            self::ServiceStatusUpdated => 'primary',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Login => 'heroicon-o-arrow-right-end-on-rectangle',
            self::Logout => 'heroicon-o-arrow-left-start-on-rectangle',
            self::Idle => 'heroicon-o-clock',
            self::ServiceCallStarted => 'heroicon-o-phone-arrow-up-right',
            self::ServiceCallCompleted => 'heroicon-o-phone-x-mark',
            self::ServiceStatusUpdated => 'heroicon-o-truck',
        };
    }
}
