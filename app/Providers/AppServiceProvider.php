<?php

namespace App\Providers;

use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Post;
use App\Models\User;
use App\Observers\MediaObserver;
use App\Observers\PostObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Post::observe(PostObserver::class);
        Media::observe(MediaObserver::class);
        RateLimiter::for('newsletter', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));
        RateLimiter::for('search', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('comments', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('submissions', fn (Request $request) => [
            Limit::perHour(5)->by($request->ip()),
            Limit::perDay(10)->by(mb_strtolower((string) $request->input('author_email', $request->ip()))),
        ]);

        View::composer('frontend.layouts.app', function ($view) {
            $menus = MenuItem::query()
                ->active()
                ->whereNull('parent_id')
                ->with(['category', 'page', 'children' => fn ($query) => $query->active()->with(['category', 'page'])])
                ->orderBy('sort_order')
                ->get()
                ->groupBy('location');

            $navigationAuthors = User::query()
                ->whereHas('posts', fn ($query) => $query->published())
                ->orderBy('name')
                ->take(12)
                ->get();

            $view->with(compact('menus', 'navigationAuthors'));
        });
    }
}
