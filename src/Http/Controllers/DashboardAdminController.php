<?php

declare(strict_types=1);

namespace TypiCMS\Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\IpUtils;
use TypiCMS\Modules\Core\Support\HtmlSanitizer;

final class DashboardAdminController extends BaseAdminController
{
    public function index(): RedirectResponse
    {
        return redirect(route('admin::dashboard'));
    }

    public function dashboard(): View
    {
        $welcomeMessage = $this->fetchWelcomeMessage();

        return view('admin.dashboard.show', ['welcomeMessage' => $welcomeMessage]);
    }

    private function fetchWelcomeMessage(): string
    {
        $sanitizer = new HtmlSanitizer;
        $welcomeMessage = config('typicms.welcome_message');
        $fallback = $sanitizer->sanitize(is_string($welcomeMessage) ? $welcomeMessage : '');
        $welcomeMessageUrl = config('typicms.welcome_message_url');
        $url = is_string($welcomeMessageUrl) ? $welcomeMessageUrl : '';

        if ($url === '' || ! $this->isAllowedUrl($url)) {
            return $fallback;
        }

        $response = rescue(fn () => Http::timeout(2)
            ->withoutRedirecting()
            ->get($url));

        if ($response === null || ! $response->successful()) {
            return $fallback;
        }

        return $sanitizer->sanitize($response->body());
    }

    private function isAllowedUrl(string $url): bool
    {
        $parsed = parse_url($url);

        if (! isset($parsed['scheme'], $parsed['host'])) {
            return false;
        }

        if (! in_array($parsed['scheme'], ['http', 'https'], true)) {
            return false;
        }

        $ip = gethostbyname($parsed['host']);

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        return ! IpUtils::isPrivateIp($ip);
    }
}
