<?php

declare(strict_types=1);

use TypiCMS\Modules\Core\Models\Setting;
use TypiCMS\Modules\Core\Models\User;
use TypiCMS\Modules\Core\Providers\ModuleServiceProvider;

function settingsEditor(): User
{
    $editor = User::factory()->create();
    $editor->givePermissionTo('update settings');

    return $editor;
}

it('stores the settings of the settings form', function (): void {
    $this->actingAs(settingsEditor())
        ->post(route('admin::update-settings'), [
            'en' => ['website_title' => 'My site', 'status' => '1'],
            'contact_email' => 'info@example.com',
        ])
        ->assertRedirect();

    expect(Setting::query()->where(['group_name' => 'en', 'key_name' => 'website_title'])->value('value'))->toBe('My site')
        ->and(Setting::query()->where(['group_name' => 'config', 'key_name' => 'contact_email'])->value('value'))->toBe('info@example.com');
});

it('refuses to store server configuration', function (array $payload): void {
    $count = Setting::query()->count();

    $this->actingAs(settingsEditor())
        ->post(route('admin::update-settings'), $payload)
        ->assertRedirect();

    expect(Setting::query()->count())->toBe($count);
})->with([
    'registration' => [['registration' => ['allowed' => '1', 'activated' => '1', 'role' => 'Administrator']]],
    'modules' => [['modules' => '']],
    'welcome message url' => [['welcome_message_url' => 'http://169.254.169.254/']],
    'authorized ips' => [['authorized_ips' => ['1.2.3.4']]],
    'locales' => [['locales' => ['xx' => 'xx_XX']]],
    'unknown key in a locale group' => [['en' => ['template_dir' => '/tmp']]],
    'unknown locale' => [['xx' => ['website_title' => 'Title']]],
    'the allowlist itself' => [['settings' => ['global' => 'registration']]],
]);

it('stores a key the project adds to the allowlist', function (): void {
    config(['typicms.settings.global' => [...config('typicms.settings.global'), 'opening_hours']]);
    config(['typicms.settings.localized' => [...config('typicms.settings.localized'), 'footer_text']]);

    $this->actingAs(settingsEditor())
        ->post(route('admin::update-settings'), [
            'opening_hours' => '9-17',
            'en' => ['footer_text' => 'Footer'],
        ])
        ->assertRedirect();

    expect(Setting::query()->where(['group_name' => 'config', 'key_name' => 'opening_hours'])->value('value'))->toBe('9-17')
        ->and(Setting::query()->where(['group_name' => 'en', 'key_name' => 'footer_text'])->value('value'))->toBe('Footer');
});

it('ignores rows of server configuration already stored when merging the settings', function (): void {
    $registration = config('typicms.registration');
    $modules = config('typicms.modules');

    Setting::query()->create(['group_name' => 'registration', 'key_name' => 'role', 'value' => 'Administrator']);
    Setting::query()->create(['group_name' => 'config', 'key_name' => 'modules', 'value' => '']);
    Setting::query()->create(['group_name' => 'config', 'key_name' => 'welcome_message_url', 'value' => 'http://169.254.169.254/']);

    app()->register(ModuleServiceProvider::class, true);

    expect(config('typicms.registration'))->toBe($registration)
        ->and(config('typicms.modules'))->toBe($modules)
        ->and(config('typicms.welcome_message_url'))->not->toBe('http://169.254.169.254/');
});
