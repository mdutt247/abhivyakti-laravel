{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0"><channel><title>{{ __('ui.brand_name') }}</title><link>{{ route('home') }}</link><description>{{ __('ui.tagline') }}</description>
@foreach($posts as $post)<item><title><![CDATA[{{ $post->title }}]]></title><link>{{ $post->public_url }}</link><guid>{{ $post->public_url }}</guid><pubDate>{{ $post->published_at->toRssString() }}</pubDate><description><![CDATA[{{ $post->excerpt }}]]></description></item>@endforeach
</channel></rss>
