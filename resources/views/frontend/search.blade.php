@extends('frontend.layouts.app')
@section('title', __('ui.search_works') . ' | ' . __('ui.brand_name'))
@section('meta_description', __('ui.search_description'))
@section('robots', 'noindex, follow')
@section('content')
@php
    $typeLabels = trans('ui.post_type_labels');
@endphp
<header class="mb-8 sm:mb-10 border-b border-border pb-5">
    <p class="editorial-kicker mb-2">{{ __('ui.brand_name') }}</p>
    <h1 class="font-serif text-3xl sm:text-5xl font-semibold text-darkBlue">{{ __('ui.search_works') }}</h1>
    <p class="mt-2 text-muted">{{ __('ui.search_description') }}</p>
</header>
<form method="GET" class="literary-card p-4 sm:p-6 grid md:grid-cols-4 gap-4 mb-8">
    <label class="sr-only" for="search-query">{{ __('ui.search') }}</label>
    <input id="search-query" name="q" value="{{ request('q') }}" placeholder="{{ __('ui.search_placeholder') }}" class="paper-input rounded-lg px-3 py-2">
    <select name="category" aria-label="{{ __('ui.all_categories') }}" data-custom-select class="border border-border rounded-lg px-3 py-2"><option value="">{{ __('ui.all_categories') }}</option>@foreach($categories as $category)<option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>@endforeach</select>
    <select name="tag" aria-label="{{ __('ui.all_tags') }}" data-custom-select class="border border-border rounded-lg px-3 py-2"><option value="">{{ __('ui.all_tags') }}</option>@foreach($tags as $tag)<option value="{{ $tag->slug }}" @selected(request('tag') === $tag->slug)>{{ $tag->name }}</option>@endforeach</select>
    <select name="type" aria-label="{{ __('ui.all_types') }}" data-custom-select class="border border-border rounded-lg px-3 py-2"><option value="">{{ __('ui.all_types') }}</option>@foreach($types as $value => $label)<option value="{{ $value }}" @selected(request('type') === $value)>{{ $typeLabels[$value] ?? $label }}</option>@endforeach</select>
    <button class="md:col-span-4 bg-primary text-white rounded-sm px-5 py-2.5 font-semibold hover:bg-primary-dark transition">{{ __('ui.search') }}</button>
</form>
<p class="mb-5 text-sm text-muted">{{ __('ui.works_found', ['count' => $posts->total()]) }}</p>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">@forelse($posts as $post)<x-post-card :post="$post" />@empty<p class="col-span-full literary-card p-8 text-center text-muted">{{ __('ui.no_search_results') }}</p>@endforelse</div>
<div class="mt-10">{{ $posts->links() }}</div>
@endsection
