<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Spatie\OneTimePasswords\Notifications\OneTimePasswordNotification;
use TypiCMS\Modules\Core\Models\User;

beforeEach(function (): void {
    Notification::fake();
    $this->user = User::query()->firstOrFail();
    $this->user->update(['activated' => true]);
});

test('an expired one-time password leads to a page to get a new one', function (): void {
    $password = $this->user->createOneTimePassword()->password;
    $this->travel(1)->hour();

    $this->withSession(['email' => $this->user->email])
        ->post('/en/otp-login-code', ['one_time_password' => $password])
        ->assertRedirect('/en/otp-expired');

    $this->get('/en/otp-expired')
        ->assertOk()
        ->assertSee('action="'.route('en::resend-one-time-password').'"', false);

    $this->assertGuest();
});

test('a new one-time password is sent to the email of the expired one', function (): void {
    $this->withSession(['email' => $this->user->email])
        ->post('/en/otp-resend')
        ->assertRedirect('/en/otp-login-code')
        ->assertSessionHas('email', $this->user->email);

    Notification::assertSentTo($this->user, OneTimePasswordNotification::class);
});

test('the expired page and the resend need the email first', function (): void {
    $this->get('/en/otp-expired')->assertRedirect('/en/otp-login');
    $this->post('/en/otp-resend')->assertRedirect('/en/otp-login');

    Notification::assertNothingSent();
});

test('an incorrect one-time password stays on the code form', function (): void {
    $this->user->createOneTimePassword();

    $this->withSession(['email' => $this->user->email])
        ->from('/en/otp-login-code')
        ->post('/en/otp-login-code', ['one_time_password' => 'wrong!'])
        ->assertRedirect('/en/otp-login-code')
        ->assertSessionHasErrors('one_time_password');
});
