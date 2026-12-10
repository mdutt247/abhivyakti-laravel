<section id="cookie-consent" data-cookie-consent hidden
    class="fixed inset-x-4 bottom-4 z-50 max-w-3xl mx-auto literary-card border-t-4 border-t-primary shadow-2xl p-5 sm:p-6"
    role="dialog" aria-modal="false" aria-labelledby="cookie-consent-title" aria-describedby="cookie-consent-description">
    <div class="sm:flex sm:items-center sm:justify-between gap-6">
        <div>
            <h2 id="cookie-consent-title" class="font-serif font-semibold text-xl text-darkBlue">{{ __('ui.cookie_preferences') }}</h2>
            <p id="cookie-consent-description" class="mt-2 text-sm text-muted leading-relaxed">
                {{ __('ui.cookie_description', ['publication' => __('ui.brand_name')]) }}
                <a href="{{ route('legacy.cookies') }}" class="font-semibold text-primary hover:underline">{{ __('ui.read_cookie_policy') }}</a>.
            </p>
        </div>
        <div class="flex gap-3 mt-5 sm:mt-0 shrink-0">
            <button type="button" data-cookie-reject
                class="rounded-sm border border-border px-4 py-2 font-semibold text-sm hover:border-primary hover:text-primary transition">
                {{ __('ui.reject') }} @unless(app()->isLocale('en'))<span class="sr-only">Reject analytics</span>@endunless
            </button>
            <button type="button" data-cookie-accept
                class="rounded-sm bg-primary px-4 py-2 font-semibold text-sm text-white hover:bg-primary-dark transition">
                {{ __('ui.accept') }} @unless(app()->isLocale('en'))<span class="sr-only">Accept analytics</span>@endunless
            </button>
        </div>
    </div>
</section>
