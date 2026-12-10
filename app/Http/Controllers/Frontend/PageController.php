<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Page;

class PageController extends Controller
{
    public function show(Page $page)
    {
        abort_unless($page->is_published, 404);

        if (request()->routeIs('page.show') && $page->public_url !== route('page.show', $page)) {
            return redirect()->to($page->public_url, 301);
        }

        return view('frontend.page.show', compact('page'));
    }

    public function legacy(string $slug)
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();

        abort_unless($page->is_published, 404);

        return view('frontend.page.show', compact('page'));
    }
}
