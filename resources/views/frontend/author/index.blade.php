@extends('frontend.layouts.app')

@section('title', __('ui.authors') . ' | ' . __('ui.brand_name'))
@section('meta_description', __('ui.author_description'))

@section('content')
    <header class="mb-8 sm:mb-10 border-b border-border pb-5">
        <p class="editorial-kicker mb-2">{{ __('ui.brand_name') }}</p>
        <h1 class="font-serif text-3xl sm:text-5xl font-semibold text-darkBlue">{{ __('ui.authors') }}</h1>
        <p class="mt-2 text-muted">{{ __('ui.authors_intro') }}</p>
    </header>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($authors as $author)
            <a href="{{ route('author.show', $author) }}"
                class="literary-card p-6 hover:border-primary/60 transition">
                <div class="flex items-center gap-4">
                    @if($author->avatar_url)
                        <img src="{{ $author->avatar_url }}" alt="{{ $author->name }}"
                            class="w-14 h-14 rounded-full object-cover">
                    @else
                        <div class="w-14 h-14 rounded-full bg-primary text-white flex items-center justify-center text-xl font-bold">
                            {{ mb_strtoupper(mb_substr($author->name, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <h2 class="font-serif text-xl font-semibold text-darkBlue">{{ $author->name }}</h2>
                        <p class="text-sm text-muted">{{ __('ui.author_works', ['count' => $author->posts_count]) }}</p>
                    </div>
                </div>
            </a>
        @empty
            <p class="text-muted">{{ __('ui.no_authors') }}</p>
        @endforelse
    </div>

    @if($authors->hasPages())
        <div class="mt-10">{{ $authors->links() }}</div>
    @endif
@endsection
