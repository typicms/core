<?php

declare(strict_types=1);

namespace TypiCMS\Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use TypiCMS\Modules\Core\Http\Requests\PageFormRequest;
use TypiCMS\Modules\Core\Models\Page;

final class PagesAdminController extends BaseAdminController
{
    public function index(): View
    {
        return view('admin.pages.index');
    }

    public function create(Request $request): View
    {
        $model = new Page;
        $model->parent_id = $request->integer('parent_id') ?: null;

        return view('admin.pages.create', ['model' => $model]);
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.edit', ['model' => $page]);
    }

    public function store(PageFormRequest $request): RedirectResponse
    {
        /** @var array<string, mixed> $attributes */
        $attributes = $request->safe()->except('menulinks_status');

        $page = Page::query()->create($attributes);

        return $this->redirect($request, $page)->withMessage(__('Item successfully created.'));
    }

    public function update(Page $page, PageFormRequest $request): RedirectResponse
    {
        /** @var array<string, mixed> $attributes */
        $attributes = $request->safe()->except('menulinks_status');

        $page->update($attributes);

        if ($request->filled('menulinks_status') && $request->user()?->can('update menulinks')) {
            /** @var array<string, bool|int|string> $statusByLocale */
            $statusByLocale = $request->array('menulinks_status');

            $page->updateMenulinksStatus($statusByLocale);
        }

        return $this->redirect($request, $page)->withMessage(__('Item successfully updated.'));
    }

    public function notFound(): never
    {
        abort(404);
    }
}
