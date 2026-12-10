@if($advertisements->isNotEmpty())
    @php
        $isCenteredBanner = in_array($placement, ['header_banner', 'post_after_content', 'footer_banner'], true);
        $frameClass = $isCenteredBanner
            ? 'block w-fit max-w-full mx-auto overflow-hidden rounded-xl bg-white border border-gray-100 shadow-sm'
            : 'block overflow-hidden rounded-xl bg-white border border-gray-100 shadow-sm';
        $imageClass = match ($placement) {
            'header_banner' => 'block w-auto max-w-full h-auto max-h-48 sm:max-h-56 mx-auto object-contain',
            'post_after_content' => 'block w-auto max-w-full h-auto max-h-64 sm:max-h-72 mx-auto object-contain',
            'footer_banner' => 'block w-auto max-w-full h-auto max-h-72 sm:max-h-80 mx-auto object-contain',
            default => 'w-full h-auto object-contain',
        };
    @endphp
    <aside class="space-y-4" aria-label="Advertisement">
        <p class="text-[11px] uppercase tracking-widest text-gray-500 text-center">Advertisement</p>
        @foreach($advertisements as $advertisement)
            @if($advertisement->media)
                @if($advertisement->destination_url)
                    <a href="{{ $advertisement->destination_url }}" target="_blank" rel="sponsored noopener noreferrer"
                        class="{{ $frameClass }}">
                        <x-responsive-image :media="$advertisement->media" :alt="$advertisement->alt_text ?: $advertisement->name"
                            :class="$imageClass" />
                    </a>
                @else
                    <div class="{{ $frameClass }}">
                        <x-responsive-image :media="$advertisement->media" :alt="$advertisement->alt_text ?: $advertisement->name"
                            :class="$imageClass" />
                    </div>
                @endif
            @endif
        @endforeach
    </aside>
@endif
