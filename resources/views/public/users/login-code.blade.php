@use(Spatie\OneTimePasswords\Support\PasswordGenerators\NumericOneTimePasswordGenerator)

@php
    $length = config()->integer('one-time-passwords.password_length', 6);
    $numeric = is_a((string) config('one-time-passwords.password_generator'), NumericOneTimePasswordGenerator::class, true);
@endphp

<x-core::layouts.auth :title="__('Login')">
    <div id="login" class="container-login auth auth-sm">
        <x-core::auth-header />

        {!! BootForm::open()->action(route(app()->getLocale() . '::submit-one-time-password'))->addClass('auth-form') !!}

        <h1 class="auth-title">{{ __('Enter your one-time password') }}</h1>

        <x-core::status />

        <div class="mb-3">
            <label class="form-label" for="one_time_password">{{ __('One time password') }}</label>
            <div
                @class(['otp otp-lg', 'is-invalid' => $errors->has('one_time_password')])
                data-bs-otp
                data-bs-type="{{ $numeric ? 'numeric' : 'alphanumeric' }}"
            >
                <input
                    type="text"
                    class="otp-input"
                    id="one_time_password"
                    name="one_time_password"
                    maxlength="{{ $length }}"
                    inputmode="{{ $numeric ? 'numeric' : 'text' }}"
                    pattern="{{ $numeric ? '[0-9]' : '[0-9A-Za-z]' }}{{ '{' . $length . '}' }}"
                    autocomplete="one-time-code"
                    autofocus
                    required
                    @error('one_time_password') aria-invalid="true" aria-describedby="one_time_password_error" @enderror
                />
            </div>
            @error('one_time_password')
                <div class="invalid-feedback d-block" id="one_time_password_error">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-grid mb-5">
            <x-bootform::submit :value="__('Submit')" type="btn-solid theme-primary" class="btn-lg" />
        </div>

        {!! BootForm::close() !!}

        <x-core::back-to-website-link />
    </div>
</x-core::layouts.auth>
