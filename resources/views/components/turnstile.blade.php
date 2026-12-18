@props([
    'field' => 'cf-turnstile-response',
    'theme' => 'light',
])

@php
    $turnstileErrorBag = request()->hasSession()
        ? request()->session()->get('errors')
        : null;
    $turnstileError = $turnstileErrorBag instanceof \Illuminate\Support\ViewErrorBag
        ? $turnstileErrorBag->first($field)
        : null;
@endphp

@if(config('services.turnstile.enabled'))
    <div {{ $attributes->class(['turnstile-field']) }}>
        @if(config('services.turnstile.site_key'))
            <div
                class="cf-turnstile"
                data-sitekey="{{ config('services.turnstile.site_key') }}"
                data-theme="{{ $theme }}"
                data-size="flexible"
                data-response-field-name="{{ $field }}"
            ></div>
        @else
            <p class="text-sm text-red-600">{{ __('ui.turnstile_unavailable') }}</p>
        @endif

        @if($turnstileError)
            <p class="mt-1 text-sm text-red-600">{{ $turnstileError }}</p>
        @endif
    </div>
@endif
