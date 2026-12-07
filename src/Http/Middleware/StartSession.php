<?php

declare(strict_types=1);

namespace TypiCMS\Modules\Core\Http\Middleware;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession as BaseStartSession;
use Override;

/**
 * Store the previous url of a module page as it was requested, not as the
 * internal path RewriteModuleUri routed it to, so redirect()->back() after
 * a failed form lands on a reachable url.
 */
class StartSession extends BaseStartSession
{
    /** @param Session $session */
    #[Override]
    protected function storeCurrentUrl(Request $request, $session): void
    {
        parent::storeCurrentUrl(RewriteModuleUri::onPublicUri($request) ?? $request, $session);
    }
}
