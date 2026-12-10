@props(['post', 'index' => null])

<article class="group">

    <a href="{{ $post->public_url }}" class="relative flex gap-3 sm:gap-4 p-4 sm:p-5 hover:bg-primary/5 transition duration-300">

        {{-- IMAGE --}}
        @if ($post->featuredMedia)
            <div class="overflow-hidden flex-shrink-0 border border-border">

                <img src="{{ asset('storage/' . $post->featuredMedia->file_path) }}"
                    alt="{{ $post->featuredMedia->alt_text ?: $post->title }}"
                    loading="lazy" decoding="async"
                    class="w-24 sm:w-28 h-20 sm:h-24 object-cover group-hover:scale-[1.03] transition duration-500">

            </div>
        @endif

        {{-- CONTENT --}}
        <div class="flex-1 min-w-0">

            {{-- CATEGORY --}}
            @if ($post->categories->first())
                <div class="mb-2">

                    <span class="text-[11px] uppercase tracking-wide font-semibold text-primary">
                        {{ $post->categories->first()->name }}
                    </span>

                </div>
            @endif

            {{-- TITLE --}}
            <h3 class="font-serif text-lg font-semibold text-darkBlue leading-snug line-clamp-2 group-hover:text-primary transition mb-3">
                {{ $post->title }}
            </h3>

            {{-- META --}}
            <div class="flex items-center gap-2 text-xs text-gray-500">

                <span>
                    {{ $post->published_at?->format('d M Y') }}
                </span>

                <span class="w-1 h-1 rounded-full bg-gray-400"></span>

                <span>
                    {{ __('ui.reading_minutes', ['count' => $post->reading_time]) }}
                </span>

            </div>

        </div>

    </a>

</article>
