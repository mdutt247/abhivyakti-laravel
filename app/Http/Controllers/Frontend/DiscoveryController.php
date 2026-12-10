<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\Page;
use App\Models\User;

class DiscoveryController extends Controller
{
    public function sitemap()
    {
        return response()->view('frontend.discovery.sitemap', [
            'posts' => Post::query()->with('categories')->published()->latest('updated_at')->get(),
            'categories' => Category::query()->where('is_active', true)->where('indexable', true)->get(),
            'tags' => Tag::query()->has('posts')->get(),
            'pages' => Page::query()->where('is_published', true)->get(),
            'authors' => User::query()
                ->whereHas('posts', fn ($query) => $query->published())
                ->orderBy('name')
                ->get(),
        ])->header('Content-Type', 'application/xml');
    }

    public function feed()
    {
        return response()->view('frontend.discovery.feed', [
            'posts' => Post::query()->with(['user', 'categories'])->published()->latest('published_at')->take(30)->get(),
        ])->header('Content-Type', 'application/rss+xml');
    }

    public function robots()
    {
        return response("User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /admin/\nSitemap: " . route('sitemap') . "\n", 200, ['Content-Type' => 'text/plain']);
    }
}
