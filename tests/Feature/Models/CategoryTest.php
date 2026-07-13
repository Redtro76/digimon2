<?php

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use App\Models\Dealer;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

test('categories table has expected columns', function () {
    expect(Schema::hasColumns('categories', [
        'id',
        'dealer_id',
        'name',
        'status',
        'auto_complete',
        'what_field',
        'created_at',
        'updated_at',
    ]))->toBeTrue();
});

test('category stores autocomplete as boolean', function () {
    $category = Category::factory()->create([
        'auto_complete' => true,
    ]);

    expect($category->auto_complete)->toBeTrue();
});

test('category belongs to a dealer', function () {
    $category = Category::factory()->create();

    expect($category->dealer)->toBeInstanceOf(Dealer::class);
    expect($category->dealer->categories()->whereKey($category)->exists())->toBeTrue();
});

test('category resource page renders category details', function () {
    $user = User::factory()->create();
    $dealer = Dealer::factory()->create([
        'acronym' => 'TNE',
    ]);

    Category::factory()->for($dealer)->create([
        'name' => 'Booked for Appointment',
        'status' => 'successful',
        'auto_complete' => true,
        'what_field' => 'Reminder Category',
    ]);

    $this->actingAs($user)
        ->get(CategoryResource::getUrl())
        ->assertOk()
        ->assertSee('Booked for Appointment')
        ->assertSee('Successful')
        ->assertSee('Yes')
        ->assertSee('Reminder Category');
});
