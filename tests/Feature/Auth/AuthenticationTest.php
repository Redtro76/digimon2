<?php

use App\Listeners\LogUserLogin;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);
});

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('Dealer service workspace')
        ->assertSee('Username or email address')
        ->assertSee('Enter dashboard');
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'login' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('successful login remembers the profile for quick sign in', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'login' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertCookie(LogUserLogin::LAST_LOGIN_USER_COOKIE, (string) $user->getKey());
});

test('login screen can render a remembered profile password step', function () {
    $user = User::factory()->create([
        'name' => 'Samia Zheena Mae Joyce D.',
        'email' => 'samia@example.test',
    ]);

    activity('authentication')
        ->causedBy($user)
        ->event('login')
        ->createdAt(now()->subHours(3))
        ->log('Signed in');

    $response = $this
        ->withCookie(LogUserLogin::LAST_LOGIN_USER_COOKIE, (string) $user->getKey())
        ->get(route('login'));

    $response
        ->assertOk()
        ->assertSee('Welcome back')
        ->assertSee('Samia Zheena Mae Joyce D.')
        ->assertSee('Last signed in 3 hours ago')
        ->assertSee('Use another profile')
        ->assertSee('name="login"', false)
        ->assertSee('value="samia@example.test"', false)
        ->assertDontSee('Username or email address');
});

test('remembered profile can be skipped from the login screen', function () {
    $user = User::factory()->create();

    $response = $this
        ->withCookie(LogUserLogin::LAST_LOGIN_USER_COOKIE, (string) $user->getKey())
        ->get(route('login', ['another_profile' => 1]));

    $response
        ->assertOk()
        ->assertSee('Username or email address')
        ->assertDontSee('Use another profile');
});

test('users can authenticate using their username', function () {
    $user = User::factory()->create([
        'username' => 'johndoe',
    ]);

    $response = $this->post(route('login.store'), [
        'login' => $user->username,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'login' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('login');

    $this->assertGuest();
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login.store'), [
        'login' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response
        ->assertRedirect(route('home'))
        ->assertCookie(LogUserLogin::LAST_LOGIN_USER_COOKIE, (string) $user->getKey());

    $this->assertGuest();
});
