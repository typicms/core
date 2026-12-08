<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use TypiCMS\Modules\Core\Http\Controllers\FeedController;
use TypiCMS\Modules\Core\Http\Controllers\SearchPublicController;
use TypiCMS\Modules\Core\Models\Page;
use TypiCMS\Modules\Core\Models\User;
use TypiCMS\Modules\News\Models\News;

beforeEach(function (): void {
    app()->setLocale('en');
});

test('search does not return private pages to guests', function (): void {
    Page::query()->create([
        'title' => ['en' => 'Visible public page MARKERPUB'],
        'slug' => ['en' => 'visible-public-page-markerpub'],
        'status' => ['en' => '1'],
        'private' => false,
    ]);

    Page::query()->create([
        'title' => ['en' => 'Secret private page MARKERPRIV'],
        'slug' => ['en' => 'secret-private-page-markerpriv'],
        'status' => ['en' => '1'],
        'private' => true,
    ]);

    $search = fn (string $query): array => app(SearchPublicController::class)
        ->search(Request::create('/', 'GET', ['query' => $query]))
        ->getData();

    expect($search('MARKERPUB')['count'])->toBe(1)
        ->and($search('MARKERPRIV')['count'])->toBe(0);

    $this->actingAs(User::factory()->create());

    expect($search('MARKERPRIV')['count'])->toBe(1);
});

test('feed of a module linked to a private page is not served to guests', function (): void {
    if (! class_exists(News::class)) {
        $this->markTestSkipped('The news module is not installed.');
    }

    config()->set('typicms.modules.testfeed', ['has_feed' => true, 'model' => News::class]);

    $page = Page::query()->create([
        'module' => 'testfeed',
        'title' => ['en' => 'Internal news MARKER'],
        'slug' => ['en' => 'internal-news-marker'],
        'status' => ['en' => '1'],
        'body' => ['en' => 'Private body MARKER'],
        'private' => true,
    ]);

    app()->instance('typicms.routes', collect([$page]));

    expect(fn () => app(FeedController::class)('testfeed'))->toThrow(NotFoundHttpException::class);

    $this->actingAs(User::factory()->create());

    expect(app(FeedController::class)('testfeed')->toResponse(request())->getContent())
        ->toContain('Internal news MARKER');
});
