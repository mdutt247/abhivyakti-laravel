<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @php
        $seoTitle = trim($__env->yieldContent('title', __('ui.brand_name') . ' - ' . __('ui.tagline')));
        $seoDescription = \App\Support\Seo::description(
            trim($__env->yieldContent('meta_description', __('ui.description')))
        );
        $canonicalUrl = trim($__env->yieldContent('canonical_url', url()->current()));
        $socialImage = trim($__env->yieldContent('og_image', asset('images/abhivyakti-social-card.jpg')));
        $openGraphLocale = app()->getLocale() === 'hi' ? 'hi_IN' : 'en_IN';
        $websiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => __('ui.brand_name'),
            'url' => route('home'),
            'description' => \App\Support\Seo::description(__('ui.description')),
            'inLanguage' => app()->getLocale(),
            'publisher' => [
                '@type' => 'Organization',
                'name' => __('ui.brand_name'),
                'url' => route('home'),
                'logo' => asset('images/abhivyakti-logo.png'),
            ],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('search') . '?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#8b1e2d">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Noto+Serif+Devanagari:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" sizes="16x16 32x32 48x48 64x64" href="{{ asset('favicon.ico') }}?v=20261210">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=20261210">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=20261210">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    @hasSection('meta_keywords')<meta name="keywords" content="@yield('meta_keywords')">@endif
    @hasSection('robots')<meta name="robots" content="@yield('robots')">@endif
    <meta property="og:site_name" content="{{ __('ui.brand_name') }}">
    <meta property="og:locale" content="{{ $openGraphLocale }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:image" content="{{ $socialImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $socialImage }}">
    <link rel="alternate" type="application/rss+xml" title="{{ __('ui.brand_name') }} RSS Feed" href="{{ route('feed') }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <script type="application/ld+json">{!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @yield('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="publication-shell bg-bg text-text min-h-screen flex flex-col" @if(config('services.analytics.id')) data-analytics-id="{{ config('services.analytics.id') }}" @endif>
    <a href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-white focus:text-primary focus:px-4 focus:py-2 focus:rounded-lg focus:shadow-lg">
        {{ __('ui.skip_to_content') }}
    </a>

    {{-- Utility navigation --}}
    @include('frontend.partials.topbar')

    {{-- Header --}}
    @include('frontend.partials.header')

    {{-- Navbar --}}
    @include('frontend.partials.navbar')

    <div class="w-full max-w-[90rem] mx-auto px-4 sm:px-6 lg:px-10 pt-6">
        <x-ad-slot placement="header_banner" />
    </div>

    {{-- Content --}}
    <main id="main-content" class="w-full max-w-[90rem] mx-auto px-4 sm:px-6 lg:px-10 py-8 sm:py-12 flex-1">
        @yield('content')
    </main>

    <div class="w-full max-w-[90rem] mx-auto px-4 sm:px-6 lg:px-10 pb-4">
        <x-ad-slot placement="footer_banner" />
    </div>

    {{-- Footer --}}
    @include('frontend.partials.footer')

    @if(config('services.analytics.id'))
        @include('frontend.partials.cookie-consent')
    @endif

    @if(config('services.turnstile.enabled') && config('services.turnstile.site_key'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif

</body>
</html>
