<?php

use App\Models\Category;
use App\Models\Comment;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('publication branding and literary navigation are seeded', function () {
    $this->seed([MenuItemSeeder::class, PageSeeder::class]);

    expect(Category::query()->orderBy('slug')->pluck('slug')->all())->toBe([
        'hasya-vyang',
        'kahani',
        'kavita-shayari',
        'natak',
        'stambha-column',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('अभिव्यक्ति')
        ->assertSee('The Voice of Soul')
        ->assertSee(asset('images/abhivyakti-logo.png'))
        ->assertSee('Kavita / Shayari')
        ->assertSee('Authors')
        ->assertSee('https://www.facebook.com/aatmabhivyakti.in')
        ->assertSee('https://twitter.com/aatmabhivyakti')
        ->assertSee(route('legacy.disclaimer'))
        ->assertSee(route('legacy.cookies'));
});

test('mobile navigation uses an accessible hamburger disclosure', function () {
    $this->seed(MenuItemSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('data-mobile-menu', false)
        ->assertSee(__('ui.open_menu'))
        ->assertSee(__('ui.close_menu'))
        ->assertSee('mobile-menu-open-state', false)
        ->assertSee('mobile-menu-close-state', false)
        ->assertSee('[data-mobile-menu][open] > .mobile-menu-summary', false)
        ->assertSee('mobile-menu-summary', false);
});

test('desktop navigation keeps only the active submenu visible', function () {
    $this->seed(MenuItemSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('desktop-navigation', false)
        ->assertSee('desktop-menu-group', false)
        ->assertSee('desktop-submenu', false)
        ->assertDontSee('group-focus-within:block', false);
});

test('legacy category and post paths remain accessible', function () {
    $author = User::factory()->create();
    $category = Category::create([
        'name' => 'Kavita / Shayari',
        'slug' => 'kavita-shayari',
    ]);
    $post = Post::create([
        'user_id' => $author->id,
        'title' => 'मोबाइलनामा',
        'slug' => 'mobilenama',
        'content' => '<p>कविता</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);
    $post->categories()->attach($category);

    $this->get(route('category.show', $category))
        ->assertStatus(301)
        ->assertRedirect(url('/kavita-shayari'));
    $this->get(route('post.show', $post))
        ->assertStatus(301)
        ->assertRedirect(url('/kavita-shayari/mobilenama'));

    $this->get('/kavita-shayari')->assertOk()->assertSee('मोबाइलनामा');
    $this->get('/kavita-shayari/mobilenama')
        ->assertOk()
        ->assertSee('मोबाइलनामा')
        ->assertSee('href="'.url('/kavita-shayari/mobilenama').'"', false);
    $this->get('/kahani/mobilenama')->assertNotFound();

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee(url('/kavita-shayari/mobilenama'))
        ->assertSee(url('/kavita-shayari'));
});

test('legacy legal page paths render the seeded pages', function () {
    $this->seed(PageSeeder::class);

    $this->get('/disclaimer')->assertOk()->assertSee('Disclaimer');
    $this->get('/use-of-cookies')->assertOk()->assertSee('Use of Cookies');
    $this->get(route('page.show', Page::where('slug', 'disclaimer')->firstOrFail()))
        ->assertStatus(301)
        ->assertRedirect(url('/disclaimer'));

    expect(Page::where('slug', 'use-of-cookies')->exists())->toBeTrue();
});

test('authors index lists authors with published work only', function () {
    $publishedAuthor = User::factory()->create(['name' => 'Published Author']);
    $draftAuthor = User::factory()->create(['name' => 'Draft Author']);

    Post::create([
        'user_id' => $publishedAuthor->id,
        'title' => 'Published work',
        'slug' => 'published-work',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now(),
    ]);
    Post::create([
        'user_id' => $draftAuthor->id,
        'title' => 'Draft work',
        'slug' => 'draft-work',
        'content' => 'Body',
        'status' => 'draft',
    ]);

    $this->get('/authors')
        ->assertOk()
        ->assertSee('Published Author')
        ->assertDontSee('Draft Author');
});

test('homepage sidebar contains search recent activity and category counts', function () {
    $author = User::factory()->create();
    $category = Category::create(['name' => 'Kahani', 'slug' => 'kahani']);
    $published = Post::create([
        'user_id' => $author->id,
        'title' => 'Sidebar published story',
        'slug' => 'sidebar-published-story',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now(),
    ]);
    $published->categories()->attach($category);
    $draft = Post::create([
        'user_id' => $author->id,
        'title' => 'Sidebar hidden draft',
        'slug' => 'sidebar-hidden-draft',
        'content' => 'Body',
        'status' => 'draft',
    ]);
    $draft->categories()->attach($category);
    Comment::create([
        'post_id' => $published->id,
        'author_name' => 'Sidebar Reader',
        'author_email' => 'sidebar@example.com',
        'content' => 'Sidebar comment',
        'status' => 'approved',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('id="sidebar-search"', false)
        ->assertSee('Recent Posts')
        ->assertSee('Recent Comments')
        ->assertSee('Post Categories')
        ->assertSee('Sidebar published story')
        ->assertSee('Sidebar Reader')
        ->assertDontSee('Sidebar hidden draft');
});
