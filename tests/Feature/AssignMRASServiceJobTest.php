<?php

use App\Jobs\AssignMRASService;
use App\Models\Service;
use App\Models\User;
use Spatie\Permission\Models\Role;

test('it assigns selected services equally across selected mras users', function () {
    $mrasRole = Role::findOrCreate('Mras', 'web');
    $admin = User::factory()->create();

    $firstMras = User::factory()->create(['name' => 'First MRAS']);
    $secondMras = User::factory()->create(['name' => 'Second MRAS']);
    $otherMras = User::factory()->create(['name' => 'Other MRAS']);

    $firstMras->assignRole($mrasRole);
    $secondMras->assignRole($mrasRole);
    $otherMras->assignRole($mrasRole);

    $services = Service::factory()->count(50)->create([
        'assigned_mras_id' => null,
        'assigned_date' => null,
    ]);

    (new AssignMRASService($services, $admin, [$firstMras->getKey(), $secondMras->getKey()]))->handle();

    expect(Service::query()->where('assigned_mras_id', $firstMras->getKey())->count())->toBe(25)
        ->and(Service::query()->where('assigned_mras_id', $secondMras->getKey())->count())->toBe(25)
        ->and(Service::query()->where('assigned_mras_id', $otherMras->getKey())->count())->toBe(0)
        ->and(Service::query()->whereNull('assigned_date')->count())->toBe(0)
        ->and($admin->notifications()->get()->contains(fn ($notification): bool => ($notification->data['title'] ?? null) === 'MRAS assignment completed.'))->toBeTrue();
});

test('it does not reassign services that already have an mras', function () {
    $mrasRole = Role::findOrCreate('Mras', 'web');

    $assignedMras = User::factory()->create();
    $availableMras = User::factory()->create();

    $assignedMras->assignRole($mrasRole);
    $availableMras->assignRole($mrasRole);

    $assignedService = Service::factory()->create([
        'assigned_mras_id' => $assignedMras->getKey(),
        'assigned_date' => now(),
    ]);

    $unassignedService = Service::factory()->create([
        'assigned_mras_id' => null,
        'assigned_date' => null,
    ]);

    (new AssignMRASService(collect([$assignedService, $unassignedService]), selectedMras: [$availableMras->getKey()]))->handle();

    expect($assignedService->fresh()->assigned_mras_id)->toBe($assignedMras->getKey())
        ->and($unassignedService->fresh()->assigned_mras_id)->toBeNull();
});
