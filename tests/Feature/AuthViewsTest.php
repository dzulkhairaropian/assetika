<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('guest authentication pages render', function (string $url, string $title) {
    $this->get($url)->assertOk()->assertSee($title.' | Assetika', false);
})->with([
    ['/signin', 'Sign In'],
    ['/signup', 'Create Account'],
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

test('registration rejects mismatched passwords without creating an account', function () {
    $this->post('/signup', [
        'fname' => 'Test', 'lname' => 'User', 'email' => 'person@example.com',
        'password' => 'correct-password', 'password_confirmation' => 'different-password',
    ])->assertSessionHasErrors('password');

    expect(User::where('email', 'person@example.com')->exists())->toBeFalse();
});

test('registration accepts matching passwords', function () {
    Role::firstOrCreate(['name' => 'user']);
    $this->post('/signup', [
        'fname' => 'Test', 'lname' => 'User', 'email' => 'person@example.com',
        'password' => 'correct-password', 'password_confirmation' => 'correct-password',
    ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

    expect(User::where('email', 'person@example.com')->exists())->toBeTrue();
});
