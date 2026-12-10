<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Post;

class PostTypeController extends Controller
{
    public function show(string $postType)
    {
        abort_unless(array_key_exists($postType, Post::allTypeOptions()), 404);

        $posts = Post::query()
            ->with(['featuredMedia', 'categories', 'user'])
            ->published()
            ->where('post_type', $postType)
            ->latest('published_at')
            ->paginate(12);

        return view('frontend.post-type.show', [
            'postType' => $postType,
            'postTypeLabel' => Post::allTypeOptions()[$postType],
            'posts' => $posts,
        ]);
    }
}
