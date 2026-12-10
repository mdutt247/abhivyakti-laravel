<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;

class PostController extends Controller
{
    public function show(Post $post)
    {
        $this->assertPublished($post);
        $post->loadMissing('categories');

        $fallbackUrl = route('post.show', $post);
        if ($post->public_url !== $fallbackUrl) {
            return redirect()->to($post->public_url, 301);
        }

        return $this->renderPost($post);
    }

    public function legacy(Category $category, Post $post)
    {
        abort_unless(
            $post->categories()->whereKey($category->getKey())->exists(),
            404
        );

        return $this->renderPost($post);
    }

    private function renderPost(Post $post)
    {
        $this->assertPublished($post);

        $post->increment('views');
        $post->load([
            'categories',
            'tags',
            'user',
            'featuredMedia',
            'approvedComments.approvedReplies',
        ]);

        $relatedPosts = Post::query()
            ->with(['featuredMedia', 'categories'])
            ->published()
            ->where('id', '!=', $post->id)
            ->whereHas('categories', function ($query) use ($post) {
                $query->whereIn('categories.id', $post->categories->pluck('id'));
            })
            ->take(4)
            ->get();

        $previousPost = Post::query()
            ->with('categories')
            ->published()
            ->where(function ($query) use ($post) {
                $query->where('published_at', '<', $post->published_at)
                    ->orWhere(function ($query) use ($post) {
                        $query->where('published_at', $post->published_at)
                            ->where('id', '<', $post->id);
                    });
            })
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();

        $nextPost = Post::query()
            ->with('categories')
            ->published()
            ->where(function ($query) use ($post) {
                $query->where('published_at', '>', $post->published_at)
                    ->orWhere(function ($query) use ($post) {
                        $query->where('published_at', $post->published_at)
                            ->where('id', '>', $post->id);
                    });
            })
            ->orderBy('published_at')
            ->orderBy('id')
            ->first();

        return view('frontend.post.show', compact(
            'post',
            'relatedPosts',
            'previousPost',
            'nextPost'
        ));
    }

    private function assertPublished(Post $post): void
    {
        abort_unless(
            Post::query()->published()->whereKey($post->getKey())->exists(),
            404
        );
    }
}
