<figure class="my-8">
    <img
        src="{{ $media->url }}"
        alt="{{ filled($altText) ? $altText : ($media->alt_text ?: $media->file_name) }}"
        loading="lazy" decoding="async"
        class="w-full rounded-xl"
    >

    @if($caption)
        <figcaption class="mt-2 text-center text-sm text-gray-500">
            {{ $caption }}
        </figcaption>
    @endif
</figure>
