<?php

declare(strict_types=1);

namespace TypiCMS\Modules\Core\Http\Controllers;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\OneTimePasswords\Enums\ConsumeOneTimePasswordResult;
use TypiCMS\Modules\Core\Http\Requests\OneTimePasswordLoginRequest;
use TypiCMS\Modules\Core\Models\User;

final class AuthController extends Controller
{
    private ?string $email = null;

    public function showPasskeyLoginForm(): View
    {
        return view('public.users.login');
    }

    public function showOneTimePasswordLoginForm(): View
    {
        return view('public.users.login-otp');
    }

    public function showOneTimePasswordForm(): View
    {
        return view('public.users.login-code');
    }

    public function showExpiredOneTimePassword(): View|RedirectResponse
    {
        if (session()->missing('email')) {
            return to_route(app()->getLocale().'::otp-login');
        }

        return view('public.users.login-code-expired');
    }

    public function resendOneTimePassword(): RedirectResponse
    {
        if (session()->missing('email')) {
            return to_route(app()->getLocale().'::otp-login')
                ->with('status', __('Please enter your email address first.'));
        }

        $email = session('email');
        $this->email = is_string($email) ? $email : null;
        $user = $this->findUser();

        if ($user?->activated) {
            $user->sendOneTimePassword();
        }

        return to_route(app()->getLocale().'::login-code')
            ->with('status', __('A new one-time password has been sent to your email address.'));
    }

    public function showPasskeyCreationForm(): View|RedirectResponse
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user && $user->passkeys->isNotEmpty()) {
            return to_route('admin::dashboard');
        }

        return view('public.users.create-passkey');
    }

    protected function submitOneTimePasswordLoginForm(OneTimePasswordLoginRequest $request): RedirectResponse
    {
        $this->email = (string) $request->string('email');
        $user = $this->findUser();

        session(['email' => $this->email]);

        if ($user?->activated) {
            $user->sendOneTimePassword();
        }

        $status = config('mail.default') === 'log'
            ? __('An e-mail with the one-time password has been sent to the Laravel log file.')
            : __('A one-time password has been sent to your email address.');

        return to_route(app()->getLocale().'::login-code')
            ->withInput($request->only('email'))
            ->with('status', $status);
    }

    public function submitOneTimePassword(Request $request): RedirectResponse
    {
        if (session()->missing('email')) {
            return to_route(app()->getLocale().'::otp-login')
                ->with('status', __('Please enter your email address first.'));
        }

        $email = session('email');
        $this->email = is_string($email) ? $email : null;
        session()->forget('email');
        $user = $this->findUser();

        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'one_time_password' => ConsumeOneTimePasswordResult::NoOneTimePasswordsFound->validationMessage(),
            ]);
        }

        Validator::make($request->only('one_time_password'), [
            'one_time_password' => ['required', 'string'],
        ])->validate();

        $result = $user->consumeOneTimePassword((string) $request->string('one_time_password'));

        if ($result === ConsumeOneTimePasswordResult::OneTimePasswordExpired) {
            session(['email' => $this->email]);

            return to_route(app()->getLocale().'::otp-expired');
        }

        if (! $result->isOk()) {
            throw ValidationException::withMessages(['one_time_password' => $result->validationMessage()]);
        }

        if (! $user->activated) {
            return to_route(app()->getLocale().'::otp-login')->withErrors(['email' => __(
                'Your account is not activated.',
            )]);
        }

        auth()->login($user);

        if ($user->passkeys->isEmpty()) {
            return to_route(app()->getLocale().'::create-passkey');
        }

        return to_route('admin::dashboard');
    }

    protected function findUser(): ?User
    {
        $authenticatableModel = config('auth.providers.users.model');

        if (! is_string($authenticatableModel) || ! is_a($authenticatableModel, User::class, true)) {
            $authenticatableModel = User::class;
        }

        return $authenticatableModel::query()->where('email', $this->email)->first();
    }

    public function logout(Request $request): RedirectResponse|JsonResponse
    {
        $this->guard()->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return $request->wantsJson() ? new JsonResponse([], 204) : redirect('/');
    }

    protected function guard(): StatefulGuard|Guard
    {
        return Auth::guard();
    }
}
