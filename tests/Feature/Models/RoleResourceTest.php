<?php

use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

test('role resource index renders configured roles', function () {
    $this->seed(RoleSeeder::class);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(RoleResource::getUrl())
        ->assertOk()
        ->assertSee('Super Admin')
        ->assertSee('Full system administrator')
        ->assertSee('Mras')
        ->assertSee('Calling/appointment handling role')
        ->assertSee('Manager')
        ->assertSee('Receptionist')
        ->assertSee('Service Admin');
});

test('role resource index exposes create action', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(ManageRoles::class)
        ->assertActionExists('create');
});
