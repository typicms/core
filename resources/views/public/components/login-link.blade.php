@use(TypiCMS\Modules\Core\Models\User)

@if (class_exists('Spatie\LoginLink\LoginLinkServiceProvider'))
    <div class="auth-form pt-0">
        <x-dynamic-component
            component="login-link"
            class="btn-solid theme-warning btn-lg w-100"
            :label="__('Developer login')"
            :user-attributes="User::query()->where('superuser', true)->exists() ? ['superuser' => true] : []"
            :redirect-url="route('admin::dashboard')"
        />
    </div>
@endif
