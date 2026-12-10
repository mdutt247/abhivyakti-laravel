<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Post;

class PreviewPostController extends Controller
{
    public function __invoke(Post $post)
    {
        $post->load(['categories', 'tags', 'user', 'featuredMedia']);
        $relatedPosts = collect();
        $previousPost = null;
        $nextPost = null;

        return view('frontend.post.show', compact(
            'post',
            'relatedPosts',
            'previousPost',
            'nextPost'
        ))->with('isPreview', true);
    }
}
