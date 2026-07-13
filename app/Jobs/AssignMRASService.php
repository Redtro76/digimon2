<?php

namespace App\Jobs;

use App\Models\Service;
use App\Models\User;
use Filament\Notifications\Events\DatabaseNotificationsSent;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AssignMRASService implements ShouldQueue
{
    use Queueable;

    /**
     * @param  EloquentCollection<int, Service>|Collection<int, Service|int>|array<int, Service|int>  $services
     * @param  array<int, int|string>  $selectedMras
     */
    public function __construct(
        protected EloquentCollection|Collection|array $services,
        protected ?User $notifyUser = null,
        protected array $selectedMras = [],
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $services = $this->resolveServices();

        if ($services->isEmpty()) {
            $this->notifyFailure('Assignment Failed', 'There are no services to assign.');

            return;
        }

        $services->loadMissing('assignedMras');

        if ($services->some(fn (Service $service): bool => $service->assigned_mras_id !== null)) {
            $this->notifyFailure('Assignment Failed', 'Some selected services are already assigned to an MRAS user.');

            return;
        }

        $mrasUsers = $this->resolveMrasUsers();

        if ($mrasUsers->isEmpty()) {
            $this->notifyFailure('Assignment Failed', 'No MRAS users are available for assignment.');

            return;
        }

        $chunks = $services
            ->shuffle()
            ->values()
            ->split($mrasUsers->count())
            ->values();

        $mrasUsers->values()->each(function (User $mras, int $index) use ($chunks): void {
            /** @var Collection<int, Service> $assignedServices */
            $assignedServices = $chunks->get($index, collect());

            $assignedServices->chunk(50)->each(function (Collection $services) use ($mras): void {
                $services->each(function (Service $service) use ($mras): void {
                    try {
                        $service->update([
                            'assigned_mras_id' => $mras->getKey(),
                            'assigned_date' => now(),
                        ]);
                    } catch (Throwable $exception) {
                        Log::warning("Failed to assign service ID {$service->getKey()} to MRAS user {$mras->getKey()}: {$exception->getMessage()}");
                    }
                });
            });

            if ($assignedServices->isNotEmpty()) {
                $this->notifyMras($mras, $assignedServices->count());
            }
        });

        $this->notifySuccess($services->count());
    }

    /**
     * @return EloquentCollection<int, Service>
     */
    protected function resolveServices(): EloquentCollection
    {
        $services = collect($this->services);

        if ($services->every(fn (mixed $service): bool => $service instanceof Service)) {
            return new EloquentCollection($services->all());
        }

        $serviceIds = $services
            ->map(fn (mixed $service): mixed => $service instanceof Service ? $service->getKey() : $service)
            ->filter()
            ->unique()
            ->values();

        return Service::query()
            ->whereKey($serviceIds)
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    protected function resolveMrasUsers(): Collection
    {
        return User::role('Mras')
            ->when(
                $this->notifyUser?->hasRole('Service Admin') && $this->notifyUser->dealer_id !== null,
                fn (Builder $query): Builder => $query->where('dealer_id', $this->notifyUser->dealer_id),
            )
            ->when(
                $this->selectedMras !== [],
                fn (Builder $query): Builder => $query->whereKey($this->selectedMras),
            )
            ->orderBy('name')
            ->get()
            ->shuffle();
    }

    protected function notifyFailure(string $title, string $body): void
    {
        if (! $this->notifyUser || ! Schema::hasTable('notifications')) {
            return;
        }

        $notification = Notification::make()
            ->title($title)
            ->body($body)
            ->danger();

        $this->sendDatabaseNotificationNow($this->notifyUser, $notification);
        $notification->broadcast($this->notifyUser);
    }

    protected function notifySuccess(int $serviceCount): void
    {
        if (! $this->notifyUser || ! Schema::hasTable('notifications')) {
            return;
        }

        $notification = Notification::make()
            ->title('MRAS assignment completed.')
            ->body("Assigned {$serviceCount} service(s) to MRAS users.")
            ->success();

        $this->sendDatabaseNotificationNow($this->notifyUser, $notification);
        $notification->broadcast($this->notifyUser);
    }

    protected function notifyMras(User $mras, int $serviceCount): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $notification = Notification::make()
            ->title('New Services Assigned')
            ->body("You have {$serviceCount} new service(s) assigned.")
            ->info();

        $this->sendDatabaseNotificationNow($mras, $notification);
        $notification->broadcast($mras);
    }

    protected function sendDatabaseNotificationNow(User $user, Notification $notification): void
    {
        $user->notifyNow($notification->toDatabase());
        DatabaseNotificationsSent::dispatch($user);
    }
}
