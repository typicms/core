<?php

declare(strict_types=1);

use TypiCMS\Modules\Core\Models\User;

test('the login screens offer a developer login where login links are allowed', function (string $uri): void {
    config(['login-link.allowed_environments' => ['testing']]);

    $this->get($uri)
        ->assertOk()
        ->assertSee('action="'.route('loginLinkLogin').'"', false)
        ->assertSee('Developer login');
})->with(['/en/login', '/en/otp-login']);

test('the login screens hide the developer login elsewhere', function (): void {
    config(['login-link.allowed_environments' => ['local']]);

    $this->get('/en/otp-login')
        ->assertOk()
        ->assertDontSee('Developer login');
});

test('the developer login signs in a superuser and opens the dashboard', function (): void {
    config(['login-link.allowed_environments' => ['testing']]);
    $superuser = User::query()->where('superuser', true)->firstOrFail();

    $this->post(route('loginLinkLogin'), [
        'user_attributes' => json_encode(['superuser' => true]),
        'redirect_url' => route('admin::dashboard'),
    ])->assertRedirect(route('admin::dashboard'));

    $this->assertAuthenticatedAs($superuser);
});

test('the developer login signs in the first user when there is no superuser', function (): void {
    config(['login-link.allowed_environments' => ['testing']]);
    User::query()->where('superuser', true)->update(['superuser' => false]);
    $firstUser = User::query()->firstOrFail();

    $this->get('/en/otp-login')
        ->assertOk()
        ->assertSee('name="user_attributes" value="[]"', false);

    $this->post(route('loginLinkLogin'), [
        'user_attributes' => json_encode([]),
        'redirect_url' => route('admin::dashboard'),
    ])->assertRedirect(route('admin::dashboard'));

    $this->assertAuthenticatedAs($firstUser);
});
