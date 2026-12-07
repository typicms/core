<?php

declare(strict_types=1);

namespace TypiCMS\Modules\Core\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Spatie\MarkdownResponse\Attributes\DoNotProvideMarkdown;
use TypiCMS\Modules\Core\Models\Menu;
use TypiCMS\Modules\Core\Models\Menulink;
use TypiCMS\Modules\Core\Models\Page;

final class LlmsTxtController extends Controller
{
    #[DoNotProvideMarkdown]
    public function __invoke(): Response
    {
        $content = Cache::remember('llms-txt', 3600, fn (): string => $this->generateContent());

        return response($content, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
        ]);
    }

    private function generateContent(): string
    {
        $lines = [];

        $lines[] = '# '.websiteTitle();
        $lines[] = '';

        foreach (enabledLocales() as $locale) {
            $lines[] = '## '.mb_strtoupper($locale);
            $lines[] = '';

            $lines[] = '### Key Pages';
            $lines[] = '';

            $sectionPages = $this->getSectionPages($locale);
            foreach ($sectionPages as $label => $url) {
                $lines[] = "- [{$label}]({$url})";
            }

            $lines[] = '';

            $lines = $this->addLatestModuleItems($lines, $locale);
        }

        return implode("\n", $lines);
    }

    /** @return array<string, string> */
    private function getSectionPages(string $locale): array
    {
        $pages = [];

        /** @var Page|null $homePage */
        $homePage = Page::query()
            ->published()
            ->where('private', false)
            ->where('is_home', true)
            ->first();

        if ($homePage) {
            $pages['Home'] = $homePage->url($locale);
        }

        $menuNames = (array) config('typicms.llms_txt.menus', []);
        $menus = Menu::query()
            ->published()
            ->whereIn('name', $menuNames)
            ->get();

        foreach ($menus as $menu) {
            $menulinks = Menulink::query()
                ->where('menu_id', $menu->id)
                ->whereNull('parent_id')
                ->published()
                ->orderBy('position')
                ->with('page')
                ->get();

            foreach ($menulinks as $menulink) {
                $page = $menulink->page;
                if ($page instanceof Page && ! $page->isPrivate() && $page->isPublished($locale)) {
                    $title = $page->translate('title', $locale);
                    if (is_string($title) && $title !== '') {
                        $pages[$title] = $page->url($locale);
                    }
                }
            }
        }

        return $pages;
    }

    /**
     * @param  array<int, string>  $lines
     * @return array<int, string>
     */
    private function addLatestModuleItems(array $lines, string $locale): array
    {
        foreach ((array) config('typicms.modules') as $moduleName => $properties) {
            if (! is_string($moduleName) || ! is_array($properties) || ! ($properties['llms_txt'] ?? false)) {
                continue;
            }

            $modelClass = $properties['model'] ?? null;
            if (! is_string($modelClass)) {
                continue;
            }

            if (! is_subclass_of($modelClass, Model::class)) {
                continue;
            }

            if (! method_exists($modelClass, 'published')) {
                continue;
            }

            $page = getPageLinkedToModule($moduleName);
            if (! $page instanceof Page) {
                continue;
            }

            if ($page->isPrivate()) {
                continue;
            }

            if (! $page->isPublished($locale)) {
                continue;
            }

            $itemLines = [];

            foreach ($this->latestPublishedItems($modelClass, $locale) as $item) {
                if (! method_exists($item, 'isPublished') || $item->isPublished($locale) !== true) {
                    continue;
                }

                $url = method_exists($item, 'url') ? $item->url($locale) : null;
                $title = $this->getTitle($item, $locale);

                if (is_string($url) && $url !== '' && $title) {
                    $itemLines[] = "- [{$title}]({$url})";
                }
            }

            if ($itemLines === []) {
                continue;
            }

            $pageTitle = $page->translate('title', $locale);
            $lines[] = '### '.(is_string($pageTitle) ? $pageTitle : '');
            $lines[] = '';
            array_push($lines, ...$itemLines);
            $lines[] = '';
        }

        return $lines;
    }

    /**
     * The published scope filters on the current locale.
     *
     * @param  class-string<Model>  $modelClass
     * @return Collection<int, Model>
     */
    private function latestPublishedItems(string $modelClass, string $locale): Collection
    {
        $currentLocale = app()->getLocale();
        app()->setLocale($locale);

        try {
            return $modelClass::query()
                ->tap(fn (Builder $query) => $query->scopes(['published']))
                ->latest()
                ->take(20)
                ->get();
        } finally {
            app()->setLocale($currentLocale);
        }
    }

    private function getTitle(Model $item, string $locale): ?string
    {
        if (method_exists($item, 'isTranslatableAttribute') && method_exists($item, 'translate') && $item->isTranslatableAttribute('title')) {
            $title = $item->translate('title', $locale);
        } else {
            $title = $item->title ?? null;
        }

        return is_string($title) && $title !== '' ? $title : null;
    }
}
