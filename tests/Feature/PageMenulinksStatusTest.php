<?php

declare(strict_types=1);

use TypiCMS\Modules\Core\Models\Menu;
use TypiCMS\Modules\Core\Models\Menulink;
use TypiCMS\Modules\Core\Models\Page;
use TypiCMS\Modules\Core\Models\User;

beforeEach(function (): void {
    $menu = Menu::query()->create(['name' => 'page-menulinks-status-test', 'status' => ['en' => 1, 'fr' => 1]]);

    $this->page = Page::query()->create([
        'title' => ['en' => 'About', 'fr' => 'À propos'],
        'slug' => ['en' => 'about-menulinks-test', 'fr' => 'a-propos-menulinks-test'],
        'status' => ['en' => 1, 'fr' => 1],
    ]);

    $this->menulink = Menulink::query()->create([
        'menu_id' => $menu->id,
        'page_id' => $this->page->id,
        'title' => ['en' => 'About', 'fr' => 'À propos'],
        'status' => ['en' => 1, 'fr' => 1],
    ]);

    $this->superuser = User::factory()->create(['superuser' => true]);
});

test('the menu links of a page are listed with their status per locale', function (): void {
    $this->actingAs($this->superuser)
        ->getJson("/api/pages/{$this->page->id}/menulinks")
        ->assertOk()
        ->assertJsonPath('0.id', $this->menulink->id)
        ->assertJsonPath('0.menu', 'page-menulinks-status-test')
        ->assertJsonPath('0.status.en', 1)
        ->assertJsonPath('0.status.fr', 1);
});

test('the menu links of a page can be unpublished for one locale through the api', function (): void {
    $this->actingAs($this->superuser)
        ->patchJson("/api/pages/{$this->page->id}/menulinks", ['status' => ['fr' => 0]])
        ->assertOk();

    expect($this->menulink->refresh())
        ->getTranslation('status', 'en')->toBe(1)
        ->getTranslation('status', 'fr')->toBe(0);
});

test('updating a page from the admin form also updates the status of its menu links when asked', function (): void {
    $this->actingAs($this->superuser)
        ->put(route('admin::update-page', $this->page->id), [
            'title' => ['en' => 'About', 'fr' => 'À propos'],
            'slug' => ['en' => 'about-menulinks-test', 'fr' => 'a-propos-menulinks-test'],
            'status' => ['en' => 0, 'fr' => 1],
            'menulinks_status' => ['en' => 0],
        ])
        ->assertRedirect();

    expect($this->page->refresh()->getTranslation('status', 'en'))->toBe(0)
        ->and($this->menulink->refresh()->getTranslation('status', 'en'))->toBe(0)
        ->and($this->menulink->getTranslation('status', 'fr'))->toBe(1);
});

test('updating a page from the admin form leaves its menu links alone by default', function (): void {
    $this->actingAs($this->superuser)
        ->put(route('admin::update-page', $this->page->id), [
            'title' => ['en' => 'About', 'fr' => 'À propos'],
            'slug' => ['en' => 'about-menulinks-test', 'fr' => 'a-propos-menulinks-test'],
            'status' => ['en' => 0, 'fr' => 1],
        ])
        ->assertRedirect();

    expect($this->menulink->refresh()->getTranslation('status', 'en'))->toBe(1);
});

test('the menu links of a page cannot be updated without the update menulinks permission', function (): void {
    $this->actingAs(User::factory()->create())
        ->patchJson("/api/pages/{$this->page->id}/menulinks", ['status' => ['en' => 0]])
        ->assertForbidden();
});
