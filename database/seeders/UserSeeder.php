<?php

namespace Database\Seeders;

use App\Models\Dealer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Seed configured MRAS users.
     */
    public function run(): void
    {
        $mrasRole = Role::findOrCreate('Mras', 'web');
        $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
        $toyotaNorthEdsa = Dealer::query()->where('slug', 'toyota-north-edsa')->firstOrFail();
        $serviceCenter = Dealer::query()->where('slug', 'toyota-north-edsa-service-center')->firstOrFail();

        collect([
            [
                'dealer_id' => $toyotaNorthEdsa->getKey(),
                'name' => 'Camille Lapuz',
                'username' => 'camille.mras',
                'email' => 'camille.mras@example.com',
            ],
            [
                'dealer_id' => $toyotaNorthEdsa->getKey(),
                'name' => 'Rona Solomon',
                'username' => 'rona.mras',
                'email' => 'rona.mras@example.com',
            ],
            [
                'dealer_id' => $toyotaNorthEdsa->getKey(),
                'name' => 'Darwin MRAS',
                'username' => 'darwin.mras',
                'email' => 'darwin.mras@example.com',
            ],
            [
                'dealer_id' => $serviceCenter->getKey(),
                'name' => 'Angela Reyes',
                'username' => 'angela.mras',
                'email' => 'angela.mras@example.com',
            ],
            [
                'dealer_id' => $serviceCenter->getKey(),
                'name' => 'Miguel Santos',
                'username' => 'miguel.mras',
                'email' => 'miguel.mras@example.com',
            ],
            [
                'dealer_id' => $serviceCenter->getKey(),
                'name' => 'Patricia Cruz',
                'username' => 'patricia.mras',
                'email' => 'patricia.mras@example.com',
            ],
        ])->each(fn (array $attributes): User => $this->seedUser($attributes, $mrasRole));

        collect([
            [
                'dealer_id' => $toyotaNorthEdsa->getKey(),
                'name' => 'Toyota North Edsa Service Admin',
                'username' => 'tne.service.admin',
                'email' => 'tne.service.admin@example.com',
            ],
            [
                'dealer_id' => $serviceCenter->getKey(),
                'name' => 'Toyota North Edsa Service Center Admin',
                'username' => 'tnesc.service.admin',
                'email' => 'tnesc.service.admin@example.com',
            ],
        ])->each(fn (array $attributes): User => $this->seedUser($attributes, $serviceAdminRole));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function seedUser(array $attributes, Role $role): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => $attributes['email']],
            $attributes + [
                'password' => 'password',
            ],
        );

        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        $user->syncRoles([$role]);

        return $user;
    }
}
