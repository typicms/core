<?php

declare(strict_types=1);

use TypiCMS\Modules\Events\Models\Event;
use TypiCMS\Modules\News\Models\News;

beforeEach(function (): void {
    app()->setLocale('en');
    $this->obLevel = ob_get_level();
});

afterEach(function (): void {
    while (ob_get_level() > $this->obLevel) {
        ob_end_clean();
    }
});

test('news summary is escaped and keeps its line breaks', function (): void {
    if (! class_exists(News::class)) {
        $this->markTestSkipped('The news module is not installed.');
    }

    $news = News::query()->create([
        'date' => now(),
        'title' => ['en' => 'Escaped summary'],
        'slug' => ['en' => 'escaped-summary'],
        'status' => ['en' => '1'],
        'summary' => ['en' => "<script>alert('xss')</script>\nSecond line"],
    ]);

    $this->get($news->url('en'))
        ->assertOk()
        ->assertDontSee("<script>alert('xss')</script>", false)
        ->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;<br />', false);
});

test('event address is escaped and keeps its line breaks', function (): void {
    if (! class_exists(Event::class)) {
        $this->markTestSkipped('The events module is not installed.');
    }

    $event = Event::query()->create([
        'start_date' => now()->addWeek(),
        'end_date' => now()->addWeek(),
        'title' => ['en' => 'Escaped address'],
        'slug' => ['en' => 'escaped-address'],
        'status' => ['en' => '1'],
        'registration_form' => false,
        'address' => ['en' => "<script>alert('xss')</script>\nSecond line"],
    ]);

    $this->get($event->url('en'))
        ->assertOk()
        ->assertDontSee("<script>alert('xss')</script>", false)
        ->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;<br />', false);
});
