<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use TypiCMS\Modules\Core\Models\Menu;
use TypiCMS\Modules\Core\Models\Menulink;
use TypiCMS\Modules\Core\Models\Page;
use TypiCMS\Modules\News\Models\News;

test('llms.txt does not list private pages linked in a menu', function (): void {
    $menu = Menu::query()->firstOrCreate(['name' => 'primary'], ['status' => ['en' => '1']]);
    $menu->update(['status' => array_fill_keys(locales(), '1')]);

    $publicPage = Page::query()->create([
        'title' => ['en' => 'Visible public page'],
        'slug' => ['en' => 'visible-public-page'],
        'status' => ['en' => '1'],
        'private' => false,
    ]);

    $privatePage = Page::query()->create([
        'title' => ['en' => 'Secret private page'],
        'slug' => ['en' => 'secret-private-page'],
        'status' => ['en' => '1'],
        'private' => true,
    ]);

    foreach ([$publicPage, $privatePage] as $page) {
        Menulink::query()->create([
            'menu_id' => $menu->id,
            'page_id' => $page->id,
            'title' => ['en' => $page->title],
            'status' => ['en' => '1'],
        ]);
    }

    Cache::forget('llms-txt');

    $this->get('/llms.txt')
        ->assertOk()
        ->assertSee('Visible public page')
        ->assertDontSee('Secret private page')
        ->assertDontSee('secret-private-page');
});

test('llms.txt lists the latest items published in each locale', function (): void {
    if (! class_exists(News::class)) {
        $this->markTestSkipped('The news module is not installed.');
    }

    if (! Page::query()->where('module', 'news')->exists()) {
        Page::query()->create([
            'module' => 'news',
            'title' => array_fill_keys(locales(), 'News'),
            'slug' => array_fill_keys(locales(), 'news'),
            'status' => array_fill_keys(locales(), '1'),
            'position' => 999,
        ]);
    }

    $news = function (string $locale, string $title, string $date): void {
        News::query()->create([
            'date' => $date,
            'title' => [$locale => $title],
            'slug' => [$locale => Str::slug($title)],
            'status' => [$locale => '1'],
        ]);
    };

    $news('fr', 'Actualité en français', '2020-01-01');

    foreach (range(1, 20) as $number) {
        $news('en', "English news {$number}", '2021-01-01');
    }

    Cache::forget('llms-txt');

    $this->get('/llms.txt')
        ->assertOk()
        ->assertSee('Actualité en français')
        ->assertSee('English news 20');
});
