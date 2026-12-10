<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\User;

class AuthorController extends Controller
{
    public function index()
    {
        $authors = User::query()
            ->whereHas('posts', fn ($query) => $query->published())
            ->withCount(['posts' => fn ($query) => $query->published()])
            ->orderBy('name')
            ->paginate(24);

        return view('frontend.author.index', compact('authors'));
    }

    public function show(User $user)
    {
        $posts = $user->posts()->with(['featuredMedia', 'categories'])->published()->latest('published_at')->paginate(12);

        return view('frontend.author.show', compact('user', 'posts'));
    }
}
