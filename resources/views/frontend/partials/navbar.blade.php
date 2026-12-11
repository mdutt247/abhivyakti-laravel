@once
    <style>
        [data-mobile-menu] .mobile-menu-close-state {
            display: none;
        }

        [data-mobile-menu][open] > .mobile-menu-summary .mobile-menu-open-state {
            display: none;
        }

        [data-mobile-menu][open] > .mobile-menu-summary .mobile-menu-close-state {
            display: block;
        }

        [data-mobile-menu][open] > .mobile-menu-summary > span:last-child {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: white;
        }
    </style>
@endonce

<nav class="relative z-20 bg-card/95 text-text border-b border-primary overflow-x-clip md:overflow-visible" aria-label="{{ __('ui.primary_navigation') }}">
    <div class="md:hidden w-full max-w-[90rem] mx-auto px-4 sm:px-6">
        <details class="mobile-navigation" data-mobile-menu>
            <summary class="mobile-menu-summary flex min-h-14 cursor-pointer items-center justify-between gap-4 py-2.5 font-semibold focus-visible:outline-offset-[-2px]">
                <span class="min-w-0">
                    <span class="block font-serif text-lg leading-tight text-text">{{ __('ui.menu') }}</span>
                    <span class="mobile-menu-open-state mt-0.5 block text-xs font-medium tracking-wide text-muted">{{ __('ui.open_menu') }}</span>
                    <span class="mobile-menu-close-state mt-0.5 text-xs font-medium tracking-wide text-primary">{{ __('ui.close_menu') }}</span>
                </span>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-sm border border-primary/25 bg-bg text-primary transition-colors" aria-hidden="true">
                    <svg class="mobile-menu-open-state h-5 w-5" viewBox="0 0 24 24" fill="none">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    </svg>
                    <svg class="mobile-menu-close-state h-5 w-5" viewBox="0 0 24 24" fill="none">
                        <path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </span>
            </summary>

            <div class="max-h-[70vh] space-y-2 overflow-y-auto border-t border-border py-3 pb-5" aria-label="{{ __('ui.mobile_navigation') }}">
                @forelse($menus->get('primary', collect()) as $item)
                    @php
                        $hasAuthorDropdown = $item->link_type === 'authors' && $navigationAuthors->isNotEmpty();
                        $hasSubmenu = $item->children->isNotEmpty() || $hasAuthorDropdown;
                        $translatedLabels = trans('ui.menu_labels');
                        $displayLabel = $translatedLabels[$item->label] ?? $item->label;
                    @endphp

                    @if($hasSubmenu)
                        <details class="group/submenu overflow-hidden rounded-sm border border-border bg-white/50">
                            <summary class="mobile-menu-summary flex min-h-12 cursor-pointer items-center justify-between gap-4 px-4 py-2.5 font-semibold hover:bg-bg focus-visible:outline-offset-[-2px]">
                                <span>{{ $displayLabel }}</span>
                                <svg class="h-4 w-4 shrink-0 text-primary transition-transform group-open/submenu:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </summary>
                            <div class="space-y-1 border-t border-border bg-bg/45 p-2">
                                @foreach($item->children as $child)
                                    <x-menu-link :item="$child" class="block min-h-11 rounded-sm px-3 py-2.5 hover:bg-card hover:text-primary" />
                                @endforeach

                                @if($hasAuthorDropdown)
                                    <a href="{{ route('author.index') }}" class="block min-h-11 rounded-sm px-3 py-2.5 font-semibold text-primary hover:bg-card">
                                        {{ __('ui.view_all_authors') }}
                                    </a>
                                    <div class="border-t border-border pt-1">
                                        @foreach($navigationAuthors as $author)
                                            <a href="{{ route('author.show', $author) }}" class="block min-h-10 rounded-sm px-3 py-2 text-sm hover:bg-card hover:text-primary">
                                                {{ $author->name }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </details>
                    @else
                        <x-menu-link :item="$item" class="block min-h-12 rounded-sm border border-transparent px-4 py-2.5 font-semibold hover:border-border hover:bg-bg hover:text-primary" />
                    @endif
                @empty
                    <a href="{{ route('home') }}" class="block min-h-12 rounded-sm px-4 py-2.5 font-semibold hover:bg-bg hover:text-primary">{{ __('ui.home') }}</a>
                @endforelse
            </div>
        </details>
    </div>

    <div class="desktop-navigation hidden w-full max-w-[90rem] mx-auto px-4 sm:px-6 lg:px-10 md:flex gap-7 py-3 text-sm font-semibold">
        @forelse($menus->get('primary', collect()) as $item)
            @php($hasAuthorDropdown = $item->link_type === 'authors' && $navigationAuthors->isNotEmpty())
            <div class="desktop-menu-group group relative shrink-0">
                <x-menu-link :item="$item" class="hover:text-primary transition-colors" />

                @if($item->children->isNotEmpty() || $hasAuthorDropdown)
                    <div class="desktop-submenu hidden group-hover:block absolute top-full left-0 z-20 min-w-52 pt-3">
                        <div class="bg-card text-text rounded-sm shadow-xl border border-border py-2">
                            @foreach($item->children as $child)
                                <x-menu-link :item="$child" class="block px-4 py-2 hover:bg-bg hover:text-primary" />
                            @endforeach
                            @if($hasAuthorDropdown)
                                @foreach($navigationAuthors as $author)
                                    <a href="{{ route('author.show', $author) }}" class="block px-4 py-2 hover:bg-bg hover:text-primary">
                                        {{ $author->name }}
                                    </a>
                                @endforeach
                                <a href="{{ route('author.index') }}" class="block px-4 py-2 mt-1 border-t border-gray-100 font-semibold text-primary hover:bg-bg">
                                    {{ __('ui.view_all_authors') }}
                                    @unless(app()->isLocale('en'))<span class="sr-only">View all authors</span>@endunless
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <a href="{{ route('home') }}" class="hover:text-primary">{{ __('ui.home') }}</a>
        @endforelse
    </div>
</nav>
