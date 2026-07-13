<?php

namespace App\Observers;

use App\Enums\LogActivities;
use App\Models\Service;
use App\Models\User;

class ServiceActivityObserver
{
    public function updated(Service $service): void
    {
        $user = auth()->user();

        if (! $service->wasChanged('forecast_status') || ! $user instanceof User) {
            return;
        }

        activity('vehicle-operations')
            ->causedBy($user)
            ->performedOn($service)
            ->event(LogActivities::ServiceStatusUpdated->value)
            ->withProperties([
                'old_status' => $service->getOriginal('forecast_status'),
                'new_status' => $service->forecast_status,
                'vehicle_plate_number' => $service->vehicle_plate_number,
                'customer_name' => $service->customer_full_name,
            ])
            ->log(sprintf(
                'Updated %s status to %s',
                $service->vehicle_plate_number ?? $service->vehicle_model ?? 'vehicle service',
                str($service->forecast_status)->headline(),
            ));
    }
}
