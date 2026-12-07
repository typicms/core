<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use TypiCMS\Modules\Core\Models\File;
use TypiCMS\Modules\Core\Models\User;

beforeEach(function (): void {
    Storage::fake('public');

    $this->document = File::query()->create([
        'type' => 'd',
        'name' => 'report.pdf',
        'path' => 'files/report.pdf',
        'extension' => 'pdf',
        'mimetype' => 'application/pdf',
    ]);

    $this->actingAs(User::factory()->create(['superuser' => true]));
});

test('the file form offers the website locales', function (): void {
    $this->get("/admin/files/{$this->document->id}/edit")
        ->assertOk()
        ->assertSee('name="locale"', false)
        ->assertSee('<option value="fr">FR</option>', false)
        ->assertDontSee('<option value="de">DE</option>', false);
});

test('the file form offers the configured locales', function (): void {
    config(['typicms.modules.files.locales' => ['de', 'tr']]);

    $this->get("/admin/files/{$this->document->id}/edit")
        ->assertOk()
        ->assertSee('<option value="tr">TR</option>', false)
        ->assertDontSee('<option value="fr">FR</option>', false);
});

test('a file locale can be set and cleared', function (): void {
    $this->putJson("/api/files/{$this->document->id}", ['name' => 'report.pdf', 'locale' => 'fr'])->assertOk();

    expect($this->document->refresh()->locale)->toBe('fr');

    $this->putJson("/api/files/{$this->document->id}", ['name' => 'report.pdf', 'locale' => ''])->assertOk();

    expect($this->document->refresh()->locale)->toBeNull();
});

test('a file locale must be one of the offered locales', function (): void {
    $this->putJson("/api/files/{$this->document->id}", ['name' => 'report.pdf', 'locale' => 'de'])
        ->assertJsonValidationErrors('locale');

    expect($this->document->refresh()->locale)->toBeNull();
});
