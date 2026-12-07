<x-core::layouts.auth :title="__('Login')">
    <div id="login" class="container-login auth auth-sm">
        <x-core::auth-header />

        {!! BootForm::open()->action(route(app()->getLocale() . '::resend-one-time-password'))->addClass('auth-form') !!}

        <h1 class="auth-title">{{ __('Your one-time password has expired') }}</h1>

        <p class="text-center">{{ __('Send a new one-time password to :email.', ['email' => session('email')]) }}</p>

        <div class="d-grid mb-5">
            <x-bootform::submit
                :value="__('Send a new one-time password')"
                type="btn-solid theme-primary"
                class="btn-lg"
            />
        </div>

        {!! BootForm::close() !!}

        <x-core::back-to-website-link />
    </div>
</x-core::layouts.auth>
