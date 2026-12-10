{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<url><loc>{{ route('home') }}</loc></url>
<url><loc>{{ route('author.index') }}</loc></url>
@foreach($posts as $post)<url><loc>{{ $post->public_url }}</loc><lastmod>{{ $post->updated_at->toAtomString() }}</lastmod></url>@endforeach
@foreach($categories as $category)<url><loc>{{ $category->public_url }}</loc></url>@endforeach
@foreach($tags as $tag)<url><loc>{{ route('tag.show', $tag) }}</loc></url>@endforeach
@foreach($authors as $author)<url><loc>{{ route('author.show', $author) }}</loc><lastmod>{{ $author->updated_at->toAtomString() }}</lastmod></url>@endforeach
@foreach($pages as $page)<url><loc>{{ $page->public_url }}</loc><lastmod>{{ $page->updated_at->toAtomString() }}</lastmod></url>@endforeach
</urlset>
