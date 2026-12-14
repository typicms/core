<?php

declare(strict_types=1);

use TypiCMS\Modules\Core\Models\Page;
use TypiCMS\Modules\Core\Models\User;

beforeEach(function (): void {
    $this->superuser = User::factory()->create(['superuser' => true]);

    $this->home = Page::query()->create([
        'title' => ['en' => 'Home'],
        'slug' => ['en' => 'home-parent-test'],
        'status' => ['en' => 1],
        'is_home' => true,
    ]);
});

test('the page create form does not offer the home page as a parent', function (): void {
    $this->actingAs($this->superuser)
        ->get(route('admin::create-page'))
        ->assertOk()
        ->assertDontSee('<option value="'.$this->home->id.'"', false);
});

test('the menu link form still offers the home page', function (): void {
    expect(new Page()->allForSelect())->toHaveKey($this->home->id)
        ->and(new Page()->allForSelect(withHomePage: false))->not->toHaveKey($this->home->id);
});

test('a page cannot be stored under the home page', function (): void {
    $this->actingAs($this->superuser)
        ->post(route('admin::store-page'), [
            'title' => ['en' => 'Child'],
            'slug' => ['en' => 'child-of-home-test'],
            'parent_id' => $this->home->id,
        ])
        ->assertSessionHasErrors('parent_id');

    expect(Page::query()->where('parent_id', $this->home->id)->exists())->toBeFalse();
});

test('a page cannot be moved under the home page in the tree', function (): void {
    $page = Page::query()->create([
        'title' => ['en' => 'Page'],
        'slug' => ['en' => 'moved-under-home-test'],
        'status' => ['en' => 1],
    ]);

    $this->actingAs($this->superuser)
        ->postJson('/api/pages/sort', [
            'item' => [['id' => $page->id, 'parent_id' => $this->home->id]],
        ])
        ->assertUnprocessable();

    expect($page->fresh()->parent_id)->toBeNull();
});

test('the pages tree does not accept children on the home page', function (): void {
    $models = $this->actingAs($this->superuser)
        ->getJson('/api/pages?fields[pages]=id,parent_id,module,is_home,title')
        ->assertOk()
        ->json('models');

    expect(collect($models)->firstWhere('id', $this->home->id)['isLeaf'])->toBeTrue();
});
