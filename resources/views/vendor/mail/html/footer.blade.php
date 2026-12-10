<tr>
<td>
<table class="footer" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="content-cell" align="center" style="padding: 28px 32px;">
<p style="color: {{ config('publication.email.primary_color') }}; font-size: 14px; font-weight: 700; margin: 0 0 5px; text-align: center;">{{ config('publication.name') }}</p>
<p style="color: #746960; font-size: 12px; margin: 0 0 8px; text-align: center;">{{ config('publication.tagline') }}</p>
<p style="color: #746960; font-size: 12px; margin: 0 0 8px; text-align: center;">
<a href="{{ config('app.url') }}" style="color: {{ config('publication.email.primary_color') }};">{{ parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.url') }}</a>
&nbsp;|&nbsp;
<a href="mailto:{{ config('publication.contact_email') }}" style="color: {{ config('publication.email.primary_color') }};">{{ config('publication.contact_email') }}</a>
</p>
<p style="color: #9b9188; font-size: 11px; margin: 0; text-align: center;">&copy; {{ date('Y') }} {{ config('publication.name') }}. {{ __('All rights reserved.') }}</p>
</td>
</tr>
</table>
</td>
</tr>
