<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        if ($request->filled('s')) {
            return redirect()->route('search', [
                'q' => mb_substr((string) $request->query('s'), 0, 100),
            ], 301);
        }

        $featuredPosts = Post::query()
            ->with([
                'featuredMedia',
                'categories',
                'user',
            ])
            ->published()
            ->featured()
            ->orderBy('sort_order')
            ->latest('published_at')
            ->take(4)
            ->get();

        $topPicks = Post::query()
            ->with([
                'featuredMedia',
                'categories',
            ])
            ->published()
            ->topPicks()
            ->orderBy('sort_order')
            ->latest('published_at')
            ->take(5)
            ->get();

        $latestPosts = Post::query()
            ->with([
                'featuredMedia',
                'categories',
                'user',
            ])
            ->published()
            ->latest('published_at')
            ->paginate(12);

        $recentPosts = Post::query()
            ->with(['featuredMedia', 'categories'])
            ->published()
            ->latest('published_at')
            ->take(5)
            ->get();


        $categories = Category::query()
            ->where('is_active', true)
            ->withCount([
                'posts' => fn($query) => $query->published(),
            ])
            ->orderByDesc('posts_count')
            ->take(6)
            ->get();

        $recentComments = Comment::query()
            ->approved()
            ->with(['post.categories'])
            ->latest('approved_at')
            ->take(5)
            ->get();

        return view('frontend.home', compact(
            'featuredPosts',
            'topPicks',
            'latestPosts',
            'recentPosts',
            'categories',
            'recentComments'
        ));
    }
}
