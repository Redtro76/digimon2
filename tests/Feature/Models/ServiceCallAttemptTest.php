<?php

use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

test('service call attempts table has expected columns', function () {
    expect(Schema::hasColumns('service_call_attempts', [
        'id',
        'service_id',
        'mras_user_id',
        'started_at',
        'ended_at',
        'attempt',
        'start_call_date',
        'end_call_date',
        'is_final',
        'call_result',
        'category_id',
        'call_back_or_schedule_date',
        'remarks',
        'created_at',
        'updated_at',
    ]))->toBeTrue();
});

test('service call attempt belongs to service user and category', function () {
    $service = Service::factory()->create();
    $user = User::factory()->create();
    $category = Category::factory()->create([
        'status' => 'successful',
    ]);

    $callAttempt = ServiceCallAttempt::factory()->create([
        'service_id' => $service->getKey(),
        'mras_user_id' => $user->getKey(),
        'category_id' => $category->getKey(),
    ]);

    expect($callAttempt->service)->toBeInstanceOf(Service::class);
    expect($callAttempt->mrasUser)->toBeInstanceOf(User::class);
    expect($callAttempt->subResultCategory)->toBeInstanceOf(Category::class);
    expect($service->callAttempts()->whereKey($callAttempt)->exists())->toBeTrue();
});

test('service call attempt calculates call duration', function () {
    $callAttempt = ServiceCallAttempt::factory()->make([
        'start_call_date' => '2026-06-17 08:00:00',
        'end_call_date' => '2026-06-17 08:03:15',
    ]);

    expect($callAttempt->durationInSeconds())->toBe(195);
    expect($callAttempt->durationForHumans())->toBe('00:03:15');
});
