<?php

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\Register;
use App\Listeners\LogUserLogin;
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

test('filament login screen can render a remembered profile password step', function () {
    $user = User::factory()->create([
        'name' => 'Samia Zheena Mae Joyce D.',
        'email' => 'samia@example.test',
    ]);

    activity('authentication')
        ->causedBy($user)
        ->event('login')
        ->createdAt(now()->subHours(3))
        ->log('Signed in');

    $this
        ->withCookie(LogUserLogin::LAST_LOGIN_USER_COOKIE, (string) $user->getKey())
        ->get('/admin/login')
        ->assertOk()
        ->assertSee('Welcome back')
        ->assertSee('Samia Zheena Mae Joyce D.')
        ->assertSee('Last signed in 3 hours ago')
        ->assertSee('Use another profile')
        ->assertSee('Continue')
        ->assertDontSee('Username or email address');
});

test('filament remembered profile can be skipped from the login screen', function () {
    $user = User::factory()->create();

    $this
        ->withCookie(LogUserLogin::LAST_LOGIN_USER_COOKIE, (string) $user->getKey())
        ->get('/admin/login?another_profile=1')
        ->assertOk()
        ->assertSee('Username or email address')
        ->assertDontSee('Use another profile');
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
