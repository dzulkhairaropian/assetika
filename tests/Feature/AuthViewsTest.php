<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('guest authentication pages render', function (string $url, string $title) {
    $this->get($url)->assertOk()->assertSee($title.' | Assetika', false);
})->with([
    ['/signin', 'Sign In'],
    ['/forgot-password', 'Forgot Password'],
    ['/reset-password/example?email=person@example.com', 'Reset Password'],
]);

test('reset link errors are visible and offer a recovery path', function () {
    User::factory()->create(['email' => 'person@example.com']);
    $this->from('/reset-password/invalid?email=person@example.com')->post('/reset-password', [
        'token' => 'invalid', 'email' => 'person@example.com',
        'password' => 'new-password', 'password_confirmation' => 'new-password',
    ])->assertSessionHasErrors('email');

    $this->withViewErrors(['email' => 'This password reset token is invalid.'])
        ->view('auth.reset-password', ['token' => 'invalid', 'email' => 'person@example.com'])
        ->assertSee('This password reset token is invalid.')
        ->assertSee('Request a new reset link');
});

test('public registration is unavailable and cannot create a user', function () {
    expect(Route::has('register'))->toBeFalse();
    $this->get('/signup')->assertNotFound();
    $this->post('/signup', [
        'fname' => 'Test', 'lname' => 'User', 'email' => 'person@example.com',
        'password' => 'correct-password', 'password_confirmation' => 'correct-password',
    ])->assertNotFound();

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'person@example.com']);
});

test('existing active users can still sign in', function () {
    $user = User::factory()->create(['is_active' => true, 'password' => bcrypt('correct-password')]);

    $this->post('/signin', ['email' => $user->email, 'password' => 'correct-password'])
        ->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
});
