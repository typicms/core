<?php

declare(strict_types=1);

namespace TypiCMS\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class UserPrefs
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        // set current user preferences to Config
        $user = $request->user();
        if ($user) {
            Config::set('typicms.user', $user->preferences);
        }

        return $next($request);
    }
}
