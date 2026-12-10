<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Tag;

class TagController extends Controller
{
    public function show(Tag $tag)
    {
        $posts = $tag
            ->posts()
            ->with(['featuredMedia', 'categories', 'user'])
            ->published()
            ->latest('published_at')
            ->paginate(12);

        return view('frontend.tag.show', compact('tag', 'posts'));
    }
}
