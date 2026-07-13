<?php

use App\Filament\Resources\Users\UserResource;
use App\Livewire\MrasCallsPerDayChart;
use App\Livewire\UserCustomerCalledTable;
use App\Livewire\UserMrasPerformanceMetricsChart;
use App\Livewire\UserPerformanceMetrics;
use App\Models\Service;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

test('performance metrics calculate todays user call activity', function () {
    $user = User::factory()->create();
    $calledServices = Service::factory()->count(2)->create();
    Service::factory()->create();

    foreach ([60, 120] as $index => $duration) {
        $startedAt = now()->subMinutes(10 - $index);

        ServiceCallAttempt::factory()->create([
            'service_id' => $calledServices[$index]->getKey(),
            'mras_user_id' => $user->getKey(),
            'attempt' => 1,
            'started_at' => $startedAt,
            'start_call_date' => $startedAt,
            'ended_at' => $startedAt->copy()->addSeconds($duration),
            'end_call_date' => $startedAt->copy()->addSeconds($duration),
            'is_final' => true,
        ]);
    }

    Livewire::actingAs($user)
        ->test(UserPerformanceMetrics::class, ['userId' => $user->getKey()])
        ->assertSee('Called Customer')
        ->assertSee('2 Customer')
        ->assertSee('Calling Average')
        ->assertSee('1 minute 30 seconds')
        ->assertSee('Overall Called')
        ->assertSee('3 minutes')
        ->assertSee('Overall Remaining Customer')
        ->assertSee('1 Customer');
});

test('user infolist displays the performance metrics section', function () {
    $admin = User::factory()->create();
    $viewedUser = User::factory()->create();

    $this->actingAs($admin)
        ->get(UserResource::getUrl('view', ['record' => $viewedUser]))
        ->assertOk()
        ->assertSee('Performance Metrics')
        ->assertSee('User performance metrics');
});

test('user mras performance metrics chart data labels show numbers only', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Livewire::test(UserMrasPerformanceMetricsChart::class, [
        'userId' => $user->getKey(),
    ]);

    $method = new ReflectionMethod(UserMrasPerformanceMetricsChart::class, 'extraJsOptions');
    $method->setAccessible(true);

    expect((string) $method->invoke($component->instance()))
        ->toContain('dataLabels')
        ->toContain('return Math.round(val)')
        ->not->toContain('formatDuration')
        ->not->toContain('customers');
});

test('mras calls per day chart counts selected users daily call activity', function () {
    Carbon::setTestNow('2026-06-26 10:00:00');

    $mrasRole = Role::findOrCreate('Mras', 'web');
    $user = User::factory()->create();
    $user->assignRole($mrasRole);
    $otherUser = User::factory()->create();

    foreach (['2026-06-04', '2026-06-04', '2026-06-11'] as $date) {
        ServiceCallAttempt::factory()->create([
            'mras_user_id' => $user->getKey(),
            'start_call_date' => Carbon::parse($date.' 09:00:00'),
        ]);
    }

    ServiceCallAttempt::factory()->create([
        'mras_user_id' => $otherUser->getKey(),
        'start_call_date' => Carbon::parse('2026-06-04 09:00:00'),
    ]);

    Livewire::actingAs($user)
        ->test(MrasCallsPerDayChart::class, [
            'userId' => $user->getKey(),
            'month' => '2026-06',
        ])
        ->assertSee('MRAS Calls - June 2026')
        ->assertSee('Day 4: 2 calls')
        ->assertSee('Day 11: 1 call')
        ->assertSee('x-on:pointermove="nearestPoint($event)"', false)
        ->assertSee('Total calls:')
        ->assertSee('3');
});

test('user infolist displays mras call chart for mras users only', function () {
    Carbon::setTestNow('2026-06-26 10:00:00');

    $admin = User::factory()->create();
    $mrasUser = User::factory()->create();
    $regularUser = User::factory()->create();

    $mrasUser->assignRole(Role::findOrCreate('Mras', 'web'));

    $this->actingAs($admin)
        ->get(UserResource::getUrl('view', ['record' => $mrasUser]))
        ->assertOk()
        ->assertSee('Filter')
        ->assertSee('MRAS Calls - June 2026')
        ->assertSee('Customer Called')
        ->assertSee('No services')
        ->assertSee('MRAS performance comparison for the selected date range.')
        ->assertSee('Forecast, Calls, and Booking Performance')
        ->assertSee('Compares generated forecast, call attempts, successful calls, and booking outcomes for the selected date range.');

    $this->actingAs($admin)
        ->get(UserResource::getUrl('view', ['record' => $regularUser]))
        ->assertOk()
        ->assertDontSee('MRAS Calls - June 2026')
        ->assertDontSee('Customer Called')
        ->assertDontSee('MRAS performance comparison for the selected date range.')
        ->assertDontSee('Forecast, Calls, and Booking Performance');
});

test('customer called table shows selected mras user call attempts', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create([
        'customer_full_name' => 'Maria Santos',
        'vehicle_plate_number' => 'ABC1234',
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $service->getKey(),
        'mras_user_id' => $user->getKey(),
        'attempt' => 2,
        'call_result' => 'successful',
        'call_back_or_schedule_date' => Carbon::parse('2026-07-15'),
    ]);

    Livewire::actingAs($user)
        ->test(UserCustomerCalledTable::class, ['userId' => $user->getKey()])
        ->assertSee('Maria Santos')
        ->assertSee('ABC1234')
        ->assertSee('Successful')
        ->assertSee('Jul 15, 2026')
        ->assertSee('Per page')
        ->assertSee('5');
});
