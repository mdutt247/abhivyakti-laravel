@extends('frontend.layouts.app')

@section('title', $page->meta_title ?: $page->title . ' | ' . __('ui.brand_name'))
@section('meta_description', $page->meta_description ?: ($page->excerpt ?: $page->title))
@section('canonical_url', $page->public_url)

@section('content')
<article class="max-w-4xl mx-auto">
    <header class="mb-8 sm:mb-10 text-center border-b border-border pb-7">
        <p class="editorial-kicker mb-2">{{ __('ui.brand_name') }}</p>
        <h1 class="font-serif text-3xl sm:text-5xl font-semibold leading-tight text-darkBlue">{{ $page->title }}</h1>
        @if($page->excerpt)<p class="mt-4 text-lg sm:text-xl text-muted">{{ $page->excerpt }}</p>@endif
    </header>
    <div class="article-content prose sm:prose-lg max-w-3xl mx-auto prose-headings:font-serif prose-headings:text-darkBlue prose-a:text-primary">
        {!! $page->renderRichContent('content') !!}
    </div>
</article>
@endsection
