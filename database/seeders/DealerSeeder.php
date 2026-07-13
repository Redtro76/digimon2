<?php

namespace Database\Seeders;

use App\Models\Dealer;
use Illuminate\Database\Seeder;

class DealerSeeder extends Seeder
{
    /**
     * Seed the configured dealers.
     */
    public function run(): void
    {
        collect([
            [
                'name' => 'Toyota North edsa',
                'acronym' => 'TNE',
                'slug' => 'toyota-north-edsa',
            ],
            [
                'name' => 'Toyota North Edsa Service Center',
                'acronym' => 'TNESC',
                'slug' => 'toyota-north-edsa-service-center',
            ],
        ])->each(fn (array $dealer): Dealer => Dealer::query()->updateOrCreate(
            ['slug' => $dealer['slug']],
            $dealer,
        ));
    }
}
