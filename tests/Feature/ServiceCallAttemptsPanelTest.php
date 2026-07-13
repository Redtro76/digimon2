<?php

use App\Filament\Resources\Services\Pages\ViewService;
use App\Filament\Resources\Services\ServiceResource;
use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

test('call attempts panel shows empty state', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create();

    $this->actingAs($user)
        ->get(ServiceResource::getUrl('view', ['record' => $service]))
        ->assertOk()
        ->assertSeeInOrder(['Call Attempts', 'New attempt', 'No Called Attempt'])
        ->assertSee('New attempt')
        ->assertDontSee('Start calling before adding an attempt.');
});

test('new attempt requires the current service to be processing', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create();
    $otherService = Service::factory()->create();

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->assertActionDisabled('newCallAttempt')
        ->call('startCurrentCallAttempt')
        ->assertActionEnabled('newCallAttempt');

    Livewire::test(ViewService::class, [
        'record' => $otherService->getRouteKey(),
    ])
        ->assertActionDisabled('newCallAttempt')
        ->call('startCurrentCallAttempt')
        ->assertActionDisabled('newCallAttempt');
});

test('service admins cannot start calling or create new attempts', function () {
    $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
    $serviceAdmin = User::factory()->create();
    $serviceAdmin->assignRole($serviceAdminRole);
    $service = Service::factory()->create([
        'dealer_id' => $serviceAdmin->dealer_id,
    ]);

    $this->actingAs($serviceAdmin)
        ->get(ServiceResource::getUrl('view', ['record' => $service]))
        ->assertOk()
        ->assertDontSee('Calling Timer')
        ->assertDontSee('Start Calling')
        ->assertDontSee('New attempt');

    $this->actingAs($serviceAdmin);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->assertActionHidden('newCallAttempt')
        ->call('startCurrentCallAttempt')
        ->assertSet('isCurrentServiceCalling', false);

    expect($service->callAttempts()->exists())->toBeFalse();
});

test('services without mobile numbers cannot start call attempts', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create([
        'customer_phone_number' => null,
        'forecast_status' => 'no_contact_number',
    ]);

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->call('startCurrentCallAttempt')
        ->assertSet('isCurrentServiceCalling', false)
        ->assertActionDisabled('newCallAttempt');

    expect($service->callAttempts()->exists())->toBeFalse();
});

test('no contact number services show a mobile number warning instead of the empty call attempt state', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create([
        'customer_phone_number' => null,
        'forecast_status' => 'no_contact_number',
    ]);

    $this->actingAs($user)
        ->get(ServiceResource::getUrl('view', ['record' => $service]))
        ->assertOk()
        ->assertSee('This customer has no mobile number')
        ->assertSee('Call attempts are unavailable until a valid mobile number is added to the customer information.')
        ->assertDontSee('No Called Attempt');
});

test('assigned mras users can skip no contact number services to their next assigned callable service', function () {
    $mras = User::factory()->create();
    $mras->assignRole(Role::findOrCreate('Mras', 'web'));
    $noContactService = Service::factory()->create([
        'assigned_mras_id' => $mras->getKey(),
        'customer_phone_number' => null,
        'forecast_status' => 'no_contact_number',
    ]);
    $nextAssignedService = Service::factory()->create([
        'assigned_mras_id' => $mras->getKey(),
        'customer_number' => '2',
        'customer_phone_number' => '09175060544',
        'forecast_status' => 'open',
    ]);
    Service::factory()->create([
        'customer_number' => '1',
        'customer_phone_number' => '09175060545',
        'forecast_status' => 'open',
    ]);

    $this->actingAs($mras)
        ->get(ServiceResource::getUrl('view', ['record' => $noContactService]))
        ->assertOk()
        ->assertSee('Skip this customer');

    Livewire::test(ViewService::class, [
        'record' => $noContactService->getRouteKey(),
    ])
        ->call('skipNoContactNumberService')
        ->assertRedirect(ServiceResource::getUrl('view', ['record' => $nextAssignedService]));
});

test('skip no contact number button is hidden when the service is not assigned to the current mras user', function () {
    $mras = User::factory()->create();
    $mras->assignRole(Role::findOrCreate('Mras', 'web'));
    $otherMras = User::factory()->create();
    $otherMras->assignRole(Role::findOrCreate('Mras', 'web'));
    $service = Service::factory()->create([
        'assigned_mras_id' => $otherMras->getKey(),
        'customer_phone_number' => null,
        'forecast_status' => 'no_contact_number',
    ]);

    $this->actingAs($mras)
        ->get(ServiceResource::getUrl('view', ['record' => $service]))
        ->assertForbidden();
});

test('skip no contact number button is hidden for non mras users', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create([
        'assigned_mras_id' => $user->getKey(),
        'customer_phone_number' => null,
        'forecast_status' => 'no_contact_number',
    ]);

    $this->actingAs($user)
        ->get(ServiceResource::getUrl('view', ['record' => $service]))
        ->assertOk()
        ->assertDontSee('Skip this customer');
});

test('closed services cannot start call attempts', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create([
        'customer_phone_number' => '09175060544',
        'forecast_status' => 'close_already_serviced_within_dealer',
    ]);

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->call('startCurrentCallAttempt')
        ->assertSet('isCurrentServiceCalling', false)
        ->assertActionDisabled('newCallAttempt');

    expect($service->callAttempts()->exists())->toBeFalse();
});

