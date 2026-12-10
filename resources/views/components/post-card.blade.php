@props(['post'])

<article
    class="literary-card overflow-hidden hover:border-primary/60 transition duration-300 group h-full flex flex-col">

    <a href="{{ $post->public_url }}" class="flex flex-col h-full">

        {{-- IMAGE --}}
        @if ($post->featuredMedia)
            <div class="overflow-hidden">

                <x-responsive-image :media="$post->featuredMedia" :alt="$post->featuredMedia->alt_text ?: $post->title"
                    class="w-full h-52 sm:h-60 object-cover group-hover:scale-[1.03] transition duration-700" />

            </div>
        @endif

        {{-- CONTENT --}}
        <div class="p-4 sm:p-5 flex flex-col flex-1">

            {{-- CATEGORIES --}}
            <div class="flex flex-wrap gap-2 mb-3">

                @foreach ($post->categories->take(2) as $category)
                    <span class="text-xs text-primary font-semibold uppercase tracking-wider border-b border-accent/70">
                        {{ $category->name }}
                    </span>
                @endforeach

            </div>

            {{-- TITLE --}}
            <h3
                class="font-serif text-xl sm:text-2xl font-semibold text-darkBlue leading-snug mb-3 line-clamp-2 group-hover:text-primary transition">
                {{ $post->title }}
            </h3>

            {{-- EXCERPT --}}
            @if ($post->excerpt)
                <p class="font-serif text-muted text-sm leading-relaxed line-clamp-3 mb-5">
                    {{ $post->excerpt }}
                </p>
            @endif

            {{-- PUSH FOOTER TO BOTTOM --}}
            <div class="mt-auto">

                {{-- FOOTER --}}
                <div class="flex items-center justify-between text-xs text-muted border-t border-border pt-4 uppercase tracking-wider">

                    <span>
                        {{ $post->published_at?->format('d M Y') }}
                    </span>

                    <span>
                        {{ __('ui.reading_minutes', ['count' => $post->reading_time]) }}
                    </span>

                </div>

            </div>

        </div>

    </a>

</article>
