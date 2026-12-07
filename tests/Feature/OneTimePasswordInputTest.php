<?php

declare(strict_types=1);

use TypiCMS\Modules\Core\Models\User;

test('the one-time password is typed in a bootstrap otp input sized to the password', function (): void {
    config(['one-time-passwords.password_length' => 8]);

    $this->get('/en/otp-login-code')
        ->assertOk()
        ->assertSee('data-bs-otp', false)
        ->assertSee('data-bs-type="numeric"', false)
        ->assertSee('name="one_time_password"', false)
        ->assertSee('maxlength="8"', false)
        ->assertSee('pattern="[0-9]{8}"', false)
        ->assertSee('autocomplete="one-time-code"', false);
});

test('a rejected one-time password marks the otp input as invalid', function (): void {
    $user = User::query()->firstOrFail();

    $this->withSession(['email' => $user->email])
        ->from('/en/otp-login-code')
        ->followingRedirects()
        ->post('/en/otp-login-code', ['one_time_password' => '000000'])
        ->assertOk()
        ->assertSee('class="otp otp-lg is-invalid"', false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('id="one_time_password_error"', false);
});
