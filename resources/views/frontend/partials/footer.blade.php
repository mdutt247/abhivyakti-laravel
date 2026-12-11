<footer class="relative bg-[#29231f] text-white mt-10 overflow-hidden border-t-4 border-accent">
    <div class="absolute bottom-[-50px] right-[-50px] w-60 h-60 bg-primary/40 rounded-full blur-3xl"></div>

    <div class="relative max-w-[90rem] mx-auto px-4 sm:px-6 lg:px-10 py-10 sm:py-14 grid sm:grid-cols-2 lg:grid-cols-5 gap-8 text-sm">
        <div>
            <h3 class="font-serif font-bold text-2xl text-[#e8c77e]">{{ __('ui.brand_name') }}</h3>
            <p class="text-gray-300">{{ __('ui.tagline') }}</p>
            <div class="flex gap-4 mt-4">
                <a href="{{ config('publication.social.facebook') }}" target="_blank" rel="noopener noreferrer" class="text-gray-300 hover:text-white">Facebook</a>
                <a href="{{ config('publication.social.twitter') }}" target="_blank" rel="noopener noreferrer" class="text-gray-300 hover:text-white">Twitter</a>
            </div>
        </div>

        <div>
            <h4 class="font-serif text-base font-semibold text-[#e8c77e]">{{ __('ui.about') }}</h4>
            <ul class="space-y-1 mt-2">
                <li><a href="{{ route('submissions.create') }}" class="text-gray-300 hover:text-white">{{ __('ui.submit_work') }}</a></li>
                @foreach($menus->get('footer_about', collect()) as $item)
                    <li><x-menu-link :item="$item" class="text-gray-300 hover:text-white" /></li>
                @endforeach
            </ul>
        </div>

        <div>
            <h4 class="font-serif text-base font-semibold text-[#e8c77e]">{{ __('ui.genres') }}</h4>
            <ul class="space-y-1 mt-2">
                @foreach($menus->get('footer_policy', collect()) as $item)
                    <li><x-menu-link :item="$item" class="text-gray-300 hover:text-white" /></li>
                @endforeach
            </ul>
        </div>

        <div>
            <h4 class="font-serif text-base font-semibold text-[#e8c77e]">{{ __('ui.policies') }}</h4>
            <ul class="space-y-1 mt-2">
                @foreach($menus->get('footer_legal', collect()) as $item)
                    <li><x-menu-link :item="$item" class="text-gray-300 hover:text-white" /></li>
                @endforeach
                @if(config('services.analytics.id'))
                    <li><button type="button" data-cookie-settings class="text-gray-300 hover:text-white">{{ __('ui.cookie_settings') }} @unless(app()->isLocale('en'))<span class="sr-only">Cookie Settings</span>@endunless</button></li>
                @endif
            </ul>
        </div>

        <div>
            <h4 class="font-serif text-base font-semibold text-[#e8c77e]">{{ __('ui.newsletter') }}</h4>
            @if(session('newsletter_success'))<p class="text-green-300 mt-2">{{ session('newsletter_success') }}</p>@endif
            <form method="POST" action="{{ route('newsletter.store') }}" class="mt-2 space-y-2">@csrf
                <div class="hidden" aria-hidden="true">
                    <label for="newsletter-website">Website</label>
                    <input id="newsletter-website" name="newsletter_website" type="text" tabindex="-1" autocomplete="off">
                </div>
                <div class="flex gap-2">
                    <label class="sr-only" for="newsletter-email">{{ __('ui.email_address') }}</label>
                    <input id="newsletter-email" type="email" name="email" required placeholder="{{ __('ui.your_email') }}" class="min-w-0 w-full px-3 py-2 text-text bg-card border border-white/20">
                    <button @disabled(config('services.turnstile.enabled') && ! config('services.turnstile.site_key')) class="bg-primary px-3 py-2 font-semibold hover:bg-primary-dark disabled:cursor-not-allowed disabled:opacity-50">{{ __('ui.subscribe') }}</button>
                </div>
                <x-turnstile field="newsletter_turnstile_response" theme="dark" />
            </form>
        </div>
    </div>

    @php
        $developerName = config('publication.developer.name');
        $developerUrl = config('publication.developer.url');
        $hasDeveloperLink = filled($developerUrl)
            && \Illuminate\Support\Str::startsWith($developerUrl, ['https://', 'http://']);
    @endphp
    <div class="relative flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-center text-xs py-3 px-4 border-t border-gray-600">
        <span>&copy; {{ now()->year }} {{ __('ui.brand_name') }}</span>
        @if(filled($developerName))
            <span aria-hidden="true" class="text-accent">•</span>
            <span>
                {{ __('ui.developed_by') }}
                @if($hasDeveloperLink)
                    <a href="{{ $developerUrl }}" target="_blank" rel="noopener noreferrer"
                        class="font-semibold text-[#e8c77e] hover:text-white underline decoration-transparent hover:decoration-current underline-offset-2 transition">
                        {{ $developerName }}
                    </a>
                @else
                    <span class="font-semibold text-[#e8c77e]">{{ $developerName }}</span>
                @endif
            </span>
        @endif
    </div>
</footer>
