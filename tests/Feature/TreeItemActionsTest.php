<?php

declare(strict_types=1);

use TypiCMS\Modules\Core\Models\Menu;
use TypiCMS\Modules\Core\Models\Menulink;
use TypiCMS\Modules\Core\Models\Page;
use TypiCMS\Modules\Core\Models\PageSection;
use TypiCMS\Modules\Core\Models\User;

beforeEach(function (): void {
    $this->superuser = User::factory()->create(['superuser' => true]);
});

test('a page is duplicated unpublished, with its sections and a unique uri', function (): void {
    $parent = Page::query()->create([
        'title' => ['en' => 'Parent'],
        'slug' => ['en' => 'parent-duplication-test'],
        'status' => ['en' => 1],
    ]);

    $page = Page::query()->create([
        'title' => ['en' => 'Child'],
        'slug' => ['en' => 'child-duplication-test'],
        'status' => ['en' => 1],
    ]);
    $page->update(['parent_id' => $parent->id]);

    PageSection::query()->create([
        'page_id' => $page->id,
        'template' => 'default',
        'title' => ['en' => 'Section'],
        'status' => ['en' => 1],
    ]);

    $this->actingAs($this->superuser)
        ->postJson("/api/pages/{$page->id}/duplicate")
        ->assertOk();

    $copy = Page::query()->latest('id')->first();

    expect($copy->id)->not->toBe($page->id)
        ->and($copy->getTranslation('title', 'en'))->toBe('Child')
        ->and($copy->getTranslations('status'))->toBe([])
        ->and($copy->is_home)->toBeFalse()
        ->and($copy->getTranslation('uri', 'en'))->toBe('parent-duplication-test/child-duplication-test-1')
        ->and($copy->sections)->toHaveCount(1);
});

test('a menu link is duplicated unpublished', function (): void {
    $menu = Menu::query()->create(['name' => 'menulink-duplication-test', 'status' => ['en' => 1]]);

    $menulink = Menulink::query()->create([
        'menu_id' => $menu->id,
        'title' => ['en' => 'Link'],
        'status' => ['en' => 1],
    ]);

    $this->actingAs($this->superuser)
        ->postJson("/api/menus/{$menu->id}/menulinks/{$menulink->id}/duplicate")
        ->assertOk();

    $copy = Menulink::query()->latest('id')->first();

    expect($copy->id)->not->toBe($menulink->id)
        ->and($copy->menu_id)->toBe($menu->id)
        ->and($copy->getTranslation('title', 'en'))->toBe('Link')
        ->and($copy->getTranslations('status'))->toBe([]);
});

test('duplicating a page requires the create permission', function (): void {
    $page = Page::query()->create([
        'title' => ['en' => 'Page'],
        'slug' => ['en' => 'permission-duplication-test'],
        'status' => ['en' => 1],
    ]);

    $this->actingAs(User::factory()->create())
        ->postJson("/api/pages/{$page->id}/duplicate")
        ->assertForbidden();
});

test('the page create form preselects the parent page given in the query string', function (): void {
    $parent = Page::query()->create([
        'title' => ['en' => 'Parent'],
        'slug' => ['en' => 'parent-create-child-test'],
        'status' => ['en' => 1],
    ]);

    $this->actingAs($this->superuser)
        ->get(route('admin::create-page', ['parent_id' => $parent->id]))
        ->assertOk()
        ->assertSee('<option value="'.$parent->id.'" selected', false);
});

test('the page create form opens without a parent page', function (): void {
    $this->actingAs($this->superuser)
        ->get(route('admin::create-page'))
        ->assertOk()
        ->assertSee('name="parent_id"', false);
});

test('the menu link create form presets the parent menu link given in the query string', function (): void {
    $menu = Menu::query()->create(['name' => 'menulink-create-child-test', 'status' => ['en' => 1]]);

    $parent = Menulink::query()->create([
        'menu_id' => $menu->id,
        'title' => ['en' => 'Parent'],
        'status' => ['en' => 1],
    ]);

    $this->actingAs($this->superuser)
        ->get(route('admin::create-menulink', ['menu' => $menu->id, 'parent_id' => $parent->id]))
        ->assertOk()
        ->assertSee('name="parent_id" value="'.$parent->id.'"', false);
});

test('the menu link create form opens without a parent menu link', function (): void {
    $menu = Menu::query()->create(['name' => 'menulink-create-root-test', 'status' => ['en' => 1]]);

    $this->actingAs($this->superuser)
        ->get(route('admin::create-menulink', ['menu' => $menu->id]))
        ->assertOk();
});
