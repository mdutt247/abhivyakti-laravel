<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;

class CategoryController extends Controller
{
    public function show(Category $category)
    {
        abort_unless($category->is_active, 404);

        if (request()->routeIs('category.show') && $category->public_url !== route('category.show', $category)) {
            return redirect()->to($category->public_url, 301);
        }

        $posts = $category
            ->posts()
            ->with(['featuredMedia', 'categories', 'user'])
            ->published()
            ->latest('published_at')
            ->paginate(12);

        return view('frontend.category.show', compact(
            'category',
            'posts'
        ));
    }
}
