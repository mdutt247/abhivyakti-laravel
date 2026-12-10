<div class="bg-[#29231f] text-white/80 text-xs tracking-wide" aria-label="Utility navigation">
    <div class="max-w-[90rem] mx-auto px-4 sm:px-6 lg:px-10 py-2 flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
        <div class="flex items-center gap-4">
            <span class="hidden sm:inline text-white/50">{{ __('ui.utility_tagline') }}</span>
            <a href="{{ config('publication.social.facebook') }}" target="_blank" rel="noopener noreferrer"
                class="text-gray-200 hover:text-white hover:underline">Facebook</a>
            <a href="{{ config('publication.social.twitter') }}" target="_blank" rel="noopener noreferrer"
                class="text-gray-200 hover:text-white hover:underline">Twitter</a>
        </div>

        <nav class="flex items-center gap-3 sm:gap-4" aria-label="Legal navigation">
            <a href="{{ route('legacy.disclaimer') }}" class="hidden sm:inline text-gray-200 hover:text-white hover:underline">{{ __('ui.disclaimer') }}</a>
            <a href="{{ route('legacy.cookies') }}" class="hidden sm:inline text-gray-200 hover:text-white hover:underline">{{ __('ui.cookie_policy') }}</a>
            <div class="flex items-center gap-1 border border-white/25 rounded-sm p-0.5" aria-label="{{ __('ui.language') }}">
                @foreach(['hi' => __('ui.hindi'), 'en' => __('ui.english')] as $locale => $label)
                    <form method="POST" action="{{ route('language.switch', $locale) }}">@csrf
                        <button type="submit" lang="{{ $locale }}" aria-pressed="{{ app()->isLocale($locale) ? 'true' : 'false' }}"
                            class="px-2 py-1 rounded-sm {{ app()->isLocale($locale) ? 'bg-white text-[#29231f]' : 'text-gray-200 hover:text-white' }}">
                            {{ $label }}
                        </button>
                    </form>
                @endforeach
            </div>
        </nav>
    </div>
</div>
