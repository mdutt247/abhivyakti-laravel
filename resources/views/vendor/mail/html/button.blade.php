@props([
    'url',
    'color' => 'primary',
    'align' => 'center',
])
@php
    $buttonColor = match ($color) {
        'success' => '#4f6b45',
        'error' => '#9f2436',
        default => config('publication.email.primary_color'),
    };
@endphp
<table class="action" align="{{ $align }}" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="{{ $align }}">
<table border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td style="border-radius: 5px; background-color: {{ $buttonColor }};">
<a href="{{ $url }}" target="_blank" rel="noopener" style="background-color: {{ $buttonColor }}; border: 1px solid {{ $buttonColor }}; border-radius: 5px; color: #ffffff; display: inline-block; font-size: 15px; font-weight: 700; padding: 12px 22px; text-decoration: none;">{!! $slot !!}</a>
</td>
</tr>
</table>
</td>
</tr>
</table>
