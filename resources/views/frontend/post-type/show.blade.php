@extends('frontend.layouts.app')

@section('title', $postTypeLabel . ' | ' . __('ui.brand_name'))
@section('meta_description', __('ui.type_meta', ['publication' => __('ui.brand_name'), 'type' => $postTypeLabel]))

@section('content')
    @php($localizedType = trans('ui.post_type_labels')[$postType] ?? $postTypeLabel)
    <header class="mb-8 sm:mb-10 border-b border-border pb-5">
        <p class="editorial-kicker mb-2">{{ __('ui.type_kicker') }}</p>
        <h1 class="font-serif text-3xl sm:text-5xl font-semibold text-darkBlue">{{ $localizedType }}</h1>
    </header>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
        @forelse($posts as $post)
            <x-post-card :post="$post" />
        @empty
            <div class="col-span-full literary-card p-6 sm:p-10 text-center text-muted">
                {{ __('ui.no_type_posts') }}
            </div>
        @endforelse
    </div>

    @if($posts->hasPages())
        <div class="mt-12">{{ $posts->links() }}</div>
    @endif
@endsection
