@props([
    'field' => 'cf-turnstile-response',
    'theme' => 'light',
])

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

        @error($field)
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
@endif
