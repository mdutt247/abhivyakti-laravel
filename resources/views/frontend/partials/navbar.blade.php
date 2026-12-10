<nav class="relative z-20 bg-card/95 text-text border-b border-primary overflow-x-clip" aria-label="Primary navigation">
    <div class="w-full min-w-0 max-w-[90rem] mx-auto px-4 sm:px-6 lg:px-10 flex gap-7 py-3 text-sm font-semibold overflow-x-auto overscroll-x-contain md:overflow-visible">

        @forelse($menus->get('primary', collect()) as $item)
            @php($hasAuthorDropdown = $item->link_type === 'authors' && $navigationAuthors->isNotEmpty())
            <div class="group relative shrink-0">
                <x-menu-link :item="$item" class="hover:text-primary transition-colors" />

                @if($item->children->isNotEmpty() || $hasAuthorDropdown)
                    <div class="hidden md:group-hover:block md:group-focus-within:block absolute top-full left-0 z-20 min-w-52 pt-3">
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

            @foreach($item->children as $child)
                <x-menu-link :item="$child" class="md:hidden shrink-0 hover:underline" />
            @endforeach
            @if($hasAuthorDropdown)
                @foreach($navigationAuthors as $author)
                    <a href="{{ route('author.show', $author) }}" class="md:hidden shrink-0 hover:underline">{{ $author->name }}</a>
                @endforeach
            @endif
        @empty
            <a href="{{ route('home') }}" class="hover:text-primary">{{ __('ui.home') }}</a>
        @endforelse

    </div>
</nav>
