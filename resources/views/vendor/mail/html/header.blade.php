@props(['url'])
<tr>
<td class="header" style="padding: 28px 0 20px; text-align: center;">
<a href="{{ $url }}" style="color: {{ config('publication.email.primary_color') }}; display: inline-block; text-decoration: none;">
<img src="{{ asset(config('publication.email.logo')) }}" width="72" height="72" alt="{{ config('publication.name') }}" style="border: 0; display: block; height: 72px; margin: 0 auto 10px; width: 72px;">
<span style="color: {{ config('publication.email.primary_color') }}; display: block; font-family: Georgia, 'Noto Serif Devanagari', serif; font-size: 24px; font-weight: 700; line-height: 1.2;">{{ config('publication.name') }}</span>
<span style="color: #746960; display: block; font-size: 12px; font-weight: 500; letter-spacing: 0.08em; margin-top: 4px; text-transform: uppercase;">{{ config('publication.tagline') }}</span>
</a>
</td>
</tr>