test('ending the current service clears active call state', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create();
    $endedAt = strtotime('2026-06-17 08:05:00') * 1000;

    ServiceCallAttempt::factory()->create([
        'service_id' => $service->getKey(),
        'mras_user_id' => $user->getKey(),
        'started_at' => now(),
        'ended_at' => null,
        'attempt' => 1,
        'start_call_date' => now(),
        'end_call_date' => null,
    ]);

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->call('startCurrentCallAttempt')
        ->assertActionEnabled('newCallAttempt')
        ->call('finalizeCurrentCallAttempt', $endedAt)
        ->assertSet('isCurrentServiceCalling', false)
        ->assertSet('currentCallStartedAt', null)
        ->assertSet('currentCallEndedAt', null)
        ->assertActionDisabled('newCallAttempt');
});

test('ending the current service requires the pending attempt result to be filled', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create();
    $category = Category::factory()->create([
        'name' => 'Booked for Appointment',
        'status' => 'successful',
    ]);
    $endedAt = strtotime('2026-06-17 08:05:00') * 1000;

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->call('startCurrentCallAttempt')
        ->assertSet('canFinalizeCurrentCallAttempt', false)
        ->call('finalizeCurrentCallAttempt', $endedAt)
        ->assertSet('isCurrentServiceCalling', true)
        ->assertSet('canFinalizeCurrentCallAttempt', false)
        ->assertHasErrors('callAttempt')
        ->call('createCallAttempt', [
            'call_result' => 'successful',
            'category_id' => $category->getKey(),
            'call_back_or_schedule_date' => null,
            'remarks' => null,
        ])
        ->assertSet('canFinalizeCurrentCallAttempt', true)
        ->call('finalizeCurrentCallAttempt', $endedAt)
        ->assertSet('isCurrentServiceCalling', false)
        ->assertSet('canFinalizeCurrentCallAttempt', false);

    $callAttempt = $service->callAttempts()->first();

    expect($callAttempt->call_result)->toBe('successful');
    expect($callAttempt->end_call_date)->not->toBeNull();
});

test('creating the first call attempt saves current user and attempt number', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create();
    $category = Category::factory()->create([
        'name' => 'Booked for Appointment',
        'status' => 'successful',
    ]);

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->call('startCurrentCallAttempt')
        ->mountAction('newCallAttempt')
        ->set('mountedActions.0.data', [
            'call_result' => 'successful',
            'category_id' => $category->getKey(),
            'call_back_or_schedule_date' => null,
            'remarks' => null,
        ])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $callAttempt = $service->callAttempts()->first();

    expect($callAttempt)->not->toBeNull();
    expect($callAttempt->attempt)->toBe(1);
    expect($callAttempt->mras_user_id)->toBe($user->getKey());
    expect($callAttempt->start_call_date)->not->toBeNull();
    expect($callAttempt->end_call_date)->toBeNull();
    expect($callAttempt->call_result)->toBe('successful');
    expect($callAttempt->subResultCategory->is($category))->toBeTrue();
});

test('creating another call attempt uses the next attempt number', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create();
    $category = Category::factory()->create([
        'status' => 'unsuccessful',
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $service->getKey(),
        'attempt' => 1,
        'is_final' => false,
    ]);

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->call('startCurrentCallAttempt')
        ->mountAction('newCallAttempt')
        ->set('mountedActions.0.data', [
            'call_result' => 'unsuccessful',
            'category_id' => $category->getKey(),
            'call_back_or_schedule_date' => null,
            'remarks' => null,
        ])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect($service->callAttempts()->where('attempt', 2)->exists())->toBeTrue();
});

test('new attempt form does not ask for a final attempt flag', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create();

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->call('startCurrentCallAttempt')
        ->mountAction('newCallAttempt')
        ->assertDontSee('Final call attempt');
});

test('latest call attempt is shown as final without updating stored flags', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create();

    foreach ([1, 2] as $attempt) {
        ServiceCallAttempt::factory()->create([
            'service_id' => $service->getKey(),
            'attempt' => $attempt,
            'is_final' => false,
        ]);
    }

    $response = $this->actingAs($user)
        ->get(ServiceResource::getUrl('view', ['record' => $service]));

    $response
        ->assertOk()
        ->assertSee('2nd attempt')
        ->assertSee('Final');

    expect(preg_match_all('/>\s*Final\s*</', $response->getContent()))->toBe(1);
    expect($service->callAttempts()->where('is_final', true)->exists())->toBeFalse();
});

test('stored final call attempt flag does not prevent creating more attempts', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create();

    ServiceCallAttempt::factory()->create([
        'service_id' => $service,
        'attempt' => 1,
        'is_final' => true,
    ]);

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->call('startCurrentCallAttempt')
        ->assertActionEnabled('newCallAttempt');
});

test('third call attempt prevents creating more attempts', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create();

    foreach ([1, 2, 3] as $attempt) {
        ServiceCallAttempt::factory()->create([
            'service_id' => $service->getKey(),
            'attempt' => $attempt,
            'is_final' => false,
        ]);
    }

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->call('startCurrentCallAttempt')
        ->assertActionDisabled('newCallAttempt');
});

test('sub result options are filtered by selected call result', function () {
    $this->actingAs(User::factory()->create());

    $service = Service::factory()->create();
    $successfulCategory = Category::factory()->create([
        'name' => 'Booked for Appointment',
        'status' => 'successful',
    ]);
    $unsuccessfulCategory = Category::factory()->create([
        'name' => 'Wrong Contact Number',
        'status' => 'unsuccessful',
    ]);

    $component = Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])->set('callAttemptCallResult', 'successful');

    $options = $component->instance()->getSubResultCategoryOptions();

    expect($options)->toHaveKey($successfulCategory->getKey());
    expect($options)->not->toHaveKey($unsuccessfulCategory->getKey());
});
