@props(['title', 'subtitle' => null])

<div class="mb-7 sm:mb-9 border-b border-border pb-4">
    <div class="flex items-end justify-between gap-6">
        <div>
            <p class="editorial-kicker mb-2">{{ __('ui.brand_name') }}</p>
            <h2 class="text-2xl sm:text-4xl font-serif font-bold text-darkBlue leading-tight">{{ $title }}</h2>
        </div>
        <span class="hidden sm:block text-accent text-2xl" aria-hidden="true">❦</span>
    </div>
    @if ($subtitle)
        <p class="text-muted mt-2 max-w-2xl">{{ $subtitle }}</p>
    @endif
</div>
