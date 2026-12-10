@props(['media', 'alt', 'class' => '', 'loading' => 'lazy', 'fetchpriority' => null])

<img
    src="{{ $media->url }}"
    @if($media->thumbnail_path) srcset="{{ $media->thumbnail_url }} 600w, {{ $media->url }} 1400w" sizes="(max-width: 640px) 100vw, 50vw" @endif
    alt="{{ filled($alt) ? $alt : ($media->alt_text ?: $media->file_name) }}"
    loading="{{ $loading }}"
    decoding="async"
    @if($fetchpriority) fetchpriority="{{ $fetchpriority }}" @endif
    class="{{ $class }}"
>
