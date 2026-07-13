<?php

use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Dealer;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

test('users table has dealer column', function () {
    expect(Schema::hasColumns('users', [
        'id',
        'dealer_id',
        'username',
        'name',
        'email',
        'password',
    ]))->toBeTrue();
});

test('user resource index renders user details', function () {
    $role = Role::findOrCreate('Super Admin', 'web');
    $dealer = Dealer::factory()->create([
        'acronym' => 'TNE',
    ]);

    $user = User::factory()->create([
        'dealer_id' => $dealer->id,
        'username' => 'darwin',
        'name' => 'Darwin User',
        'email' => 'darwin@example.com',
    ]);
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(UserResource::getUrl())
        ->assertOk()
        ->assertSee('darwin')
        ->assertSee('Darwin User')
        ->assertSee('darwin@example.com')
        ->assertSee('TNE')
        ->assertSee('Super Admin');
});

test('user resource create page renders', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(UserResource::getUrl('create'))
        ->assertOk()
        ->assertSee('Create User')
        ->assertSee('Dealer')
        ->assertSee('Roles')
        ->assertSee('Username')
        ->assertSee('Email address');
});

test('service admins can only see users from their dealer', function () {
    $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
    $dealer = Dealer::factory()->create();
    $otherDealer = Dealer::factory()->create();

    $serviceAdmin = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $serviceAdmin->assignRole($serviceAdminRole);

    $ownDealerUser = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'name' => 'Own Dealer User',
    ]);

    $otherDealerUser = User::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
        'name' => 'Other Dealer User',
    ]);

    $this->actingAs($serviceAdmin);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$serviceAdmin, $ownDealerUser])
        ->assertCanNotSeeTableRecords([$otherDealerUser]);

    expect(UserResource::getNavigationBadge())->toBe('2');
});

test('user can be assigned configured role', function () {
    $role = Role::findOrCreate('Receptionist', 'web');
    $user = User::factory()->create();

    $user->assignRole($role);

    expect($user->hasRole('Receptionist'))->toBeTrue();
});
