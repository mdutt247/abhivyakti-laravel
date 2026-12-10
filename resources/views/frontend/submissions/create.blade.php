@extends('frontend.layouts.app')

@section('title', __('ui.submit_work') . ' | ' . __('ui.brand_name'))
@section('meta_description', __('ui.submit_work_description'))
@section('robots', 'noindex, follow')

@section('head')
    @if(config('services.turnstile.enabled') && config('services.turnstile.site_key'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
@endsection

@section('content')
<div class="max-w-4xl mx-auto">
    <header class="text-center mb-8 sm:mb-10">
        <p class="editorial-kicker mb-2">{{ __('ui.brand_name') }}</p>
        <h1 class="font-serif text-3xl sm:text-5xl font-semibold text-darkBlue">{{ __('ui.submit_work') }}</h1>
        <p class="mt-4 text-muted max-w-2xl mx-auto">{{ __('ui.submit_work_intro') }}</p>
    </header>

    @if(session('submission_success'))
        <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-5 text-green-800">{{ session('submission_success') }}</div>
    @else
        <div class="bg-card border border-border rounded-xl shadow-sm p-5 sm:p-8">
            @if($errors->any())
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-red-800">
                    {{ __('ui.form_errors') }}
                    @error('form')<p class="mt-1">{{ $message }}</p>@enderror
                </div>
            @endif

            <form method="POST" action="{{ route('submissions.store') }}" class="grid sm:grid-cols-2 gap-5">
                @csrf
                <div class="hidden" aria-hidden="true">
                    <label for="submission-website">Website</label>
                    <input id="submission-website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>

                <div>
                    <label for="author_name" class="block text-sm font-semibold mb-2">{{ __('ui.your_name') }}</label>
                    <input id="author_name" name="author_name" value="{{ old('author_name') }}" required maxlength="120" class="paper-input w-full px-4 py-3">
                    @error('author_name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="author_email" class="block text-sm font-semibold mb-2">{{ __('ui.email') }}</label>
                    <input id="author_email" name="author_email" type="email" value="{{ old('author_email') }}" required maxlength="255" class="paper-input w-full px-4 py-3">
                    @error('author_email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="author_bio" class="block text-sm font-semibold mb-2">{{ __('ui.author_bio') }}</label>
                    <textarea id="author_bio" name="author_bio" maxlength="1000" rows="3" class="paper-input w-full px-4 py-3">{{ old('author_bio') }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <label for="title" class="block text-sm font-semibold mb-2">{{ __('ui.work_title') }}</label>
                    <input id="title" name="title" value="{{ old('title') }}" required maxlength="255" class="paper-input w-full px-4 py-3">
                    @error('title')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="post_type" class="block text-sm font-semibold mb-2">{{ __('ui.content_format') }}</label>
                    <select id="post_type" name="post_type" required data-custom-select aria-label="{{ __('ui.content_format') }}" class="paper-input w-full px-4 py-3">
                        @foreach($postTypes as $value => $label)<option value="{{ $value }}" @selected(old('post_type') === $value)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="category_id" class="block text-sm font-semibold mb-2">{{ __('ui.genre') }}</label>
                    <select id="category_id" name="category_id" data-custom-select aria-label="{{ __('ui.genre') }}" class="paper-input w-full px-4 py-3">
                        <option value="">{{ __('ui.choose_genre') }}</option>
                        @foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="excerpt" class="block text-sm font-semibold mb-2">{{ __('ui.short_summary') }}</label>
                    <textarea id="excerpt" name="excerpt" maxlength="500" rows="3" class="paper-input w-full px-4 py-3">{{ old('excerpt') }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <label for="content" class="block text-sm font-semibold mb-2">{{ __('ui.your_work') }}</label>
                    <textarea id="content" name="content" required minlength="50" maxlength="50000" rows="18" class="paper-input w-full px-4 py-3 leading-relaxed">{{ old('content') }}</textarea>
                    @error('content')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2 flex items-start gap-3">
                    <input id="terms" name="terms" type="checkbox" value="1" required class="mt-1">
                    <label for="terms" class="text-sm text-muted">{{ __('ui.submission_terms') }}</label>
                </div>

                @if(config('services.turnstile.enabled'))
                    <div class="sm:col-span-2">
                        @if(config('services.turnstile.site_key'))
                            <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="light"></div>
                        @else
                            <p class="text-red-700">{{ __('ui.turnstile_unavailable') }}</p>
                        @endif
                        @error('cf-turnstile-response')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <button @disabled(config('services.turnstile.enabled') && ! config('services.turnstile.site_key')) class="submission-button inline-flex items-center justify-center bg-primary hover:bg-primary-dark disabled:opacity-50 text-white font-semibold rounded-sm shadow-sm">
                        {{ __('ui.send_submission') }}
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
