<?php

use App\Filament\Resources\Dealers\DealerResource;
use App\Models\Dealer;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

test('dealer has many users', function () {
    $dealer = Dealer::factory()->create();
    $user = User::factory()->for($dealer)->create();

    expect($dealer->users()->whereKey($user)->exists())->toBeTrue();
    expect($user->dealer)->toBeInstanceOf(Dealer::class);
});

test('dealers table has expected columns', function () {
    expect(Schema::hasColumns('dealers', [
        'id',
        'name',
        'acronym',
        'slug',
        'created_at',
        'updated_at',
    ]))->toBeTrue();
});

test('dealer resource page renders dealer details', function () {
    $user = User::factory()->create();

    Dealer::factory()->create([
        'name' => 'Toyota North Edsa',
        'acronym' => 'TNE',
        'slug' => 'toyota-north-edsa',
    ]);

    $this->actingAs($user)
        ->get(DealerResource::getUrl())
        ->assertOk()
        ->assertSee('Toyota North Edsa')
        ->assertSee('TNE')
        ->assertSee('toyota-north-edsa');
});
