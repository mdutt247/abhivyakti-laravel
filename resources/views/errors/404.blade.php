@extends('frontend.layouts.app')
@section('title', __('ui.not_found_title') . ' | ' . __('ui.brand_name'))
@section('content')
<div class="max-w-2xl mx-auto py-20 text-center"><p class="ornament text-accent font-serif">404</p><h1 class="font-serif text-4xl sm:text-5xl font-semibold text-darkBlue mt-5">{{ __('ui.not_found_title') }}</h1><p class="text-muted mt-4">{{ __('ui.not_found_description') }}</p><a href="{{ route('home') }}" class="inline-block mt-7 bg-primary hover:bg-primary-dark text-white rounded-sm px-6 py-3 font-semibold">{{ __('ui.return_home') }}</a></div>
@endsection
