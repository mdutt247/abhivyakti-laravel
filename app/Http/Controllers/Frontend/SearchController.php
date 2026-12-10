<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:255'],
            'tag' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
        ]);

        $posts = Post::query()
            ->with(['featuredMedia', 'categories', 'user'])
            ->published()
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(
                fn ($query) => $query->where('title', 'like', "%{$term}%")
                    ->orWhere('excerpt', 'like', "%{$term}%")
                    ->orWhere('content', 'like', "%{$term}%")
            ))
            ->when($filters['category'] ?? null, fn ($query, $slug) => $query->whereHas('categories', fn ($query) => $query->where('slug', $slug)))
            ->when($filters['tag'] ?? null, fn ($query, $slug) => $query->whereHas('tags', fn ($query) => $query->where('slug', $slug)))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('post_type', $type))
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('frontend.search', [
            'posts' => $posts,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
            'types' => Post::TYPES,
        ]);
    }
}
