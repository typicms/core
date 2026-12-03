<?php

declare(strict_types=1);

namespace TypiCMS\Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use TypiCMS\Modules\Core\Models\Page;

final class PageMenulinksApiController extends BaseApiController
{
    /** @return Collection<int, array{
     *     id: int,
     *     menu: string,
     *     title: array<string, string>,
     *     status: array<string, int>
     * }> */
    public function index(Page $page): Collection
    {
        return $page->menulinksWithStatus();
    }

    public function update(Page $page, Request $request): void
    {
        $validated = $request->validate([
            'status' => ['required', 'array'],
            'status.*' => ['boolean'],
        ]);

        $page->updateMenulinksStatus($validated['status']);
    }
}
