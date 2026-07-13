<?php

use App\Models\Category;
use Database\Seeders\CategorySeeder;

test('category seeder imports the sql dump categories', function () {
    $this->seed(CategorySeeder::class);

    expect(Category::query()->count())->toBe(28);

    expect(Category::query()->where('name', 'Booked for Appointment')->first())
        ->status->toBe('successful')
        ->auto_complete->toBeTrue()
        ->what_field->toBe('reminder_category');

    expect(Category::query()->where('name', 'Customer Rejects Appointment')->first())
        ->status->toBe('unsuccessful')
        ->auto_complete->toBeTrue()
        ->what_field->toBe('reminder_category');

    expect(Category::query()->where('name', 'Not in Service')->first())
        ->status->toBe('unsuccessful')
        ->auto_complete->toBeFalse()
        ->what_field->toBe('reminder_category');
});

test('category seeder can run more than once', function () {
    $this->seed(CategorySeeder::class);
    $this->seed(CategorySeeder::class);

    expect(Category::query()->count())->toBe(28);
});
