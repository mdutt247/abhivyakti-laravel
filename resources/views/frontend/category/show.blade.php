@extends('frontend.layouts.app')

@section('title', $category->name . ' | ' . __('ui.brand_name'))
@section('meta_description', $category->description ?: __('ui.category_meta', ['publication' => __('ui.brand_name'), 'category' => $category->name]))
@section('canonical_url', $category->public_url)
@unless($category->indexable)
    @section('robots', 'noindex, follow')
@endunless

@section('content')
    <header class="mb-8 sm:mb-10 border-b border-border pb-5">
        <p class="editorial-kicker mb-2">{{ __('ui.category_kicker') }}</p>
        <h1 class="font-serif text-3xl sm:text-5xl font-semibold text-darkBlue">{{ $category->name }}</h1>

        @if($category->description)
            <p class="mt-4 max-w-3xl text-gray-600 text-lg">{{ $category->description }}</p>
        @endif
    </header>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
        @forelse($posts as $post)
            <x-post-card :post="$post" />
        @empty
            <div class="col-span-full literary-card p-6 sm:p-10 text-center text-muted">
                {{ __('ui.no_category_posts') }}
            </div>
        @endforelse
    </div>

    @if($posts->hasPages())
        <div class="mt-12">{{ $posts->links() }}</div>
    @endif
@endsection
