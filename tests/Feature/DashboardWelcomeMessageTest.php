<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use TypiCMS\Modules\Core\Models\User;

it('sanitizes a malicious welcome message before rendering it on the dashboard', function (): void {
    $this->withoutVite();

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('see dashboard');

    $payload = '<img src=x onerror="document.body.setAttribute(\'data-settings-xss\',\'1\')">';
    config(['typicms.welcome_message' => $payload, 'typicms.welcome_message_url' => '']);

    $this->actingAs($viewer)
        ->get(route('admin::dashboard'))
        ->assertOk()
        ->assertDontSee('onerror', false)
        ->assertDontSee('data-settings-xss', false);
});

it('keeps safe formatting in the welcome message', function (): void {
    $this->withoutVite();

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('see dashboard');

    config([
        'typicms.welcome_message' => '<p>Welcome <strong>back</strong></p>',
        'typicms.welcome_message_url' => '',
    ]);

    $this->actingAs($viewer)
        ->get(route('admin::dashboard'))
        ->assertOk()
        ->assertSee('<strong>back</strong>', false);
});

it('does not fetch a welcome message from a non-public address', function (string $url): void {
    $this->withoutVite();
    Http::fake();

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('see dashboard');

    config(['typicms.welcome_message' => 'Fallback', 'typicms.welcome_message_url' => $url]);

    $this->actingAs($viewer)
        ->get(route('admin::dashboard'))
        ->assertOk()
        ->assertSee('Fallback');

    Http::assertNothingSent();
})->with([
    'loopback' => 'http://127.0.0.1/',
    'link-local metadata' => 'http://169.254.169.254/latest/meta-data/',
    'shared address space' => 'http://100.100.100.200/',
    'benchmarking range' => 'http://198.18.0.1/',
    'protocol assignments' => 'http://192.0.0.1/',
    'not http' => 'file:///etc/passwd',
]);

it('does not follow a redirect from the welcome message url', function (): void {
    $this->withoutVite();
    Http::fake(['*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/'])]);

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('see dashboard');

    config(['typicms.welcome_message' => 'Fallback', 'typicms.welcome_message_url' => 'http://93.184.215.14/']);

    $this->actingAs($viewer)
        ->get(route('admin::dashboard'))
        ->assertOk()
        ->assertSee('Fallback');

    Http::assertSentCount(1);
    Http::assertSent(fn ($request): bool => $request->url() === 'http://93.184.215.14/');
});
