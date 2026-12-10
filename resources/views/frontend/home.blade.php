@extends('frontend.layouts.app')

@section('title', __('ui.brand_name') . ' - ' . __('ui.tagline'))
@section('meta_description', __('ui.description'))
@section('canonical_url', route('home'))

@section('content')

    <div>
        <section class="text-center max-w-3xl mx-auto mb-12 sm:mb-16" aria-labelledby="welcome-heading">
            <p class="ornament text-sm mb-4" aria-hidden="true">❦</p>
            <h1 id="welcome-heading" class="font-serif text-3xl sm:text-5xl font-semibold leading-tight text-darkBlue">
                {{ __('ui.hero_title') }}
            </h1>
            <p class="mt-4 text-muted text-base sm:text-lg">{{ __('ui.hero_subtitle') }}</p>
        </section>

        {{-- FEATURED STORIES --}}
        @if ($featuredPosts->isNotEmpty())
            <section class="mb-12 sm:mb-16">
                <span class="sr-only">Featured Stories</span>
                <x-section-heading :title="__('ui.featured')"
                    :subtitle="__('ui.featured_subtitle')" />

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8">
                    @php($featuredPost = $featuredPosts->first())

                    <div class="lg:col-span-2">

                    <article
                        class="group literary-card overflow-hidden hover:border-primary/50 transition duration-500">

                        <a href="{{ $featuredPost->public_url }}">

                            {{-- IMAGE --}}
                            @if ($featuredPost->featuredMedia)
                                <div class="relative overflow-hidden">

                                    <x-responsive-image :media="$featuredPost->featuredMedia" :alt="$featuredPost->featuredMedia->alt_text ?: $featuredPost->title"
                                        loading="eager" fetchpriority="high"
                                        class="w-full h-64 sm:h-96 lg:h-[500px] object-cover group-hover:scale-[1.02] transition duration-700" />

                                    {{-- OVERLAY --}}
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/35 via-transparent to-transparent">
                                    </div>

                                    {{-- LABEL --}}
                                    <div class="absolute top-4 left-4 sm:top-6 sm:left-6">

                                        <span
                                            class="bg-card text-primary text-xs font-semibold uppercase tracking-[.16em] px-4 py-2 border border-border">
                                            {{ __('ui.editorial_selection') }}
                                        </span>

                                    </div>

                                </div>
                            @endif

                            {{-- CONTENT --}}
                            <div class="p-5 sm:p-8 lg:p-10">

                                {{-- META --}}
                                <div class="flex flex-wrap items-center gap-4 text-sm text-muted mb-5 uppercase tracking-wider">

                                    <span>
                                        {{ $featuredPost->published_at?->format('d M Y') }}
                                    </span>

                                    <span class="text-accent">◆</span>

                                    <span>
                                        {{ __('ui.reading_minutes', ['count' => $featuredPost->reading_time]) }}
                                    </span>

                                    <span class="text-accent">◆</span>

                                    <span>
                                        {{ __('ui.author') }}: {{ $featuredPost->user?->name }}
                                    </span>

                                </div>

                                {{-- TITLE --}}
                                <h2
                                    class="font-serif text-2xl sm:text-4xl md:text-5xl font-semibold leading-tight text-darkBlue mb-4 sm:mb-5 group-hover:text-primary transition">
                                    {{ $featuredPost->title }}
                                </h2>

                                {{-- EXCERPT --}}
                                @if ($featuredPost->excerpt)
                                    <p class="font-serif text-muted text-base sm:text-lg leading-relaxed line-clamp-3">

                                        {{ $featuredPost->excerpt }}

                                    </p>
                                @endif

                            </div>

                        </a>

                    </article>

                    </div>

                    <div class="grid sm:grid-cols-3 lg:grid-cols-1 gap-5 content-start">
                        @foreach ($featuredPosts->skip(1) as $post)
                            <div class="literary-card p-4">
                                <x-post-card-small :post="$post" />
                            </div>
                        @endforeach

                        @if ($featuredPosts->count() === 1)
                            <div class="bg-primary text-white p-6 border border-primary-dark">
                                <p class="text-sm uppercase tracking-wider text-white/70 mb-2">{{ __('ui.special') }}</p>
                                <p class="font-serif text-lg font-semibold">{{ __('ui.more_featured_soon') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- TOP PICKS --}}
        @if ($topPicks->isNotEmpty())
            <section class="mb-12 sm:mb-16">
                <span class="sr-only">Top Picks</span>
                <x-section-heading :title="__('ui.top_picks')"
                    :subtitle="__('ui.top_picks_subtitle')" />

                <div class="literary-card overflow-hidden">
                    <div class="grid md:grid-cols-2 xl:grid-cols-3 divide-y md:divide-y-0 md:[&>*]:border-b md:[&>*]:border-border">
                        @foreach($topPicks as $index => $post)
                            <x-top-pick-card :post="$post" :index="$index + 1" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- LATEST POSTS --}}
        <section class="mb-12 sm:mb-16">

            <x-section-heading :title="__('ui.latest')"
                :subtitle="__('ui.latest_subtitle')" />

            <div class="grid lg:grid-cols-[minmax(0,1fr)_20rem] gap-8 lg:gap-10 items-start">
                <div>

            {{-- POSTS GRID --}}
            <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-6 lg:gap-8">

                @forelse($latestPosts as $post)
                    <x-post-card :post="$post" />

                @empty

                    <div class="col-span-full text-center py-12 sm:py-16">

                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-4">

                            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-400" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M19 11H5m14-7H5m14 14H5" />
                            </svg>

                        </div>

                        <h3 class="text-lg font-semibold text-darkBlue mb-2">
                            {{ __('ui.no_works') }}
                        </h3>

                        <p class="text-gray-500">
                            {{ __('ui.no_works_subtitle') }}
                        </p>

                    </div>
                @endforelse

            </div>

            {{-- PAGINATION --}}
            @if ($latestPosts->hasPages())
                <div class="mt-14">

                    {{ $latestPosts->links() }}

                </div>
            @endif

                </div>

                @include('frontend.partials.sidebar')
            </div>

        </section>

        {{-- FEATURED CATEGORIES --}}
        <section class="mb-12 sm:mb-16">

            <x-section-heading :title="__('ui.genres')"
                :subtitle="__('ui.genres_subtitle')" />

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-px bg-border border border-border">

                @foreach ($categories as $category)
                    <a href="{{ $category->public_url }}"
                        class="group bg-card p-5 sm:p-7 text-center hover:bg-primary hover:text-white transition">

                        <div
                            class="w-12 h-12 mx-auto mb-4 rounded-full border border-accent/60 text-primary flex items-center justify-center group-hover:border-white/50 group-hover:text-white transition font-serif text-xl">
                            ❧
                        </div>

                        <h3 class="font-serif font-semibold text-darkBlue text-sm group-hover:text-white transition line-clamp-2">
                            {{ $category->name }}
                        </h3>

                    </a>
                @endforeach

            </div>

        </section>

    </div>

@endsection
