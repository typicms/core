@if ($message = session('status'))
    <p class="alert theme-info" role="alert">{{ $message }}</p>
@endif
