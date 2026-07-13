<?php

namespace Database\Seeders;

use App\Models\Dealer;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            DealerSeeder::class,
            UserSeeder::class,
            CategorySeeder::class,
        ]);

        // User::factory(10)->create();

        $testUser = User::query()->updateOrCreate([
            'email' => 'test@example.com',
        ], [
            'dealer_id' => Dealer::query()->where('slug', 'toyota-north-edsa')->value('id'),
            'name' => 'Test User',
            'username' => 'test.user',
            'password' => 'password',
        ]);

        $testUser->forceFill([
            'email_verified_at' => now(),
        ])->save();
    }
}
