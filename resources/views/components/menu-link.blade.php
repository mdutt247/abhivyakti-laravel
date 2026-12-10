@props(['item', 'class' => ''])

@php
    $translatedLabels = trans('ui.menu_labels');
    $displayLabel = $translatedLabels[$item->label] ?? $item->label;
@endphp

<a
    href="{{ $item->resolved_url }}"
    target="{{ $item->target }}"
    @if ($item->target === '_blank') rel="noopener noreferrer" @endif
    @if (url()->current() === $item->resolved_url) aria-current="page" @endif
    class="{{ $class }}"
>
    {{ $displayLabel }}
    @if($displayLabel !== $item->label)<span class="sr-only">{{ $item->label }}</span>@endif
</a>
