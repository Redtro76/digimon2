<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Dealers\DealerResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Dealer;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Spatie\Permission\Models\Role;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('admin navigation is grouped like the custom dashboard design', function () {
    Dealer::factory()->count(2)->create();
    User::factory()->count(3)->create();

    expect(Dashboard::getNavigationLabel())->toBe('Your Dashboard')
        ->and(Dashboard::getNavigationIcon())->toBe(Heroicon::OutlinedHome)
        ->and(CategoryResource::getNavigationGroup())->toBe('Account Management')
        ->and(DealerResource::getNavigationGroup())->toBe('Account Management')
        ->and(UserResource::getNavigationGroup())->toBe('Account Management')
        ->and(RoleResource::getNavigationGroup())->toBe('Account Management')
        ->and(ServiceResource::getNavigationGroup())->toBe('Forecast Management')
        ->and(CategoryResource::getNavigationIcon())->toBeNull()
        ->and(DealerResource::getNavigationIcon())->toBeNull()
        ->and(UserResource::getNavigationIcon())->toBeNull()
        ->and(RoleResource::getNavigationIcon())->toBeNull()
        ->and(ServiceResource::getNavigationIcon())->toBeNull()
        ->and(CategoryResource::canGloballySearch())->toBeFalse()
        ->and(DealerResource::canGloballySearch())->toBeFalse()
        ->and(UserResource::canGloballySearch())->toBeFalse()
        ->and(RoleResource::canGloballySearch())->toBeFalse()
        ->and(CategoryResource::getNavigationSort())->toBe(10)
        ->and(DealerResource::getNavigationSort())->toBe(20)
        ->and(UserResource::getNavigationSort())->toBe(30)
        ->and(RoleResource::getNavigationSort())->toBe(40)
        ->and(ServiceResource::getNavigationSort())->toBe(10)
        ->and(ServiceResource::getNavigationLabel())->toBe('List Forecast Service')
        ->and(DealerResource::getNavigationBadge())->toBe((string) Dealer::count())
        ->and(UserResource::getNavigationBadge())->toBe((string) User::count())
        ->and(DealerResource::getNavigationBadgeColor())->toBe('warning')
        ->and(UserResource::getNavigationBadgeColor())->toBe('warning')
        ->and(Filament::getPanel('admin')->hasPlugin('global-search-modal'))->toBeTrue();
});

test('mras users do not see account management navigation resources', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('Mras', 'web'));

    $this->actingAs($user);

    expect(CategoryResource::shouldRegisterNavigation())->toBeFalse()
        ->and(DealerResource::shouldRegisterNavigation())->toBeFalse()
        ->and(UserResource::shouldRegisterNavigation())->toBeFalse()
        ->and(RoleResource::shouldRegisterNavigation())->toBeFalse()
        ->and(ServiceResource::shouldRegisterNavigation())->toBeTrue();
});
