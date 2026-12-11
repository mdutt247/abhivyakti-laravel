<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('discovery endpoints and security headers are available', function () {
    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
    $this->get('/feed.xml')->assertOk()->assertHeader('Content-Type', 'application/rss+xml');
    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');
    $this->get('/health')->assertOk()->assertJson(['status' => 'ok']);
    $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('public pages expose complete baseline seo metadata and brand assets', function () {
    $response = $this->get('/')->assertOk();

    $response
        ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
        ->assertSee('<meta property="og:site_name"', false)
        ->assertSee('<meta property="og:image" content="'.asset('images/abhivyakti-social-card.jpg').'">', false)
        ->assertSee('<meta name="twitter:image"', false)
        ->assertSee('<link rel="icon" type="image/png" sizes="64x64" href="'.asset('favicon.png').'?v=20261210">', false)
        ->assertSee('"@type":"WebSite"', false)
        ->assertSee('"potentialAction"', false);

    expect(substr_count($response->getContent(), '<h1'))->toBe(1)
        ->and(file_exists(public_path('images/abhivyakti-logo.png')))->toBeTrue()
        ->and(file_exists(public_path('favicon.ico')))->toBeTrue()
        ->and(file_exists(public_path('apple-touch-icon.png')))->toBeTrue();

    $this->get('/search?q=example')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false);
});

test('seo descriptions never exceed 160 characters', function () {
    $user = User::factory()->create();
    $longDescription = str_repeat('साहित्य और समाज की संवेदनशील अभिव्यक्ति ', 10);
    $expected = Seo::description($longDescription);

    $post = Post::create([
        'user_id' => $user->id,
        'title' => 'SEO length test',
        'slug' => 'seo-length-test',
        'excerpt' => $longDescription,
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now(),
    ]);
    $page = Page::create([
        'title' => 'SEO page',
        'slug' => 'seo-page',
        'content' => 'Body',
        'meta_description' => $longDescription,
        'is_published' => true,
    ]);

    expect(Str::length($expected))->toBeLessThanOrEqual(160)
        ->and(Str::length($page->meta_description))->toBeLessThanOrEqual(160);

    $this->get(route('post.show', $post))
        ->assertOk()
        ->assertSee('<meta name="description" content="'.e($expected).'">', false)
        ->assertSee('"description":"'.$expected.'"', false);
});

test('developer branding is controlled by publication configuration', function () {
    config([
        'publication.developer.name' => 'Example Studio',
        'publication.developer.url' => 'https://studio.example.test',
    ]);

    $this->withSession(['locale' => 'en'])
        ->get('/')
        ->assertOk()
        ->assertSee('Developed by')
        ->assertSee('Example Studio')
        ->assertSee('href="https://studio.example.test"', false);

    config([
        'publication.developer.name' => null,
        'publication.developer.url' => null,
    ]);

    $this->withSession(['locale' => 'en'])
        ->get('/')
        ->assertOk()
        ->assertDontSee('Developed by');
});

test('analytics waits for an explicit cookie choice', function () {
    config(['services.analytics.id' => 'G-TEST123']);

    $this->get('/')
        ->assertOk()
        ->assertSee('data-analytics-id="G-TEST123"', false)
        ->assertSee('data-cookie-consent', false)
        ->assertSee('Accept analytics')
        ->assertSee('Reject analytics')
        ->assertSee('Cookie Settings')
        ->assertSee(route('legacy.cookies'))
        ->assertDontSee('https://www.googletagmanager.com/gtag/js?id=G-TEST123', false);
});

test('non-indexable categories are excluded from sitemap and marked noindex', function () {
    $category = Category::create([
        'name' => 'Internal Policy Area',
        'slug' => 'internal-policy-area',
        'is_active' => true,
        'indexable' => false,
    ]);

    $this->get(route('category.show', $category))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    $this->get(route('sitemap'))->assertDontSee(route('category.show', $category));
});

test('post meta keywords and curated homepage order are honored', function () {
    $user = User::factory()->create();
    Post::create([
        'user_id' => $user->id,
        'title' => 'Second curated post',
        'slug' => 'second-curated-post',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now(),
        'is_top_pick' => true,
        'sort_order' => 20,
    ]);
    $first = Post::create([
        'user_id' => $user->id,
        'title' => 'First curated post',
        'slug' => 'first-curated-post',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now()->subMinute(),
        'is_featured' => true,
        'is_top_pick' => true,
        'sort_order' => 10,
        'meta_keywords' => 'policy, governance',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Featured Stories')
        ->assertSee('Top Picks')
        ->assertSeeInOrder(['First curated post', 'Second curated post']);

    $this->get(route('post.show', $first))
        ->assertOk()
        ->assertSee('<meta name="keywords" content="policy, governance">', false);
});

test('top picks display even when there are no featured posts', function () {
    $user = User::factory()->create();
    Post::create([
        'user_id' => $user->id,
        'title' => 'Independent top pick',
        'slug' => 'independent-top-pick',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now(),
        'is_top_pick' => true,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Top Picks')
        ->assertSee('Independent top pick')
        ->assertDontSee('Featured Stories');
});

test('search returns only matching published posts', function () {
    $user = User::factory()->create();
    Post::create(['user_id' => $user->id, 'title' => 'Budget analysis', 'slug' => 'budget-analysis', 'content' => 'Fiscal policy', 'status' => 'published', 'published_at' => now()]);
    Post::create(['user_id' => $user->id, 'title' => 'Hidden budget draft', 'slug' => 'hidden-budget-draft', 'content' => 'Fiscal policy', 'status' => 'draft']);

    $this->get('/search?q=Budget')->assertOk()->assertSee('Budget analysis')->assertDontSee('Hidden budget draft');
});

test('newsletter subscription and token unsubscribe work', function () {
    config(['services.turnstile.enabled' => false]);

    $this->post(route('newsletter.store'), ['email' => 'reader@example.com'])->assertRedirect();
    $subscriber = Subscriber::firstOrFail();
    expect($subscriber->is_active)->toBeTrue();

    $this->get(route('newsletter.unsubscribe', [$subscriber, $subscriber->unsubscribe_token]))->assertRedirect(route('home'));
    expect($subscriber->fresh()->is_active)->toBeFalse();
});

test('authors have archives and signed previews can show drafts', function () {
    $author = User::factory()->create(['name' => 'Policy Author']);
    $post = Post::create(['user_id' => $author->id, 'title' => 'Draft preview', 'slug' => 'draft-preview', 'content' => 'Preview body', 'status' => 'draft']);

    $this->get(route('author.show', $author))->assertOk();
    $url = URL::temporarySignedRoute('post.preview', now()->addMinute(), ['post' => $post]);
    $this->actingAs($author)->get($url)
        ->assertOk()
        ->assertSee('Preview mode')
        ->assertDontSee('Share this post')
        ->assertDontSee('Leave a Comment');
});

test('author avatars appear on author archives and posts', function () {
    Storage::fake('public');
    Storage::disk('public')->put('avatars/policy-author.webp', 'image');

    $author = User::factory()->create([
        'name' => 'Avatar Author',
        'avatar_path' => 'avatars/policy-author.webp',
    ]);
    $post = Post::create([
        'user_id' => $author->id,
        'title' => 'Avatar post',
        'slug' => 'avatar-post',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $avatarUrl = Storage::disk('public')->url($author->avatar_path);

    expect($author->getFilamentAvatarUrl())->toBe($avatarUrl);
    $this->get(route('author.show', $author))->assertOk()->assertSee($avatarUrl);
    $this->get(route('post.show', $post))->assertOk()->assertSee($avatarUrl);
});

test('legacy admin flag stays synchronized with user role', function () {
    $user = User::factory()->create(['role' => 'author']);
    expect($user->is_admin)->toBeFalse();

    $user->update(['role' => 'admin']);
    expect($user->fresh()->is_admin)->toBeTrue();
});

test('post updates create revisions and backup command writes a file', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $post = Post::create(['user_id' => $user->id, 'title' => 'Original', 'slug' => 'original', 'content' => 'Body', 'status' => 'draft']);
    $post->update(['title' => 'Changed']);

    expect($post->revisions()->count())->toBe(1);
    $this->artisan('abhivyakti:backup')->assertSuccessful();

    $backupFiles = Storage::disk('local')->files('backups');

    expect($backupFiles)->toHaveCount(1)
        ->and(basename($backupFiles[0]))->toStartWith('abhivyakti-');
});

test('roles enforce editorial permissions', function () {
    $author = User::factory()->create(['role' => 'author']);
    $other = User::factory()->create(['role' => 'author']);
    $editor = User::factory()->create(['role' => 'editor']);
    $post = Post::create(['user_id' => $author->id, 'title' => 'Owned', 'slug' => 'owned', 'content' => 'Body']);

    expect($author->can('update', $post))->toBeTrue()
        ->and($other->can('update', $post))->toBeFalse()
        ->and($editor->can('update', $post))->toBeTrue();
});
