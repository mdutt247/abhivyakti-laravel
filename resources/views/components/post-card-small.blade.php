@props(['post'])

<article class="group">

    <a href="{{ $post->public_url }}" class="flex gap-3">

        {{-- IMAGE --}}
        @if ($post->featuredMedia)
            <img src="{{ asset('storage/' . $post->featuredMedia->file_path) }}"
                alt="{{ $post->featuredMedia->alt_text ?: $post->title }}"
                loading="lazy" decoding="async"
                class="w-20 h-20 rounded-lg object-cover flex-shrink-0 group-hover:scale-105 transition duration-500">
        @endif

        <div class="flex-1">

            {{-- TITLE --}}
            <h3
                class="text-sm font-semibold text-darkBlue leading-snug line-clamp-2 group-hover:text-primary transition mb-2">
                {{ $post->title }}
            </h3>

            {{-- DATE --}}
            <div class="text-xs text-gray-500">

                {{ $post->published_at?->format('d M Y') }}

            </div>

        </div>

    </a>

</article>
