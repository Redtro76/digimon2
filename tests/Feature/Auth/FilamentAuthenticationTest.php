<?php

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\Register;
use App\Models\User;
use Livewire\Livewire;

test('filament login screen accepts username or email', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('Dealer service workspace')
        ->assertSee('Live dealer workspace')
        ->assertSee('Username or email address')
        ->assertSee('Enter dashboard')
        ->assertDontSee('type="email"', false);
});

test('filament users can authenticate using their username', function () {
    $user = User::factory()->create([
        'username' => 'darwin',
    ]);

    Livewire::test(Login::class)
        ->set('data.login', $user->username)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertHasNoErrors();

    $this->assertAuthenticated();
});

test('filament registration screen includes username', function () {
    $this->get('/admin/register')
        ->assertOk()
        ->assertSee('Username');
});

test('filament registration stores username', function () {
    Livewire::test(Register::class)
        ->set('data.name', 'John Doe')
        ->set('data.username', 'johndoe')
        ->set('data.email', 'test@example.com')
        ->set('data.password', 'password')
        ->set('data.passwordConfirmation', 'password')
        ->call('register')
        ->assertHasNoErrors();

    $this->assertAuthenticated();

    expect(User::query()->where('username', 'johndoe')->exists())->toBeTrue();
});
