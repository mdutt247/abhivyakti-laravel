<header class="bg-card/95 border-b border-border">
    <div class="max-w-[90rem] mx-auto px-4 sm:px-6 lg:px-10 py-5 sm:py-8">
        <div class="flex justify-between items-center gap-6">
            <a href="{{ route('home') }}" class="flex items-center gap-4 min-w-0 group">
                <img src="{{ asset('images/abhivyakti-logo.png') }}" alt="{{ __('ui.brand_logo_alt') }}" width="64" height="64"
                    class="w-12 h-12 sm:w-16 sm:h-16 rounded-full shrink-0 ring-1 ring-border group-hover:ring-primary transition">
                <div class="min-w-0">
                    <p class="font-serif text-3xl sm:text-5xl font-bold text-primary leading-none tracking-tight">{{ __('ui.brand_name') }}</p>
                    <p class="hidden sm:block mt-2 text-sm text-muted tracking-[.12em]">{{ __('ui.tagline') }}</p>
                </div>
            </a>

        <div class="hidden md:flex items-center gap-6 text-sm font-medium">
            <a href="{{ route('search') }}" class="border-b border-transparent hover:border-primary hover:text-primary">{{ __('ui.search') }}</a>
            @foreach($menus->get('header', collect()) as $item)
                <x-menu-link :item="$item" class="text-sm hover:text-primary focus-visible:text-primary" />
            @endforeach
        </div>
        </div>

        @if($menus->get('header', collect())->isNotEmpty())
            <div class="md:hidden flex gap-5 mt-5 pt-4 border-t border-border overflow-x-auto whitespace-nowrap">
                @foreach($menus->get('header', collect()) as $item)
                    <x-menu-link :item="$item" class="text-sm font-medium shrink-0 hover:text-primary" />
                    @foreach($item->children as $child)
                        <x-menu-link :item="$child" class="text-sm font-medium shrink-0 hover:text-primary" />
                    @endforeach
                @endforeach
            </div>
        @endif
    </div>
</header>
