@extends('frontend.layouts.app')

@section('title', $post->meta_title ?: $post->title)

@section('meta_description', $post->meta_description ?: ($post->excerpt ?: $post->title))
@if ($post->meta_keywords)
    @section('meta_keywords', $post->meta_keywords)
@endif
@section('canonical_url', $post->canonical_url ?: $post->public_url)
@section('og_type', 'article')
@if ($post->featuredMedia)
    @section('og_image', $post->featuredMedia->url)
@endif
@if ($isPreview ?? false)
    @section('robots', 'noindex, nofollow')
@endif
@section('head')
    @php
        $articleSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->title,
            'description' => \App\Support\Seo::description($post->meta_description ?: ($post->excerpt ?: $post->title)),
            'datePublished' => $post->published_at?->toAtomString(),
            'dateModified' => $post->updated_at->toAtomString(),
            'inLanguage' => app()->getLocale(),
            'author' => ['@type' => 'Person', 'name' => $post->user?->name],
            'publisher' => [
                '@type' => 'Organization',
                'name' => __('ui.brand_name'),
                'logo' => ['@type' => 'ImageObject', 'url' => asset('images/abhivyakti-logo.png')],
            ],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $post->public_url],
            'url' => $post->public_url,
        ];

        if ($post->featuredMedia) {
            $articleSchema['image'] = [$post->featuredMedia->url];
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')

    <div class="max-w-6xl mx-auto py-2 sm:py-4">
        @if ($isPreview ?? false)
            <div class="mb-6 bg-amber-100 border border-amber-300 rounded-lg p-3 font-semibold">Preview mode: this post is
                not necessarily public.</div>
        @endif

        {{-- ARTICLE HEADER --}}
        <header class="mb-8 sm:mb-12 text-center max-w-4xl mx-auto">

            {{-- CATEGORY --}}
            <div class="flex flex-wrap justify-center gap-3 mb-5">

                @foreach ($post->categories as $category)
                    <a href="{{ $category->public_url }}"
                        class="editorial-kicker border-b border-accent hover:text-primary-dark transition">
                        {{ $category->name }}
                    </a>
                @endforeach

            </div>

            {{-- TITLE --}}
            <h1 class="font-serif text-3xl sm:text-5xl md:text-6xl font-semibold leading-tight text-darkBlue mb-5 sm:mb-6">
                {{ $post->title }}
            </h1>

            {{-- EXCERPT --}}
            @if ($post->excerpt)
                <p class="font-serif text-lg sm:text-2xl text-muted leading-relaxed mb-6 sm:mb-8">
                    {{ $post->excerpt }}
                </p>
            @endif

            {{-- META --}}
            <div class="flex flex-wrap justify-center items-center gap-x-5 gap-y-2 text-sm text-muted editorial-rule py-4 uppercase tracking-wider">

                <span>
                    {{ __('ui.author') }}: <a href="{{ route('author.show', $post->user) }}"
                        class="font-semibold text-primary">{{ $post->user?->name }}</a>
                </span>

                <span>
                    {{ $post->published_at?->format('d M Y') }}
                </span>

                <span>
                    {{ __('ui.reading_minutes', ['count' => $post->reading_time]) }}
                </span>

                <span>
                    {{ __('ui.views', ['count' => number_format($post->views)]) }}
                </span>

            </div>

        </header>

        {{-- FEATURED IMAGE --}}
        @if ($post->featuredMedia)

            <figure class="mb-8 sm:mb-10">

                <x-responsive-image :media="$post->featuredMedia" :alt="$post->featuredMedia->alt_text ?: $post->title" loading="eager" fetchpriority="high"
                    class="w-full border border-border shadow-sm object-cover" />

                @if ($post->featuredMedia->caption)
                    <figcaption class="text-sm text-gray-500 mt-3 text-center italic">
                        {{ $post->featuredMedia->caption }}
                    </figcaption>
                @endif

            </figure>

        @endif

        {{-- ARTICLE CONTENT --}}
        <article
            class="article-content prose sm:prose-lg lg:prose-xl max-w-3xl mx-auto prose-headings:font-serif prose-headings:text-darkBlue prose-a:text-primary prose-img:rounded-none prose-img:border prose-img:border-border">

            {!! $post->renderRichContent('content') !!}

        </article>

        <div class="mt-10 max-w-3xl mx-auto">
            <x-ad-slot placement="post_after_content" />
        </div>

        {{-- TAGS --}}
        @if ($post->tags->count())

            <section class="mt-12">

                <div class="flex flex-wrap gap-3">

                    @foreach ($post->tags as $tag)
                        <a href="{{ route('tag.show', $tag) }}"
                            class="bg-gray-100 text-gray-700 px-4 py-2 rounded-full text-sm hover:bg-primary hover:text-white transition">
                            #{{ $tag->name }}
                        </a>
                    @endforeach

                </div>

            </section>

        @endif

        <div class="mt-14 sm:mt-20 max-w-4xl mx-auto space-y-8 sm:space-y-10">
            @unless($isPreview ?? false)
                {{-- SHARE --}}
                <section class="border-y border-border py-5" aria-labelledby="share-title">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <h2 id="share-title" class="font-serif text-lg font-semibold text-darkBlue">
                            {{ __('ui.share') }}
                            @unless(app()->isLocale('en'))<span class="sr-only">Share this post</span>@endunless
                        </h2>
                        <div class="flex flex-wrap items-center gap-3">
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($post->public_url) }}"
                                target="_blank" rel="noopener noreferrer"
                                class="inline-flex min-h-11 items-center gap-2 rounded-full bg-[#1877f2] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-offset-2">
                                <svg class="h-4 w-4" aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M13.5 22v-9h3l.5-3.5h-3.5V7.3c0-1 .3-1.8 1.8-1.8H17V2.3c-.8-.1-1.7-.3-2.5-.3-2.6 0-4.4 1.6-4.4 4.6v2.9H7V13h3.1v9h3.4Z"/></svg>
                                Facebook
                            </a>
                            <a href="https://twitter.com/intent/tweet?url={{ urlencode($post->public_url) }}&text={{ urlencode($post->title) }}"
                                target="_blank" rel="noopener noreferrer"
                                class="inline-flex min-h-11 items-center gap-2 rounded-full bg-darkBlue px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-black hover:shadow-md focus-visible:outline-offset-2">
                                <svg class="h-3.5 w-3.5" aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M18.24 2.25h3.31l-7.23 8.26 8.51 11.24h-6.66l-5.21-6.82-5.97 6.82H1.68l7.73-8.84L1.25 2.25h6.83l4.71 6.23 5.45-6.23Zm-1.16 17.52h1.84L7.08 4.13H5.12l11.96 15.64Z"/></svg>
                                Twitter
                            </a>
                        </div>
                    </div>
                </section>

                @if($previousPost || $nextPost)
                    <nav class="grid sm:grid-cols-2 gap-4" aria-label="Post navigation">
                        @if($previousPost)
                            <a href="{{ $previousPost->public_url }}"
                                class="group literary-card border-l-4 border-l-primary p-5 sm:p-6 transition hover:-translate-y-0.5 hover:shadow-md">
                                <span class="editorial-kicker block mb-2">{{ __('ui.previous_post') }}</span>
                                <span class="font-serif text-lg font-semibold leading-snug text-darkBlue transition group-hover:text-primary">{{ $previousPost->title }}</span>
                            </a>
                        @endif

                        @if($nextPost)
                            <a href="{{ $nextPost->public_url }}"
                                @class([
                                    'group literary-card border-r-4 border-r-accent p-5 sm:p-6 transition hover:-translate-y-0.5 hover:shadow-md sm:text-right',
                                    'sm:col-start-2' => ! $previousPost,
                                ])>
                                <span class="editorial-kicker block mb-2">{{ __('ui.next_post') }}</span>
                                <span class="font-serif text-lg font-semibold leading-snug text-darkBlue transition group-hover:text-primary">{{ $nextPost->title }}</span>
                            </a>
                        @endif
                    </nav>
                @endif
            @endunless

            {{-- AUTHOR BOX --}}
            <section class="literary-card relative overflow-hidden p-6 sm:p-8">
                <div class="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-primary to-accent" aria-hidden="true"></div>
                <div class="flex flex-col sm:flex-row sm:items-center gap-5 sm:gap-6">
                    @if($post->user?->avatar_url)
                        <img src="{{ $post->user->avatar_url }}" alt="{{ $post->user->name }}"
                            class="h-16 w-16 sm:h-20 sm:w-20 rounded-full border-2 border-card object-cover shadow-md shrink-0 ring-1 ring-border">
                    @else
                        <div
                            class="h-16 w-16 sm:h-20 sm:w-20 rounded-full bg-primary text-white flex items-center justify-center font-serif text-2xl font-semibold shadow-md shrink-0 ring-4 ring-primary/10">
                            {{ mb_strtoupper(mb_substr($post->user?->name ?? '', 0, 1)) }}
                        </div>
                    @endif

                    <div class="min-w-0">
                        <p class="editorial-kicker mb-1">{{ __('ui.author_kicker') }}</p>
                        <h3 class="font-serif text-2xl font-semibold text-darkBlue">
                            <a href="{{ route('author.show', $post->user) }}" class="transition hover:text-primary">
                                {{ $post->user?->name }}
                            </a>
                        </h3>
                        <p class="mt-2 text-muted leading-relaxed">
                            {{ $post->user?->bio ?? __('ui.default_author_bio') }}
                        </p>
                    </div>
                </div>
            </section>

            @unless($isPreview ?? false)
                @include('frontend.comments.section')
            @endunless
        </div>

        {{-- RELATED POSTS --}}
        @if ($relatedPosts->count())

            <section class="mt-14 sm:mt-20">

                <div class="flex items-center gap-3 mb-8">

                    <div class="w-2 h-8 bg-primary rounded-full"></div>

                    <h2 class="text-2xl sm:text-3xl font-bold text-darkBlue">
                        {{ __('ui.related_posts') }}
                    </h2>

                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">

                    @foreach ($relatedPosts as $related)
                        <article
                            class="bg-white rounded-2xl overflow-hidden shadow-sm border border-gray-100 hover:shadow-lg transition group">

                            <a href="{{ $related->public_url }}">

                                @if ($related->featuredMedia)
                                    <img src="{{ asset('storage/' . $related->featuredMedia->file_path) }}"
                                        alt="{{ $related->featuredMedia->alt_text ?: $related->title }}" loading="lazy"
                                        decoding="async"
                                        class="w-full h-44 object-cover group-hover:scale-105 transition duration-500">
                                @endif

                                <div class="p-4">

                                    <h3
                                        class="font-bold text-darkBlue leading-snug line-clamp-2 group-hover:text-primary transition mb-3">

                                        {{ $related->title }}

                                    </h3>

                                    <div class="text-xs text-gray-500 flex items-center justify-between">

                                        <span>
                                            {{ $related->published_at?->format('d M Y') }}
                                        </span>

                                        <span>
                                            {{ __('ui.reading_minutes', ['count' => $related->reading_time]) }}
                                        </span>

                                    </div>

                                </div>

                            </a>

                        </article>
                    @endforeach

                </div>

            </section>

        @endif

    </div>

@endsection
