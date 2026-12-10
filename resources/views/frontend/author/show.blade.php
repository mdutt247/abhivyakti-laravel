@extends('frontend.layouts.app')
@section('title', $user->name . ' | ' . __('ui.brand_name'))
@section('meta_description', $user->bio ?: __('ui.author_works', ['count' => $user->posts_count ?? 0]))
@section('content')
<header class="literary-card p-6 sm:p-8 mb-8 flex items-start gap-5">
    @if($user->avatar_url)
        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-16 h-16 rounded-full object-cover shrink-0">
    @else
        <div class="w-16 h-16 rounded-full bg-primary text-white flex items-center justify-center text-2xl font-bold shrink-0">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
    @endif
    <div><p class="editorial-kicker">{{ __('ui.author_kicker') }}</p><h1 class="font-serif text-3xl sm:text-4xl font-semibold text-darkBlue">{{ $user->name }}</h1>@if($user->bio)<p class="mt-3 text-muted">{{ $user->bio }}</p>@endif</div>
</header>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">@forelse($posts as $post)<x-post-card :post="$post" />@empty<p class="text-muted">{{ __('ui.no_author_posts') }}</p>@endforelse</div>
<div class="mt-10">{{ $posts->links() }}</div>
@endsection
