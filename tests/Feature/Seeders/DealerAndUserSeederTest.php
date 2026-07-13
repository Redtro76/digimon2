<?php

use App\Models\Dealer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DealerSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;

test('dealer seeder creates the configured dealers', function () {
    $this->seed(DealerSeeder::class);

    $toyotaNorthEdsa = Dealer::query()->where('slug', 'toyota-north-edsa')->first();
    $serviceCenter = Dealer::query()->where('slug', 'toyota-north-edsa-service-center')->first();

    expect(Dealer::query()->count())->toBe(2)
        ->and($toyotaNorthEdsa)->not->toBeNull()
        ->and($toyotaNorthEdsa?->name)->toBe('Toyota North edsa')
        ->and($toyotaNorthEdsa?->acronym)->toBe('TNE')
        ->and($serviceCenter)->not->toBeNull()
        ->and($serviceCenter?->name)->toBe('Toyota North Edsa Service Center')
        ->and($serviceCenter?->acronym)->toBe('TNESC');
});

test('user seeder creates three mras users for each configured dealer', function () {
    $this->seed([
        RoleSeeder::class,
        DealerSeeder::class,
        UserSeeder::class,
    ]);

    $mrasUsers = User::query()
        ->with('dealer')
        ->whereHas('roles', fn ($query) => $query->where('name', 'Mras'))
        ->get();

    $mrasCountsByDealer = $mrasUsers
        ->groupBy(fn (User $user): string => $user->dealer?->slug ?? '')
        ->map->count()
        ->all();

    expect($mrasUsers)->toHaveCount(6)
        ->and($mrasCountsByDealer)->toBe([
            'toyota-north-edsa' => 3,
            'toyota-north-edsa-service-center' => 3,
        ])
        ->and($mrasUsers->pluck('email')->all())->toEqualCanonicalizing([
            'camille.mras@example.com',
            'rona.mras@example.com',
            'darwin.mras@example.com',
            'angela.mras@example.com',
            'miguel.mras@example.com',
            'patricia.mras@example.com',
        ]);
});

test('user seeder creates one service admin user for each configured dealer', function () {
    $this->seed([
        RoleSeeder::class,
        DealerSeeder::class,
        UserSeeder::class,
    ]);

    $serviceAdmins = User::query()
        ->with('dealer')
        ->whereHas('roles', fn ($query) => $query->where('name', 'Service Admin'))
        ->get();

    expect($serviceAdmins)->toHaveCount(2)
        ->and($serviceAdmins->pluck('dealer.slug')->all())->toEqualCanonicalizing([
            'toyota-north-edsa',
            'toyota-north-edsa-service-center',
        ])
        ->and($serviceAdmins->pluck('email')->all())->toEqualCanonicalizing([
            'tne.service.admin@example.com',
            'tnesc.service.admin@example.com',
        ]);
});

test('database seeder keeps dealers limited to the configured dealer records', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Dealer::query()->orderBy('slug')->pluck('slug')->all())->toBe([
        'toyota-north-edsa',
        'toyota-north-edsa-service-center',
    ])
        ->and(User::query()->count())->toBe(9);
});
