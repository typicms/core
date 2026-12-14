@props(['backUrl', 'backLabel' => __('Back')])

<a class="btn-link text-decoration-none btn-sm p-0 theme-secondary" href="{{ $backUrl }}" title="{{ __('Back') }}">
    <i class="icon-arrow-left"></i>
    {{ $backLabel }}
</a>
