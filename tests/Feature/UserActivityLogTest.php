<?php

use App\Enums\LogActivities;
use App\Filament\Resources\Users\UserResource;
use App\Livewire\Feeds;
use App\Models\Service;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Livewire\Livewire;

test('signing in records a login activity', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'login' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertDatabaseHas('activity_log', [
        'causer_type' => $user->getMorphClass(),
        'causer_id' => $user->getKey(),
        'event' => LogActivities::Login->value,
    ]);
});

test('signing out records a logout activity', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertDatabaseHas('activity_log', [
        'causer_type' => $user->getMorphClass(),
        'causer_id' => $user->getKey(),
        'event' => LogActivities::Logout->value,
    ]);
});

test('vehicle call operations record start and completion activities', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create([
        'vehicle_plate_number' => 'ABC1234',
    ]);
    $startedAt = now()->subMinutes(4);

    $callAttempt = ServiceCallAttempt::factory()->create([
        'service_id' => $service->getKey(),
        'mras_user_id' => $user->getKey(),
        'started_at' => $startedAt,
        'start_call_date' => $startedAt,
        'ended_at' => null,
        'end_call_date' => null,
        'call_result' => null,
        'category_id' => null,
    ]);

    $callAttempt->update([
        'ended_at' => now(),
        'end_call_date' => now(),
    ]);

    $events = $user->activities()->pluck('event');

    expect($events)->toContain(
        LogActivities::ServiceCallStarted->value,
        LogActivities::ServiceCallCompleted->value,
    );

    $this->assertDatabaseHas('activity_log', [
        'event' => LogActivities::ServiceCallStarted->value,
        'description' => 'Started calling Customer Service to Plate No.#ABC1234 — 1st attempt',
    ]);

    $this->assertDatabaseHas('activity_log', [
        'event' => LogActivities::ServiceCallCompleted->value,
        'description' => 'Ended the call with Customer Service regarding Plate No.#ABC1234 (⏱:4m) — 1st attempt',
    ]);

    Livewire::actingAs($user)
        ->test(Feeds::class, ['userId' => $user->getKey()])
        ->assertSee('Started calling Customer Service to Plate No.#')
        ->assertSee('ABC1234')
        ->assertSee('Ended the call with Customer Service regarding Plate No.#')
        ->assertSee('(⏱:4m)')
        ->assertSee('1st attempt');
});

test('vehicle service status changes record an activity for the current user', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create([
        'forecast_status' => 'open',
    ]);

    $this->actingAs($user);
    $service->update(['forecast_status' => 'arrived']);

    $this->assertDatabaseHas('activity_log', [
        'causer_type' => $user->getMorphClass(),
        'causer_id' => $user->getKey(),
        'subject_type' => $service->getMorphClass(),
        'subject_id' => $service->getKey(),
        'event' => LogActivities::ServiceStatusUpdated->value,
    ]);
});

test('activity feed displays first second and third attempt labels', function () {
    $user = User::factory()->create();

    foreach ([1, 2, 3] as $attempt) {
        activity('vehicle-operations')
            ->causedBy($user)
            ->event(LogActivities::ServiceCallStarted->value)
            ->withProperties([
                'attempt' => $attempt,
                'vehicle_plate_number' => "TEST{$attempt}",
            ])
            ->log('Call attempt');
    }

    Livewire::actingAs($user)
        ->test(Feeds::class, ['userId' => $user->getKey()])
        ->assertSee('1st attempt')
        ->assertSee('2nd attempt')
        ->assertSee('3rd attempt');
});

test('starting the next call records and displays the users idle duration', function () {
    $user = User::factory()->create(['name' => 'Camille Lapuz']);
    $service = Service::factory()->create();
    $idleStartedAt = now()->subMinutes(2);

    $previousAttempt = ServiceCallAttempt::factory()->create([
        'service_id' => $service->getKey(),
        'mras_user_id' => $user->getKey(),
        'started_at' => $idleStartedAt->copy()->subMinute(),
        'start_call_date' => $idleStartedAt->copy()->subMinute(),
    ]);

    $previousAttempt->update([
        'ended_at' => $idleStartedAt,
        'end_call_date' => $idleStartedAt,
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $service->getKey(),
        'mras_user_id' => $user->getKey(),
        'attempt' => 2,
        'started_at' => $idleStartedAt->copy()->addSeconds(26),
        'start_call_date' => $idleStartedAt->copy()->addSeconds(26),
        'ended_at' => null,
        'end_call_date' => null,
    ]);

    $this->assertDatabaseHas('activity_log', [
        'causer_id' => $user->getKey(),
        'event' => LogActivities::Idle->value,
        'description' => 'Camille Lapuz has been idle for 26 seconds, indicating a period of inactivity since their last action.',
    ]);

    Livewire::actingAs($user)
        ->test(Feeds::class, ['userId' => $user->getKey()])
        ->assertSee('Idle')
        ->assertSee('Camille Lapuz has been idle for')
        ->assertSeeHtml('<strong class="font-semibold text-gray-950 dark:text-white">26 seconds</strong>')
        ->assertSee('indicating a period of inactivity since their last action.');
});

test('activity feed only renders the selected users activity', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    activity()->causedBy($user)->event(LogActivities::Login->value)->log('Visible user activity');
    activity()->causedBy($otherUser)->event(LogActivities::Login->value)->log('Other user activity');

    Livewire::actingAs($user)
        ->test(Feeds::class, ['userId' => $user->getKey()])
        ->assertSee('Visible user activity')
        ->assertDontSee('Other user activity');
});

test('filament dashboard renders the current users activity feed', function () {
    $user = User::factory()->create();

    activity()->causedBy($user)->event(LogActivities::Login->value)->log('Dashboard activity');

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Log Activity')
        ->assertSee('Dashboard activity');
});

test('user edit page renders activity for the edited user', function () {
    $admin = User::factory()->create();
    $editedUser = User::factory()->create();

    activity()->causedBy($editedUser)->event(LogActivities::Login->value)->log('Edited user activity');

    $this->actingAs($admin)
        ->get(UserResource::getUrl('edit', ['record' => $editedUser]))
        ->assertOk()
        ->assertSee('Log Activity')
        ->assertSee('Edited user activity');
});

test('user infolist renders account details and the selected users activity', function () {
    $admin = User::factory()->create();
    $viewedUser = User::factory()->create([
        'name' => 'Camille Lapuz',
        'username' => 'camille',
        'email' => 'camille@example.com',
    ]);

    activity()->causedBy($viewedUser)->event(LogActivities::Login->value)->log('Camille signed in');

    $this->actingAs($admin)
        ->get(UserResource::getUrl('view', ['record' => $viewedUser]))
        ->assertOk()
        ->assertSee('Account Information')
        ->assertSee('Camille Lapuz')
        ->assertSee('camille@example.com')
        ->assertSee('Log Activity')
        ->assertSee('Camille signed in');
});
