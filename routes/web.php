<?php

use App\Http\Controllers\Frontend\AuthorController;
use App\Http\Controllers\Frontend\CategoryController;
use App\Http\Controllers\Frontend\CommentController;
use App\Http\Controllers\Frontend\DiscoveryController;
use App\Http\Controllers\Frontend\GuestSubmissionController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\PostController;
use App\Http\Controllers\Frontend\PostTypeController;
use App\Http\Controllers\Frontend\PreviewPostController;
use App\Http\Controllers\Frontend\SearchController;
use App\Http\Controllers\Frontend\SubscriberController;
use App\Http\Controllers\Frontend\TagController;
use App\Http\Controllers\PostRevisionController;
use App\Models\Category as CategoryModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Route::get('/', function () {
//     return view('welcome');
// });
// Route::get('/', function () {
//     return view('pages.home');
// });

Route::get('/', HomeController::class)
    ->name('home');

Route::post('/language/{locale}', function (Request $request, string $locale) {
    abort_unless(in_array($locale, ['en', 'hi'], true), 404);

    $request->session()->put('locale', $locale);

    return back();
})->name('language.switch');

Route::get('/page/{pageNumber}', fn (int $pageNumber) => redirect()->route('home', ['page' => $pageNumber], 301))
    ->whereNumber('pageNumber')
    ->name('legacy.home-page');

Route::get('/post/{post:slug}', [PostController::class, 'show'])
    ->name('post.show');

Route::post('/post/{post:slug}/comments', [CommentController::class, 'store'])
    ->middleware('throttle:comments')
    ->name('comments.store');

Route::get('/category/{category:slug}', [CategoryController::class, 'show'])
    ->name('category.show');

Route::get('/type/{postType}', [PostTypeController::class, 'show'])
    ->name('post-type.show');

Route::get('/tag/{tag:slug}', [TagController::class, 'show'])
    ->name('tag.show');

Route::get('/search', SearchController::class)->middleware('throttle:search')->name('search');
Route::get('/author/{user:slug}', [AuthorController::class, 'show'])->name('author.show');
Route::get('/author/{user:slug}/page/{pageNumber}', fn (User $user, int $pageNumber) => redirect()->route('author.show', [$user, 'page' => $pageNumber], 301))
    ->whereNumber('pageNumber')
    ->name('legacy.author-page');
Route::get('/authors', [AuthorController::class, 'index'])->name('author.index');
Route::get('/submit-work', [GuestSubmissionController::class, 'create'])->name('submissions.create');
Route::post('/submit-work', [GuestSubmissionController::class, 'store'])
    ->middleware('throttle:submissions')
    ->name('submissions.store');
Route::get('/page/{page:slug}', [PageController::class, 'show'])->name('page.show');
Route::post('/newsletter', [SubscriberController::class, 'store'])->middleware('throttle:newsletter')->name('newsletter.store');
Route::get('/newsletter/unsubscribe/{subscriber}/{token}', [SubscriberController::class, 'destroy'])->name('newsletter.unsubscribe');
Route::get('/preview/post/{post:slug}', PreviewPostController::class)->middleware(['signed', 'auth'])->name('post.preview');
Route::get('/sitemap.xml', [DiscoveryController::class, 'sitemap'])->name('sitemap');
Route::get('/feed.xml', [DiscoveryController::class, 'feed'])->name('feed');
Route::get('/feed', fn () => redirect()->route('feed', status: 301))->name('legacy.feed');
Route::get('/comments/feed', fn () => redirect()->route('feed', status: 301))->name('legacy.comments-feed');
Route::get('/robots.txt', [DiscoveryController::class, 'robots'])->name('robots');
Route::get('/health', function () {
    DB::select('select 1');
    Storage::disk('public')->exists('.');

    return response()->json(['status' => 'ok', 'time' => now()->toAtomString()]);
})->name('health');
Route::post('/admin/post-revisions/{revision}/restore', [PostRevisionController::class, 'restore'])
    ->middleware('auth')
    ->name('post-revisions.restore');

// Public paths retained from the WordPress site. Keep these after every
// explicit application route so they cannot shadow search, feeds, or admin.
Route::get('/disclaimer', [PageController::class, 'legacy'])
    ->defaults('slug', 'disclaimer')
    ->name('legacy.disclaimer');
Route::get('/use-of-cookies', [PageController::class, 'legacy'])
    ->defaults('slug', 'use-of-cookies')
    ->name('legacy.cookies');
Route::get('/{category:slug}/{post:slug}', [PostController::class, 'legacy'])
    ->whereIn('category', CategoryModel::LEGACY_SLUGS)
    ->name('legacy.post');
Route::get('/{category:slug}/page/{pageNumber}', fn (CategoryModel $category, int $pageNumber) => redirect()->route('legacy.category', [$category, 'page' => $pageNumber], 301))
    ->whereIn('category', CategoryModel::LEGACY_SLUGS)
    ->whereNumber('pageNumber')
    ->name('legacy.category-page');
Route::get('/{category:slug}', [CategoryController::class, 'show'])
    ->whereIn('category', CategoryModel::LEGACY_SLUGS)
    ->name('legacy.category');
